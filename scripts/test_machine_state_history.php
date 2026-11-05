<?php

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

function checkHistory(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
    echo 'OK '.$message.PHP_EOL;
}

checkHistory(! Schema::hasTable('PRD_work_unit_link'), 'tabella collegamenti rimossa');
checkHistory(! Route::has('produzione.link-macchine.index') && ! Route::has('machine-configuration.index'), 'pagine configurazione rimosse');
$originalCount = DB::table('PRD_work_unit_state')->count();
checkHistory($originalCount > 0 && DB::table('PRD_work_unit_state')->where('is_simulated', true)->count() === $originalCount, 'storico simulato presente');
checkHistory(! DB::table('PRD_work_unit_state')->where('is_simulated', true)->where(fn ($q) => $q->whereNull('ended_at')->orWhere('ended_at', '>=', now()))->exists(), 'simulazioni chiuse e nel passato');
$overlaps = DB::selectOne('SELECT count(*) AS n FROM "PRD_work_unit_state" a JOIN "PRD_work_unit_state" b ON a.work_unit_id=b.work_unit_id AND a.id<b.id AND tstzrange(a.started_at,a.ended_at,\'[)\') && tstzrange(b.started_at,b.ended_at,\'[)\')');
checkHistory((int) $overlaps->n === 0, 'nessun intervallo sovrapposto');
$sample = (array) DB::table('PRD_work_unit_state')->first();
unset($sample['id'], $sample['source_event_id'], $sample['year'], $sample['month'], $sample['week']);
$checks = [
    ['sovrapposizione rifiutata', $sample, ['23P01']],
    ['macchina inesistente rifiutata', array_replace($sample, ['work_unit_id' => -999]), ['23503']],
    ['stato inesistente rifiutato', array_replace($sample, ['state_id' => -999, 'started_at' => now(), 'ended_at' => now()->addMinutes(10), 'last_observed_at' => now()]), ['23503']],
    ['fine precedente all’inizio rifiutata', array_replace($sample, ['ended_at' => $sample['started_at']]), ['23514']],
    ['simulazione non identificata rifiutata', array_replace($sample, ['source' => 'DRIVER']), ['23514']],
];
DB::beginTransaction();
try {
    foreach ($checks as [$label, $data, $codes]) {
        DB::beginTransaction();
        try {
            DB::table('PRD_work_unit_state')->insert($data);
            throw new RuntimeException('Vincolo assente: '.$label);
        } catch (Illuminate\Database\QueryException $e) {
            checkHistory(in_array($e->getCode(), $codes, true), $label);
        } finally {
            DB::rollBack();
        }
    }
    $time = now();
    $open = array_replace($sample, ['source' => 'DRIVER', 'quality' => 'DIRECT', 'is_simulated' => false, 'started_at' => $time, 'ended_at' => null, 'last_observed_at' => $time]);
    DB::table('PRD_work_unit_state')->insert($open);
    DB::beginTransaction();
    try {
        DB::table('PRD_work_unit_state')->insert(array_replace($open, ['started_at' => $time->copy()->addMinute(), 'last_observed_at' => $time->copy()->addMinute()]));
        throw new RuntimeException('Secondo intervallo aperto accettato');
    } catch (Illuminate\Database\QueryException $e) {
        checkHistory(in_array($e->getCode(), ['23505', '23P01'], true), 'secondo intervallo aperto rifiutato');
    } finally {
        DB::rollBack();
    }
} finally {
    DB::rollBack();
}

$item = App\Models\MenuItem::with('section.groups')->where('route_name', 'produzione.macchine.index')->firstOrFail();
$user = App\Models\User::whereHas('groups', fn ($q) => $q->whereIn('user_groups.id', $item->section->groups->pluck('id'))->where('user_groups.is_active', true))->firstOrFail();
Illuminate\Support\Facades\Auth::setUser($user);
$app['view']->share('errors', new Illuminate\Support\ViewErrorBag());
$controller = $app->make(PortalModules\Produzione\Http\Controllers\ProductionMasterController::class);
DB::beginTransaction();
try {
    DB::table('PRD_work_unit')->where('id', $sample['work_unit_id'])->update(['is_connected' => false]);
    foreach (['0', '1'] as $flag) {
        $r = Illuminate\Http\Request::create('/produzione/macchine', 'GET', ['is_connected' => $flag]);
        $app->instance('request', $r);
        $r->setLaravelSession($app['session']->driver());
        $r->setUserResolver(fn () => $user);
        $route = Route::getRoutes()->match($r);
        $r->setRouteResolver(fn () => $route);
        $view = $controller->index($r);
        checkHistory($view->getData()['records']->total() === DB::table('PRD_work_unit')->where('is_connected', $flag === '1')->count(), 'filtro collegamento '.$flag);
        checkHistory(str_contains($view->render(), 'name="is_connected"'), 'campo collegamento presente in pagina');
    }
} finally {
    DB::rollBack();
}
checkHistory(DB::table('PRD_work_unit_state')->count() === $originalCount, 'nessun dato di prova residuo');
