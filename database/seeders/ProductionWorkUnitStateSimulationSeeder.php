<?php

namespace Database\Seeders;

use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class ProductionWorkUnitStateSimulationSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            DB::statement('LOCK TABLE "PRD_work_unit_state" IN SHARE ROW EXCLUSIVE MODE');
            if (DB::table('PRD_work_unit_state')->where('is_simulated', true)->count() === 1000) {
                return;
            }
            if (DB::table('PRD_work_unit_state')->exists()) {
                throw new RuntimeException('Popolamento annullato: lo storico contiene già dati, che non verranno modificati.');
            }
            $machines = DB::table('PRD_work_unit')->orderBy('id')->get(['id', 'area_id']);
            $states = DB::table('PRD_state')->pluck('id', 'code');
            $cycle = ['OFF', 'IDLE', 'SETUP', 'RUNNING', 'IDLE', 'RUNNING', 'FAULT', 'MAINTENANCE', 'UNKNOWN'];
            if ($machines->isEmpty()) {
                throw new RuntimeException('Nessuna macchina disponibile per la simulazione.');
            }
            foreach (array_unique($cycle) as $code) {
                if (! isset($states[$code])) {
                    throw new RuntimeException('Stato necessario mancante: '.$code);
                }
            }
            $created = 0;
            $now = CarbonImmutable::now('UTC');
            $origin = CarbonImmutable::now('Europe/Rome')->startOfDay()->subDays(7);
            foreach ($machines as $i => $machine) {
                $count = intdiv(1000, $machines->count()) + ($i < 1000 % $machines->count() ? 1 : 0);
                $cursor = $origin;
                for ($n = 0; $n < $count; $n++) {
                    $end = $cursor->addMinutes(5 + (($n * 17 + $i * 3) % 56));
                    if ($end >= $now) {
                        throw new RuntimeException('Intervallo simulato fuori dal passato: popolamento annullato.');
                    }
                    DB::table('PRD_work_unit_state')->insert([
                        'work_unit_id' => $machine->id, 'state_id' => $states[$cycle[($n + $i) % count($cycle)]],
                        'area_id' => $machine->area_id, 'started_at' => $cursor, 'ended_at' => $end,
                        'last_observed_at' => $end->subMinute(), 'source' => 'SIMULATION', 'quality' => 'SIMULATED',
                        'is_simulated' => true, 'source_event_id' => (string) Str::uuid(), 'created_at' => $now, 'updated_at' => $now,
                    ]);
                    $cursor = $end;
                    $created++;
                }
            }
            if ($created !== 1000) {
                throw new RuntimeException('Numero di record simulati non corretto.');
            }
        });
    }
}
