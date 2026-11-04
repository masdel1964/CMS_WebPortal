<?php

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\MenuItem;
use App\Models\User;
use App\Services\ProductionStatistics;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

function verifyStatistics(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
    echo 'OK '.$message.PHP_EOL;
}
$service = $app->make(ProductionStatistics::class);
$machine = DB::table('PRD_work_unit')->orderBy('id')->first();
$beforeHistory = DB::table('PRD_work_unit_state')->count();
$beforeCalendar = DB::table('PRD_work_unit_schedule')->count();
$item = MenuItem::with('section.groups')->where('route_name', 'produzione.statistiche.index')->firstOrFail();
$user = User::whereHas('groups', fn ($q) => $q->whereIn('user_groups.id', $item->section->groups->pluck('id'))->where('user_groups.is_active', true))->firstOrFail();
Auth::setUser($user);
$app['view']->share('errors', new Illuminate\Support\ViewErrorBag());
$run = function (array $values = []) use ($app, $user) {
    $request = Request::create('/produzione/statistiche', 'GET', $values);
    $app->instance('request', $request);
    $request->setLaravelSession($app['session']->driver());
    $request->setUserResolver(fn () => $user);
    $route = Route::getRoutes()->match($request);
    $request->setRouteResolver(fn () => $route);
    return $route->run();
};
verifyStatistics(str_contains($run()->render(), 'Ore disponibili e lavorate per giorno'), 'pagina iniziale con i dati simulati esistenti');
DB::beginTransaction();
try {
    DB::table('PRD_work_unit_state')->where('work_unit_id', $machine->id)->delete();
    DB::table('PRD_work_unit_schedule')->delete();
    $machine->use_standard_schedule = true;
    DB::table('PRD_work_unit')->where('id', $machine->id)->update(['use_standard_schedule' => true]);
    $from = CarbonImmutable::parse('2026-10-19 00:00:00', 'Europe/Rome');
    $until = $from->addDays(2);
    $states = DB::table('PRD_state')->pluck('id', 'code');
    $add = function ($code, $start, $end, $observed, $simulated = true) use ($machine, $states) {
        DB::table('PRD_work_unit_state')->insert([
            'work_unit_id' => $machine->id, 'area_id' => $machine->area_id, 'state_id' => $states[$code],
            'started_at' => $start, 'ended_at' => $end, 'last_observed_at' => $observed,
            'source' => $simulated ? 'SIMULATION' : 'DRIVER', 'quality' => $simulated ? 'SIMULATED' : 'DIRECT', 'is_simulated' => $simulated,
        ]);
    };
    $add('RUNNING', $from->subHour(), $from->addHour(), $from->addHour());
    $add('IDLE', $from->addHour(), $from->addHours(2), $from->addHours(2));
    $add('UNKNOWN', $from->addHours(2), $from->addHours(3), $from->addHours(3));
    $add('RUNNING', $from->addDay(), $from->addDay()->addHours(2), $from->addDay()->addHours(2));
    $add('FAULT', $from->addDay()->addHours(2), null, $from->addDay()->addHours(3));
    $add('RUNNING', $from->addHours(10), $from->addHours(11), $from->addHours(11), false);
    foreach (range(1, 7) as $day) {
        DB::table('PRD_work_unit_schedule')->insert(['use_standard_schedule' => true, 'weekday' => $day, 'available_hours' => $day === 2 ? 0 : 24, 'valid_from' => $until->addDay()]);
    }
    $result = $service->calculate($machine, $from, $until);
    verifyStatistics($result['observed'] === 6.0 && $result['running'] === 3.0, 'durate ritagliate e dati reali esclusi');
    verifyStatistics($result['days']['2026-10-19']['running'] === 1.0 && $result['days']['2026-10-20']['running'] === 2.0, 'intervalli ripartiti alle mezzanotti');
    verifyStatistics($result['unknown'] === 1.0 && $result['missing'] === 42.0, 'sconosciuto e assenza dati distinti');
    verifyStatistics($result['coverage'] === 12.5 && $result['available'] === 24.0 && $result['utilization'] === 12.5, 'copertura e utilizzo calcolati sul denominatore corretto');
    verifyStatistics($result['meanRun'] === 1.5 && $result['runningCount'] === 2, 'regolarità dei periodi di lavorazione');
    $html = $run(['work_unit_id' => $machine->id, 'from' => '2026-10-19', 'to' => '2026-10-20'])->render();
    verifyStatistics(! str_contains(mb_strtolower($html), 'simulat') && ! str_contains($html, 'name="calendar_mode"') && str_contains($html, '<svg') && str_contains($html, 'ps-timeline-day'), 'cruscotto renderizzato con grafici e timeline');
    $dst = CarbonImmutable::parse('2026-10-25', 'Europe/Rome');
    $dstResult = $service->calculate($machine, $dst, $dst->addDay());
    verifyStatistics(abs($dstResult['duration'] - 25) < 0.000001, 'giornata del cambio ora di 25 ore');
    $machine->use_standard_schedule = false;
    $specific = $service->calculate($machine, $from, $until);
    verifyStatistics($specific['available'] === null, 'nessun fallback implicito dal calendario specifico allo standard');
    foreach ([1, 2] as $day) {
        DB::table('PRD_work_unit_schedule')->insert(['use_standard_schedule' => false, 'work_unit_id' => $machine->id, 'weekday' => $day, 'available_hours' => 8, 'valid_from' => $from]);
    }
    $specific = $service->calculate($machine, $from, $until);
    verifyStatistics($specific['available'] === 16.0, 'calendario specifico selezionato dal flag macchina');
    DB::table('menu_items')->where('id', $item->id)->update(['is_active' => false]);
    try {
        $run();
        throw new RuntimeException('Pagina accessibile con menu disabilitato');
    } catch (Symfony\Component\HttpKernel\Exception\HttpException $e) {
        verifyStatistics($e->getStatusCode() === 403, 'accesso vincolato alle autorizzazioni Produzione');
    }
} finally {
    DB::rollBack();
}
verifyStatistics(DB::table('PRD_work_unit_state')->count() === $beforeHistory && DB::table('PRD_work_unit_schedule')->count() === $beforeCalendar, 'storico e calendari originali conservati');
