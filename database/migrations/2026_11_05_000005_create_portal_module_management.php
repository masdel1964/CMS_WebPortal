<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('portal_modules', function (Blueprint $t) {
            $t->id(); $t->string('code', 80)->unique(); $t->string('name', 150);
            $t->text('description')->nullable(); $t->string('version', 30)->nullable();
            $t->string('required_base_version', 30); $t->string('table_prefix', 30)->unique();
            $t->boolean('is_active')->default(false); $t->string('status', 20)->default('available');
            $t->timestampTz('installed_at')->nullable(); $t->timestampsTz();
        });
        DB::statement("ALTER TABLE portal_modules ADD CONSTRAINT portal_module_status_check CHECK (status IN ('available','installing','installed','updating','error'))");
        Schema::create('portal_module_updates', function (Blueprint $t) {
            $t->id(); $t->foreignId('module_id')->constrained('portal_modules')->restrictOnDelete();
            $t->string('operation', 30); $t->string('from_version', 30)->nullable(); $t->string('to_version', 30)->nullable();
            $t->string('status', 20); $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->text('message')->nullable(); $t->text('backup_path')->nullable();
            $t->timestampTz('started_at'); $t->timestampTz('finished_at')->nullable();
        });
        Schema::create('portal_module_migrations', function (Blueprint $t) {
            $t->id(); $t->foreignId('module_id')->constrained('portal_modules')->restrictOnDelete();
            $t->string('migration', 255); $t->string('version', 30); $t->timestampTz('applied_at');
            $t->unique(['module_id', 'migration']);
        });
        Schema::table('menu_sections', function (Blueprint $t) {
            $t->foreignId('module_id')->nullable()->constrained('portal_modules')->restrictOnDelete();
        });
        if (is_file(base_path('modules/produzione/manifest.json'))) {
        $manifest=json_decode(file_get_contents(base_path('modules/produzione/manifest.json')),true,512,JSON_THROW_ON_ERROR);
        $tables=['PRD_area','PRD_work_center','PRD_work_unit','PRD_state','PRD_work_unit_schedule','PRD_work_unit_state'];
        $present=array_filter($tables, fn($name)=>Schema::hasTable($name));
        if ($present && count($present)!==count($tables)) throw new RuntimeException('Schema Produzione incompleto: adozione annullata.');
        $installed=count($present)===count($tables);
        $id=DB::table('portal_modules')->insertGetId([
            'code'=>'produzione','name'=>$manifest['name'],'description'=>$manifest['description'],
            'version'=>$installed?$manifest['version']:null,'required_base_version'=>$manifest['required_base_version'],
            'table_prefix'=>$manifest['table_prefix'],'status'=>$installed?'installed':'available','is_active'=>$installed,
            'installed_at'=>$installed?now():null,'created_at'=>now(),'updated_at'=>now(),
        ]);
        if ($installed) {
            DB::table('menu_sections')->where('key','produzione')->update(['module_id'=>$id]);
            DB::table('portal_module_migrations')->insert(['module_id'=>$id,'migration'=>'2026_11_05_100000_create_production_module_schema','version'=>$manifest['version'],'applied_at'=>now()]);
            DB::table('portal_module_updates')->insert(['module_id'=>$id,'operation'=>'adopt','from_version'=>null,'to_version'=>$manifest['version'],'status'=>'success','message'=>'Modulo esistente adottato senza modificare dati e menu.','started_at'=>now(),'finished_at'=>now()]);
        }
        }
        $section=DB::table('menu_sections')->where('key','amministrazione')->value('id');
        if ($section) DB::table('menu_items')->insert([
            'menu_section_id'=>$section,'label'=>'Moduli','route_name'=>'modules.index','url'=>'#',
            'sort_order'=>(int)DB::table('menu_items')->where('menu_section_id',$section)->max('sort_order')+10,
            'is_active'=>true,'created_at'=>now(),'updated_at'=>now(),
        ]);
        // Residui creati soltanto dalle migrazioni storiche della base: nessuna funzione attuale li usa.
        DB::table('menu_items')->whereIn('route_name',['machine-configuration.index','produzione.link-macchine.index','link-macchina.index'])->delete();
        DB::table('app_settings')->whereIn('key',['machines.polling.interval_minutes','machines.polling.last_run_at'])->delete();
    }

    public function down(): void
    {
        DB::table('menu_items')->where('route_name','modules.index')->delete();
        Schema::table('menu_sections',fn(Blueprint $t)=>$t->dropConstrainedForeignId('module_id'));
        Schema::drop('portal_module_migrations'); Schema::drop('portal_module_updates'); Schema::drop('portal_modules');
    }
};
