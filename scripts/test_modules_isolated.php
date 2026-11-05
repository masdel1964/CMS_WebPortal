<?php

// Verifica distruttiva soltanto su PostgreSQL temporaneo: rifiuta la connessione operativa.
if (!getenv('PORTAL_MODULE_TEST_SOCKET') || !getenv('PORTAL_MODULE_TEST_ROOT')) {fwrite(STDERR,"Usare un database temporaneo isolato.\n");exit(1);}
require dirname(__DIR__).'/vendor/autoload.php';
$app=require dirname(__DIR__).'/bootstrap/app.php';
$app->afterBootstrapping(Illuminate\Foundation\Bootstrap\LoadConfiguration::class,function($app){
    $app['config']->set('database.default','pgsql');
    $app['config']->set('database.connections.pgsql',['driver'=>'pgsql','host'=>getenv('PORTAL_MODULE_TEST_SOCKET'),'port'=>55441,'database'=>'postgres','username'=>getenv('PORTAL_MODULE_TEST_USER'),'password'=>'','charset'=>'utf8','prefix'=>'','search_path'=>'public','sslmode'=>'disable','url'=>null]);
    $app['config']->set('cache.default','array');$app['config']->set('session.driver','array');
    $app['config']->set('modules.backup_path',getenv('PORTAL_MODULE_TEST_ROOT').'/backups');
    $app->usePublicPath(getenv('PORTAL_MODULE_TEST_ROOT').'/public');
});
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Artisan;
use App\Services\Modules\ModuleCatalog;
use App\Services\Modules\ModuleManager;
use App\Services\Modules\ModuleBackup;
use App\Models\PortalModule;
function checkModule(bool $value,string $label):void {if(!$value)throw new RuntimeException($label);echo 'OK '.$label.PHP_EOL;}
checkModule(Schema::getTables()===[],'database di test inizialmente vuoto');
$exit=Artisan::call('portal:base',['operation'=>'install']);
if($exit!==0){echo Artisan::output();exit(1);}
checkModule(!Schema::hasTable('PRD_work_unit') && DB::table('menu_sections')->count()===2,'base installata senza tabelle o area Produzione');
checkModule(DB::table('menu_sections')->where('key','amministrazione')->value('label')==='Supervisor','menu Supervisor presente');
$manager=$app->make(ModuleManager::class);
$manager->apply('produzione','install');
checkModule(PortalModule::available('produzione') && Schema::hasTable('PRD_work_unit_state'),'installazione separata Produzione');
checkModule(DB::table('PRD_state')->count()===7 && DB::table('PRD_work_unit_schedule')->count()===7 && DB::table('PRD_work_unit_state')->count()===0,'catalogo e calendario iniziali, nessuno storico simulato automatico');
checkModule(DB::table('portal_module_migrations')->count()===1 && DB::table('portal_module_updates')->where('operation','install')->where('status','success')->exists(),'registri di versione e operazione coerenti');
$backup=DB::table('portal_module_updates')->where('operation','install')->value('backup_path');
checkModule(is_file($backup.'/database.dump') && (fileperms($backup)&0777)===0700,'backup preventivo privato');
$manager->toggle('produzione',false);
checkModule(!PortalModule::available('produzione') && !App\Models\MenuSection::active()->where('key','produzione')->exists(),'disabilitazione nasconde area e conserva schema');
$r=Illuminate\Http\Request::create('/produzione/macchine');
try {(new App\Http\Middleware\EnsureModuleActive)->handle($r,fn()=>response('OK'),'produzione');throw new RuntimeException('Accesso diretto consentito');}
catch(Symfony\Component\HttpKernel\Exception\HttpException $e){checkModule($e->getStatusCode()===403,'URL diretto bloccato per modulo disabilitato');}
$manager->toggle('produzione',true);
checkModule(PortalModule::available('produzione'),'riabilitazione senza reinstallazione');
$fixture=getenv('PORTAL_MODULE_TEST_ROOT').'/fixture';
Illuminate\Support\Facades\File::copyDirectory(base_path('modules/produzione'),$fixture);
$package=json_decode(file_get_contents($fixture.'/manifest.json'),true);$package['path']=$fixture;$package['version']='1.1.0';
$catalog=new class($package) extends ModuleCatalog {
    public function __construct(public array $package){}
    public function get(string $code):array{return $this->package;}
    public function all():array{return ['produzione'=>$this->package];}
};
$testManager=new ModuleManager($catalog,$app->make(ModuleBackup::class));
file_put_contents($fixture.'/database/migrations/2026_11_05_110000_test_update.php', <<<'MIGRATION'
<?php return new class extends \Illuminate\Database\Migrations\Migration { public function up():void { \Illuminate\Support\Facades\DB::statement('ALTER TABLE "PRD_work_unit" ADD COLUMN module_update_test boolean DEFAULT false'); } };
MIGRATION);
$area=DB::table('PRD_area')->insertGetId(['site_id'=>DB::table('sites')->value('id'),'code'=>'TEST','name'=>'Test']);
$unit=DB::table('PRD_work_unit')->insertGetId(['area_id'=>$area,'code'=>'TEST','name'=>'Dati da preservare']);
$testManager->apply('produzione','update');
checkModule(PortalModule::where('code','produzione')->value('version')==='1.1.0' && Schema::hasColumn('PRD_work_unit','module_update_test') && DB::table('PRD_work_unit')->where('id',$unit)->exists(),'aggiornamento versione separato conserva dati');
$catalog->package['version']='1.2.0';
file_put_contents($fixture.'/database/migrations/2026_11_05_120000_test_failure.php', <<<'MIGRATION'
<?php return new class extends \Illuminate\Database\Migrations\Migration { public function up():void { \Illuminate\Support\Facades\DB::statement('ALTER TABLE "PRD_work_unit" ADD COLUMN rollback_test boolean'); throw new \RuntimeException('Fallimento controllato'); } };
MIGRATION);
try {$testManager->apply('produzione','update');throw new RuntimeException('Aggiornamento non fallito');}catch(RuntimeException $e){if($e->getMessage()!=='Fallimento controllato')throw $e;}
checkModule(!Schema::hasColumn('PRD_work_unit','rollback_test') && PortalModule::where('code','produzione')->value('version')==='1.1.0' && PortalModule::available('produzione'),'errore aggiornamento annulla DDL e mantiene versione precedente attiva');
checkModule(DB::table('portal_module_updates')->where('operation','update')->where('status','failed')->exists(),'fallimento registrato nello storico');
$catalog->package['required_base_version']='99.0.0';
try {$testManager->apply('produzione','update');throw new RuntimeException('Compatibilità non verificata');}catch(RuntimeException $e){checkModule(str_contains($e->getMessage(),'Versione base insufficiente'),'incompatibilità base rifiutata');}
echo 'OK ciclo base/modulo verificato su database isolato.'.PHP_EOL;
