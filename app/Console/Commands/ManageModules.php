<?php

namespace App\Console\Commands;

use App\Models\PortalModule;
use App\Services\Modules\ModuleCatalog;
use App\Services\Modules\ModuleManager;
use Illuminate\Console\Command;
use Throwable;

class ManageModules extends Command
{
    protected $signature='modules:manage {operation : list|install|update|enable|disable|check|assets} {code?}';
    protected $description='Gestisce separatamente i moduli tematici e le loro versioni';

    public function handle(ModuleCatalog $catalog, ModuleManager $manager): int
    {
        try {
            $operation=$this->argument('operation');$code=$this->argument('code');
            if($operation==='list') {
                $this->table(['Modulo','Installata','Pacchetto','Stato'],collect($catalog->all())->map(function($p) {
                    $m=PortalModule::where('code',$p['code'])->first();
                    return [$p['name'],$m?->version??'—',$p['version'],$m?->status??'available'];
                })->all());
                return self::SUCCESS;
            }
            if(!$code)throw new \RuntimeException('Specificare il codice del modulo.');
            match($operation) {
                'install','update'=>$manager->apply($code,$operation),
                'enable'=>$manager->toggle($code,true),
                'disable'=>$manager->toggle($code,false),
                'check'=>$this->line(json_encode($manager->check($code),JSON_UNESCAPED_UNICODE)),
                'assets'=>$manager->publishAssets($catalog->get($code)),
                default=>throw new \RuntimeException('Operazione non valida.'),
            };
            $this->info('Operazione completata.');return self::SUCCESS;
        } catch(Throwable $e) {$this->error($e->getMessage());return self::FAILURE;}
    }
}
