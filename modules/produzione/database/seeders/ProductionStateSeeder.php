<?php

namespace PortalModules\Produzione\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductionStateSeeder extends Seeder
{
    public function run(): void
    {
        $states = [
            ['OFF', 'Spenta', 'Macchina spenta, quando il dato è effettivamente rilevabile.', '#64748B'],
            ['IDLE', 'Accesa in attesa', 'Macchina accesa, senza lavorazione in corso.', '#EAB308'],
            ['RUNNING', 'Lavorazione', 'Ciclo produttivo in esecuzione.', '#22C55E'],
            ['SETUP', 'Attrezzaggio', 'Cambio formato, utensili o preparazione della macchina.', '#3B82F6'],
            ['FAULT', 'Guasto / Allarme bloccante', 'Anomalia che impedisce la lavorazione.', '#EF4444'],
            ['MAINTENANCE', 'Manutenzione', 'Intervento manutentivo in corso.', '#A855F7'],
            ['UNKNOWN', 'Sconosciuto', 'Informazioni insufficienti per determinare lo stato operativo della macchina.', '#94A3B8'],
        ];

        DB::transaction(function () use ($states) {
            foreach ($states as [$code, $name, $description, $color]) {
                // Mantiene eventuali personalizzazioni e non duplica gli stati già presenti.
                if (DB::table('PRD_state')->where('code', $code)->exists()) {
                    continue;
                }

                DB::table('PRD_state')->insert([
                    'code' => $code,
                    'name' => $name,
                    'description' => $description,
                    'color' => $color,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });
    }
}
