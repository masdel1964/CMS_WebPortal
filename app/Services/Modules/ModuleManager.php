<?php

namespace App\Services\Modules;

use App\Models\PortalModule;
use App\Models\UserGroup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Throwable;

/** Ciclo di vita serializzato; le migrazioni del modulo hanno un registro distinto da quelle della base. */
class ModuleManager
{
    public function __construct(private ModuleCatalog $catalog, private ModuleBackup $backup) {}

    public function apply(string $code, string $operation, ?int $userId=null): void
    {
        if (! in_array($operation,['install','update'],true)) throw new RuntimeException('Operazione non valida.');
        $package=$this->catalog->get($code);
        $this->compatible($package);
        DB::select('SELECT pg_advisory_lock(628225, 1)');
        $operationId=null; $module=null; $previous=null;
        try {
            $module=PortalModule::firstOrCreate(['code'=>$code],[
                'name'=>$package['name'],'description'=>$package['description']??null,'version'=>null,
                'required_base_version'=>$package['required_base_version'],'table_prefix'=>$package['table_prefix'],'status'=>'available','is_active'=>false,
            ]);
            $previous=$module->getAttributes();
            if($module->table_prefix!==$package['table_prefix'])throw new RuntimeException('Il prefisso del modulo installato non può essere cambiato.');
            if ($operation==='install' && $module->version) throw new RuntimeException('Modulo già installato.');
            if ($operation==='update' && (! $module->version || version_compare($package['version'],$module->version,'<='))) throw new RuntimeException('Nessuna versione successiva disponibile nel pacchetto locale.');
            $backup=$this->backup->create($code);
            $operationId=DB::table('portal_module_updates')->insertGetId([
                'module_id'=>$module->id,'operation'=>$operation,'from_version'=>$module->version,'to_version'=>$package['version'],
                'status'=>'running','user_id'=>$userId,'backup_path'=>$backup,'started_at'=>now(),
            ]);
            $module->update(['status'=>$operation==='install'?'installing':'updating']);
            DB::transaction(function () use ($module,$package,$operation,$operationId) {
                $files=glob($package['path'].'/database/migrations/*.php')?:[];sort($files);
                foreach($files as $file) {
                    $name=basename($file,'.php');
                    if(DB::table('portal_module_migrations')->where('module_id',$module->id)->where('migration',$name)->exists())continue;
                    $migration=require $file;
                    $migration->up();
                    DB::table('portal_module_migrations')->insert(['module_id'=>$module->id,'migration'=>$name,'version'=>$package['version'],'applied_at'=>now()]);
                }
                foreach($package['seeders']??[] as $class) {
                    if(!str_starts_with($class,$package['namespace']))throw new RuntimeException('Seeder estraneo al modulo.');
                    app($class)->run();
                }
                $module->update(['name'=>$package['name'],'description'=>$package['description']??null,'version'=>$package['version'],
                    'required_base_version'=>$package['required_base_version'],'status'=>'installed',
                    'is_active'=>$operation==='install'?true:$module->is_active,'installed_at'=>$module->installed_at??now()]);
                $this->syncMenus($module,$package);
                $this->publishAssets($package);
                DB::table('portal_module_updates')->where('id',$operationId)->update(['status'=>'success','finished_at'=>now(),'message'=>'Operazione completata.']);
            });
        } catch(Throwable $e) {
            if($operationId && $module) {
                PortalModule::whereKey($module->id)->update(['version'=>$previous['version'],'status'=>$previous['version']?'installed':'error','is_active'=>(bool)$previous['is_active'],'updated_at'=>now()]);
                DB::table('portal_module_updates')->where('id',$operationId)->update(['status'=>'failed','finished_at'=>now(),'message'=>mb_substr($e->getMessage(),0,2000)]);
            }
            throw $e;
        } finally { DB::select('SELECT pg_advisory_unlock(628225, 1)'); }
    }

