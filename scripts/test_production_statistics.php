<?php

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\MenuItem;
use App\Models\User;
use PortalModules\Produzione\Services\ProductionStatistics;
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
$initial = $run();
verifyStatistics($initial->getData()['machine'] === null && $initial->getData()['result'] === null && str_contains($initial->render(), 'data-statistics-empty'), 'apertura senza macchina e indicatori azzerati');
verifyStatistics($item->label === 'Statistiche macchina', 'voce di menu rinominata');
DB::beginTransaction();
try {
    DB::table('PRD_work_unit_state')->where('work_unit_id', $machine->id)->delete();
    DB::table('PRD_work_unit_schedule')->delete();
    $machine->use_standard_schedule = true;
    DB::table('PRD_work_unit')->where('id', $machine->id)->update(['use_standard_schedule' => true]);
    $from = CarbonImmutable::parse('2026-10-19 00:00:00', 'Europe/Rome');
    $until = $from->addDays(2);
    $states = DB::table('PRD_state')->pluck('id', 'code');
    $add = function ($code, $start, $end, $observed, $simulated = true, $quality = null) use ($machine, $states) {
        DB::table('PRD_work_unit_state')->insert([
            'work_unit_id' => $machine->id, 'area_id' => $machine->area_id, 'state_id' => $states[$code],
            'started_at' => $start, 'ended_at' => $end, 'last_observed_at' => $observed,
            'source' => $simulated ? 'SIMULATION' : 'DRIVER', 'quality' => $quality ?? ($simulated ? 'SIMULATED' : 'DIRECT'), 'is_simulated' => $simulated,
        ]);
    };
    $add('RUNNING', $from->subHour(), $from->addHour(), $from->addHour());
    $add('IDLE', $from->addHour(), $from->addHours(2), $from->addHours(2));
    $add('UNKNOWN', $from->addHours(2), $from->addHours(3), $from->addHours(3));
    $add('RUNNING', $from->addDay(), $from->addDay()->addHours(2), $from->addDay()->addHours(2));
    $add('FAULT', $from->addDay()->addHours(2), $from->addDay()->addHours(3), $from->addDay()->addHours(3));
    $add('RUNNING', $from->addHours(10), $from->addHours(11), $from->addHours(11), false);
    foreach (range(1, 7) as $day) {
        DB::table('PRD_work_unit_schedule')->insert(['use_standard_schedule' => true, 'weekday' => $day, 'available_hours' => $day === 2 ? 0 : 24, 'valid_from' => $until->addDay()]);
    }
    $add('RUNNING', $from->addHours(12), $from->addHours(13), $from->addHours(12), false, 'MISSING');
    $add('IDLE', $from->addDays(3), $from->addDays(4), $from->addDays(3), false, 'MISSING');
    $result = $service->calculate($machine, $from, $until);
    verifyStatistics($result['recordCount'] === 7 && count($result['days']['2026-10-19']['segments']) === 5, 'MISSING incluso solo all’istante della lettura e mostrato nella timeline');
    $pointDates = $service->availableDates([$machine->id]);
    verifyStatistics($pointDates[$machine->id][2026]['months'][10] === [18, 19, 20, 22], 'MISSING rende disponibile soltanto il giorno della lettura');
    verifyStatistics($result['observed'] === 7.0 && $result['running'] === 4.0, 'durate ritagliate con dati reali e simulati e nessuna durata MISSING');
    verifyStatistics($result['days']['2026-10-19']['running'] === 2.0 && $result['days']['2026-10-20']['running'] === 2.0, 'intervalli ripartiti alle mezzanotti');
    verifyStatistics($result['unknown'] === 1.0 && $result['missing'] === 41.0, 'sconosciuto e assenza dati distinti');
    verifyStatistics(abs($result['coverage'] - 100 * 7 / 48) < 0.000001 && $result['available'] === 24.0 && abs($result['utilization'] - 100 * 4 / 24) < 0.000001, 'copertura e utilizzo calcolati sul denominatore corretto');
    verifyStatistics(abs($result['meanRun'] - 4 / 3) < 0.000001 && $result['runningCount'] === 3, 'regolarità dei periodi di lavorazione');
    $real = $service->calculate($machine, $from, $until, 'real');
    $simulated = $service->calculate($machine, $from, $until, 'simulated');
    verifyStatistics($real['recordCount'] === 2 && $real['running'] === 1.0 && $simulated['recordCount'] === 5 && $simulated['running'] === 3.0, 'selettore separa dati reali e simulati mantenendo MISSING puntuale');
    verifyStatistics($service->availableDates([$machine->id], 'real')[$machine->id][2026]['months'][10] === [19, 22], 'periodi disponibili filtrati per origine reale');
    // Dati aggiuntivi per verificare disponibilità e confini ISO anche in altri anni.
    foreach (['2024-02-29', '2024-12-30', '2025-01-01'] as $date) {
        $sampleDay = CarbonImmutable::parse($date, 'Europe/Rome');
        $add('IDLE', $sampleDay, $sampleDay->addHour(), $sampleDay->addHour());
    }
    $html = $run(['work_unit_id' => $machine->id, 'year' => 2026, 'week' => 43])->render();
    verifyStatistics(str_contains($html, 'id="ps-data-source"') && ! str_contains($html, 'name="calendar_mode"') && str_contains($html, '<svg') && str_contains($html, 'ps-timeline-day'), 'cruscotto renderizzato con grafici e timeline');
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
    $weekView = $run(['work_unit_id' => $machine->id, 'year' => 2026, 'week' => 43]);
    verifyStatistics($weekView->getData()['from']->toDateString() === '2026-10-19' && $weekView->getData()['to']->toDateString() === '2026-10-25' && count($weekView->getData()['result']['days']) === 7, 'settimana ISO da lunedì a domenica');
    $dayView = $run(['work_unit_id' => $machine->id, 'year' => 2026, 'month' => 10, 'day' => 19]);
    verifyStatistics(count($dayView->getData()['result']['days']) === 1 && $dayView->getData()['result']['running'] === 2.0, 'analisi di un singolo giorno');
    $yearView = $run(['work_unit_id' => $machine->id, 'year' => 2025]);
    verifyStatistics(count($yearView->getData()['result']['days']) === 365 && count($yearView->getData()['chartDays']) === 12 && str_contains($yearView->render(), 'per mese'), 'analisi anno intero con grafici mensili');
    $leapView = $run(['work_unit_id' => $machine->id, 'year' => 2024]);
    verifyStatistics(count($leapView->getData()['result']['days']) === 366, 'anno bisestile completo');
    $boundary = $run(['work_unit_id' => $machine->id, 'year' => 2025, 'week' => 1]);
    verifyStatistics($boundary->getData()['from']->toDateString() === '2024-12-30', 'settimana ISO al cambio anno');
    $monthView = $run(['work_unit_id' => $machine->id, 'year' => 2026, 'month' => 10]);
    verifyStatistics(count($monthView->getData()['result']['days']) === 31 && $monthView->getData()['period'] === 'month', 'anno e mese analizzano il mese intero');
    $february = $run(['work_unit_id' => $machine->id, 'year' => 2024, 'month' => 2, 'day' => 29]);
    verifyStatistics($february->getData()['from']->toDateString() === '2024-02-29', 'giorno valido nell’anno bisestile');
    foreach ([
        ['year' => 2025, 'week' => 53], ['year' => 2099], ['year' => 2026, 'month' => 12, 'day' => 31],
        ['year' => 2025, 'month' => 2, 'day' => 29], ['year' => 2025, 'month' => 4, 'day' => 31],
        ['year' => 2025, 'month' => 13], ['year' => 2025, 'day' => 1],
        ['year' => 2025, 'month' => 1, 'week' => 1], ['year' => 2025, 'week' => 1, 'day' => 1],
        ['year' => 2025, 'month' => 1, 'week' => 1, 'day' => 1],
        ['month' => 1], ['week' => 1], ['day' => 1], ['year' => ''],
    ] as $invalidPeriod) {
        try {
            $run($invalidPeriod);
            throw new RuntimeException('Periodo non valido accettato: '.json_encode($invalidPeriod));
        } catch (Illuminate\Validation\ValidationException $exception) {
            verifyStatistics(true, 'combinazione, data o settimana non valida rifiutata');
        }
    }
    $options = $monthView->getData();
    verifyStatistics($options['monthOptions'] === [10] && $options['weekOptions'] === [] && $options['dayOptions'] === [18, 19, 20, 22], 'opzioni filtrate per macchina, anno e mese, inclusi intervalli a cavallo della mezzanotte');
    verifyStatistics($weekView->getData()['weekOptions'] === [42, 43] && $weekView->getData()['dayOptions'] === [], 'settimane filtrate per anno e giorni disabilitati senza mese');
    try {
        $run(['work_unit_id' => $machine->id, 'year' => 2026, 'month' => 9]);
        throw new RuntimeException('Mese senza dati accettato');
    } catch (Illuminate\Validation\ValidationException $exception) {
        verifyStatistics(true, 'selezione fuori dallo storico rifiutata anche dal server');
    }
    $formHtml = $monthView->render();
    foreach (['year', 'month', 'week', 'day'] as $field) {
        verifyStatistics(str_contains($formHtml, '<select name="'.$field.'"'), 'campo '.$field.' a tendina');
    }
    verifyStatistics($run(['site_id' => DB::table('PRD_area')->where('id', $machine->area_id)->value('site_id')])->getData()['result'] === null, 'filtri anagrafici senza selezione automatica della macchina');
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
