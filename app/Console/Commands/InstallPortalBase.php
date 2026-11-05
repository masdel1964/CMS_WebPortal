<?php

namespace App\Console\Commands;

use App\Services\Modules\ModuleCatalog;
use App\Services\PortalDataResetter;
use App\Models\UserGroup;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/** Mantiene le migrazioni di compatibilità, selezionando soltanto quelle della base. */
class InstallPortalBase extends Command
{
    protected $signature='portal:base {operation : install|update}';
    protected $description='Installa o aggiorna solo la base, senza installare moduli tematici';

    public function handle(ModuleCatalog $catalog, PortalDataResetter $resetter): int
    {
        try {
            $operation=$this->argument('operation');
            if(!in_array($operation,['install','update'],true))throw new \RuntimeException('Operazione non valida.');
            if($operation==='install' && Schema::getTables())throw new \RuntimeException('Installazione base consentita solo su database vuoto.');
            $excluded=[];
            foreach($catalog->all() as $p)$excluded=array_merge($excluded,$p['legacy_migrations']??[]);
            $paths=array_values(array_filter(glob(database_path('migrations/*.php')),function($p)use($excluded){
                $name=basename($p);
                return !in_array($name,$excluded,true) && !preg_match('/production|work_unit|state_calendar|link_simulation|machine_configuration|machine_polling/', $name);
            }));
            $exit=Artisan::call('migrate',['--path'=>$paths,'--realpath'=>true,'--force'=>true]);
            $this->output->write(Artisan::output());
            if($exit!==0)return self::FAILURE;
            if($operation==='install')DB::transaction(function()use($resetter){$resetter->restoreDefaultStructure();UserGroup::syncSystemGroups();});
            $this->info('Base pronta; i moduli tematici si gestiscono separatamente.');return self::SUCCESS;
        } catch(Throwable $e){$this->error($e->getMessage());return self::FAILURE;}
    }
}