    public function toggle(string $code, bool $enabled, ?int $userId=null): void
    {
        DB::transaction(function () use ($code,$enabled,$userId) {
            DB::select('SELECT pg_advisory_xact_lock(628225, 1)');
            $module=PortalModule::where('code',$code)->lockForUpdate()->firstOrFail();
            if(!$module->version || $module->status!=='installed') throw new RuntimeException('Modulo non installato.');
            if($enabled)$this->compatible($this->catalog->get($code));
            if(!$enabled)foreach($this->catalog->all() as $dependent) {
                if(isset($dependent['dependencies'][$code]) && PortalModule::available($dependent['code']))throw new RuntimeException('Modulo richiesto da '.$dependent['name']);
            }
            $module->update(['is_active'=>$enabled]);
            DB::table('portal_module_updates')->insert(['module_id'=>$module->id,'operation'=>$enabled?'enable':'disable','from_version'=>$module->version,'to_version'=>$module->version,'status'=>'success','user_id'=>$userId,'started_at'=>now(),'finished_at'=>now()]);
        });
    }

    public function compatible(array $package): void
    {
        if(version_compare(config('modules.base_version'),$package['required_base_version'],'<'))throw new RuntimeException('Versione base insufficiente: richiesta '.$package['required_base_version']);
        foreach($package['dependencies']??[] as $code=>$version) {
            $dependency=PortalModule::where('code',$code)->where('status','installed')->where('is_active',true)->first();
            if(!$dependency || version_compare($dependency->version,$version,'<'))throw new RuntimeException('Dipendenza non soddisfatta: '.$code);
        }
    }

    public function syncMenus(PortalModule $module, ?array $package=null): void
    {
        $package??=$this->catalog->get($module->code);
        foreach($package['areas']??[] as $area) {
            if(in_array($area['key'],['dashboard','amministrazione'],true))throw new RuntimeException('Il modulo non può gestire un’area di sistema.');
            $section=DB::table('menu_sections')->where('key',$area['key'])->first();
            if($section && $section->module_id && $section->module_id!==$module->id)throw new RuntimeException('Area già assegnata a un altro modulo.');
            if(!$section) {
                $id=DB::table('menu_sections')->insertGetId(['key'=>$area['key'],'label'=>$area['label'],'module_id'=>$module->id,'is_active'=>true,'is_system'=>false,'is_admin_only'=>false,'sort_order'=>(int)DB::table('menu_sections')->max('sort_order')+10,'created_at'=>now(),'updated_at'=>now()]);
            } else { $id=$section->id;DB::table('menu_sections')->where('id',$id)->update(['module_id'=>$module->id]); }
            $order=(int)DB::table('menu_items')->where('menu_section_id',$id)->max('sort_order');
            foreach($area['items']??[] as $item) {
                $existing=DB::table('menu_items')->where('route_name',$item['route'])->first();
                if(!$existing)DB::table('menu_items')->insert(['menu_section_id'=>$id,'label'=>$item['label'],'route_name'=>$item['route'],'url'=>'#','sort_order'=>($order+=10),'is_active'=>true,'created_at'=>now(),'updated_at'=>now()]);
            }
            if($group=DB::table('user_groups')->where('key',UserGroup::SUPERVISOR_KEY)->value('id')) DB::table('menu_section_user_group')->insertOrIgnore(['menu_section_id'=>$id,'user_group_id'=>$group,'created_at'=>now(),'updated_at'=>now()]);
        }
    }

    public function publishAssets(array $package): void
    {
        $source=$package['path'].'/public';
        if(is_dir($source)) {
            $target=public_path('modules/'.$package['code']);
            File::ensureDirectoryExists($target,02775);
            chmod($target,02775);
            if(!File::copyDirectory($source,$target))throw new RuntimeException('Pubblicazione degli asset fallita.');
            foreach(File::allFiles($target) as $file)chmod($file->getPathname(),0664);
        }
    }

    public function check(string $code): array
    {
        $package=$this->catalog->get($code);$this->compatible($package);
        $module=PortalModule::where('code',$code)->first();
        if(!$module?->version)throw new RuntimeException('Modulo non installato.');
        foreach($package['tables']??[] as $table) if(!\Illuminate\Support\Facades\Schema::hasTable($table))throw new RuntimeException('Tabella del modulo assente: '.$table);
        foreach($package['areas']??[] as $area) {
            if(!DB::table('menu_sections')->where('key',$area['key'])->where('module_id',$module->id)->exists())throw new RuntimeException('Area di modulo non collegata: '.$area['key']);
            foreach($area['items'] as $item) if(!\Illuminate\Support\Facades\Route::has($item['route']))throw new RuntimeException('Rotta non disponibile: '.$item['route']);
        }
        return ['code'=>$code,'installed'=>$module->version,'available'=>$package['version'],'active'=>$module->is_active];
    }
}
