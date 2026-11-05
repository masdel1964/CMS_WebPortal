<?php

namespace PortalModules\Produzione\Database\Seeders;

use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/** Dataset esplicito 2025–oggi; non schedulato e utilizzabile solo a storico vuoto. */
class ProductionHistoricalSimulationSeeder extends Seeder
{
    public function run(): void
    {
        $timezone = 'Europe/Rome';
        $origin = CarbonImmutable::parse('2025-01-01', $timezone)->startOfDay();
        $cutoff = CarbonImmutable::now($timezone)->startOfMinute();
        if ($cutoff->secondsSinceMidnight() < 4 * 3600) {
            throw new RuntimeException('Per includere oggi senza dati futuri devono essere trascorse almeno quattro ore.');
        }
        DB::transaction(function () use ($origin, $cutoff, $timezone) {
            DB::statement('LOCK TABLE "PRD_work_unit_state" IN SHARE ROW EXCLUSIVE MODE');
            if (DB::table('PRD_work_unit_state')->exists()) {
                throw new RuntimeException('La tabella deve essere vuota: nessun dato esistente viene cancellato.');
            }
            $machines = DB::table('PRD_work_unit')->where('is_connected', true)->orderBy('id')->get(['id', 'area_id']);
            if ($machines->isEmpty()) {
                throw new RuntimeException('Nessuna macchina collegata.');
            }
            $states = DB::table('PRD_state')->pluck('id', 'code');
            foreach (['OFF', 'IDLE', 'SETUP', 'RUNNING', 'FAULT', 'MAINTENANCE', 'UNKNOWN'] as $code) {
                if (! isset($states[$code])) {
                    throw new RuntimeException('Stato mancante: '.$code);
                }
            }
            $minimum = (int) ceil($machines->count() / 2);
            $buffer = [];
            $created = 0;
            $days = 0;
            for ($day = $origin; $day < $cutoff; $day = $day->addDay()) {
                $dayEnd = $day->addDay()->min($cutoff);
                $duration = $dayEnd->getTimestamp() - $day->getTimestamp();
                $seed = (int) sprintf('%u', crc32($day->toDateString()));
                // La scelta è riproducibile per data; variano numero e identità delle macchine operative.
                $activeCount = $minimum + $seed % ($machines->count() - $minimum + 1);
                $active = $machines->sortBy(fn ($machine) => hash('sha256', $day->toDateString().':'.$machine->id))->take($activeCount)->pluck('id')->all();
                foreach ($machines as $machine) {
                    $variation = (int) sprintf('%u', crc32($day->toDateString().':'.$machine->id));
                    // RUNNING totale per macchina/giorno: 4–15 ore, mai oltre il tempo già trascorso oggi.
                    $running = in_array($machine->id, $active, true) ? (240 + $variation % (min(900, intdiv($duration, 60)) - 240 + 1)) * 60 : 0;
                    $remaining = $duration - $running;
                    if ($running > 0) {
                        $gaps = [
                            (int) floor($remaining * .30),
                            (int) floor($remaining * .10),
                            (int) floor($remaining * .15),
                            (int) floor($remaining * .10),
                            (int) floor($remaining * .10),
                        ];
                        $run1 = intdiv($running * 40, 100);
                        $run2 = intdiv($running * 35, 100);
                        $segments = [
                            ['OFF', $gaps[0]], ['SETUP', $gaps[1]], ['RUNNING', $run1], ['IDLE', $gaps[2]],
                            ['RUNNING', $run2], [$variation % 7 === 0 ? 'FAULT' : 'IDLE', $gaps[3]],
                            ['RUNNING', $running - $run1 - $run2],
                            [$variation % 19 === 0 ? 'MAINTENANCE' : ($variation % 29 === 0 ? 'UNKNOWN' : 'IDLE'), $gaps[4]],
                            ['OFF', $remaining - array_sum($gaps)],
                        ];
                    } else {
                        $first = intdiv($duration, 2);
                        $middle = intdiv($duration, 5);
                        $segments = [['OFF', $first], [$variation % 5 === 0 ? 'MAINTENANCE' : 'IDLE', $middle], ['OFF', $duration - $first - $middle]];
                    }
                    $cursor = $day->getTimestamp();
                    foreach ($segments as [$code, $seconds]) {
                        if ($seconds <= 0) {
                            continue;
                        }
                        $stop = $cursor + $seconds;
                        $buffer[] = [
                            'work_unit_id' => $machine->id, 'state_id' => $states[$code], 'area_id' => $machine->area_id,
                            'started_at' => CarbonImmutable::createFromTimestamp($cursor, $timezone)->toIso8601String(),
                            'ended_at' => CarbonImmutable::createFromTimestamp($stop, $timezone)->toIso8601String(),
                            'last_observed_at' => CarbonImmutable::createFromTimestamp($stop, $timezone)->toIso8601String(),
                            'source' => 'SIMULATION', 'quality' => 'SIMULATED', 'is_simulated' => true,
                            'source_event_id' => (string) Str::uuid(), 'created_at' => $cutoff, 'updated_at' => $cutoff,
                        ];
                        $cursor = $stop;
                        $created++;
                        if (count($buffer) >= 1000) {
                            DB::table('PRD_work_unit_state')->insert($buffer);
                            $buffer = [];
                        }
                    }
                    if ($cursor !== $dayEnd->getTimestamp()) {
                        throw new RuntimeException('Copertura giornaliera non corretta.');
                    }
                }
                $days++;
            }
            if ($buffer) {
                DB::table('PRD_work_unit_state')->insert($buffer);
            }
            $this->command?->info("Creati $created intervalli su $days giorni per {$machines->count()} macchine collegate; almeno $minimum macchine in lavorazione ogni giorno. Fine: {$cutoff->toIso8601String()}.");
        });
    }
}
