<?php

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\MenuItem;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;

function checkSchedule(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
    echo 'OK '.$message.PHP_EOL;
}

$item = MenuItem::with('section.groups')->where('route_name', 'produzione.calendari.index')->firstOrFail();
$user = User::whereHas('groups', fn ($q) => $q->whereIn('user_groups.id', $item->section->groups->pluck('id'))->where('user_groups.is_active', true))->firstOrFail();
Auth::setUser($user);
$app['view']->share('errors', new Illuminate\Support\ViewErrorBag());
$run = function (string $method, array $data = []) use ($app, $user) {
    $request = Request::create('/produzione/calendari', $method, $data);
    $app->instance('request', $request);
    $request->setLaravelSession($app['session']->driver());
    $request->setUserResolver(fn () => $user);
    $route = Route::getRoutes()->match($request);
    $request->setRouteResolver(fn () => $route);

    return $route->run();
};
$before = DB::table('PRD_work_unit_schedule')->orderBy('id')->get()->toJson();
DB::beginTransaction();
try {
    DB::table('PRD_work_unit_schedule')->delete();
    $start = now()->subDays(2)->format('Y-m-d H:i:s.uP');
    foreach (range(1, 7) as $day) {
        DB::table('PRD_work_unit_schedule')->insert(['use_standard_schedule' => true, 'weekday' => $day, 'available_hours' => $day <= 5 ? 24 : 0, 'valid_from' => $start]);
    }
    $hours = [1 => 16, 2 => 16, 3 => 16, 4 => 16, 5 => 16, 6 => 0, 7 => 0];
    $original = DB::table('PRD_work_unit_schedule')->whereNull('valid_to')->value('valid_from');
    $payload = ['use_standard_schedule' => '1', 'active_version' => $original, 'hours' => $hours];
    $run('PATCH', $payload);
    $first = DB::table('PRD_work_unit_schedule')->whereNull('valid_to')->value('valid_from');
    checkSchedule(DB::table('PRD_work_unit_schedule')->where('valid_from', $original)->where('valid_to', $first)->count() === 7, 'versione precedente conservata fino all’attivazione della nuova');
    checkSchedule(DB::table('PRD_work_unit_schedule')->whereNull('valid_to')->sum('available_hours') == 80, 'nuova settimana standard attiva');
    $payload['active_version'] = $first;
    $payload['hours'][6] = 4;
    $run('PATCH', $payload);
    $second = DB::table('PRD_work_unit_schedule')->whereNull('valid_to')->value('valid_from');
    checkSchedule($first !== $second && DB::table('PRD_work_unit_schedule')->count() === 21, 'due salvataggi nello stesso giorno conservano due versioni distinte');
    checkSchedule(DB::table('PRD_work_unit_schedule')->whereNull('valid_to')->count() === 7, 'solo l’ultima settimana è attiva');
    checkSchedule(DB::table('PRD_work_unit_schedule')->where('valid_from', $first)->sum('available_hours') == 80, 'ore storiche non sovrascritte');
    foreach ([array_replace($payload, ['active_version' => $original]), array_replace($payload, ['active_version' => $second, 'hours' => array_replace($hours, [1 => 25])]), array_replace($payload, ['active_version' => $second, 'hours' => [1 => 16]])] as $invalid) {
        try {
            $run('PATCH', $invalid);
            throw new RuntimeException('Calendario non valido accettato');
        } catch (ValidationException $exception) {
            checkSchedule(true, 'rifiutati versione superata o dati non validi');
        }
    }
    $machine = DB::table('PRD_work_unit')->value('id');
    $specific = array_replace($payload, ['use_standard_schedule' => '0', 'work_unit_id' => $machine, 'active_version' => '']);
    $run('PATCH', $specific);
    $specific['active_version'] = DB::table('PRD_work_unit_schedule')->where('work_unit_id', $machine)->whereNull('valid_to')->value('valid_from');
    $specific['hours'][1] = 8;
    $run('PATCH', $specific);
    checkSchedule(DB::table('PRD_work_unit_schedule')->where('work_unit_id', $machine)->count() === 14 && DB::table('PRD_work_unit_schedule')->where('work_unit_id', $machine)->whereNull('valid_to')->count() === 7, 'anche il calendario specifico ha una sola versione attiva e conserva la precedente');
    checkSchedule(DB::table('PRD_work_unit_schedule')->where('use_standard_schedule', true)->whereNull('valid_to')->value('valid_from') === $second, 'modifica specifica non cambia lo standard');
    $html = $run('GET')->render();
    checkSchedule(str_contains($html, 'name="hours[7]"') && ! str_contains($html, 'name="valid_from"'), 'pagina standard senza scelta di decorrenza');
    checkSchedule(str_contains($run('GET', ['work_unit_id' => $machine])->render(), 'Storico delle versioni'), 'pagina specifica renderizzata con storico');
    checkSchedule(! str_contains($run('GET', ['scope' => 'machine'])->render(), 'name="hours[1]"'), 'prima si seleziona la macchina, poi si modifica il calendario');
    DB::table('menu_items')->where('id', $item->id)->update(['is_active' => false]);
    try {
        $run('PATCH', $payload);
        throw new RuntimeException('Salvataggio consentito con voce disabilitata');
    } catch (Symfony\Component\HttpKernel\Exception\HttpException $exception) {
        checkSchedule($exception->getStatusCode() === 403, 'autorizzazione verificata anche al salvataggio');
    }
} finally {
    DB::rollBack();
}
checkSchedule(DB::table('PRD_work_unit_schedule')->orderBy('id')->get()->toJson() === $before, 'dati originali conservati');
