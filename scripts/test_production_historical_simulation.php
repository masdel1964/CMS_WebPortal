<?php

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

$summary = DB::selectOne(<<<'SQL'
WITH days AS (
    SELECT d::date AS day, d::timestamp AT TIME ZONE 'Europe/Rome' AS start_at,
        (d::date + 1)::timestamp AT TIME ZONE 'Europe/Rome' AS end_at
    FROM generate_series('2025-01-01'::date, (CURRENT_TIMESTAMP AT TIME ZONE 'Europe/Rome')::date, interval '1 day') AS d
), daily AS (
    SELECT d.day, m.id,
        COALESCE(sum(EXTRACT(EPOCH FROM (LEAST(h.ended_at, d.end_at) - GREATEST(h.started_at, d.start_at)))) FILTER (WHERE s.code = 'RUNNING'), 0) / 3600 AS running_hours,
        count(h.id) AS records
    FROM days d CROSS JOIN "PRD_work_unit" m
    LEFT JOIN "PRD_work_unit_state" h ON h.work_unit_id = m.id AND h.is_simulated
        AND h.started_at < d.end_at AND h.ended_at > d.start_at
    LEFT JOIN "PRD_state" s ON s.id = h.state_id
    WHERE m.is_connected
    GROUP BY d.day, m.id
), per_day AS (
    SELECT day, count(*) FILTER (WHERE running_hours BETWEEN 4 AND 15) AS working,
        count(*) FILTER (WHERE running_hours > 0 AND (running_hours < 4 OR running_hours > 15)) AS invalid_hours,
        count(*) FILTER (WHERE records = 0) AS missing_machines
    FROM daily GROUP BY day
)
SELECT count(*) AS days, min(working) AS min_working, max(working) AS max_working,
    count(*) FILTER (WHERE working < ceil((SELECT count(*) FROM "PRD_work_unit" WHERE is_connected) / 2.0)) AS invalid_days,
    sum(invalid_hours) AS invalid_hours, sum(missing_machines) AS missing_machines
FROM per_day
SQL);
foreach (['invalid_days', 'invalid_hours', 'missing_machines'] as $field) {
    if ((int) $summary->$field !== 0) {
        throw new RuntimeException('Verifica non superata: '.$field.' = '.$summary->$field);
    }
}
$invalid = DB::selectOne(<<<'SQL'
SELECT count(*) AS n FROM "PRD_work_unit_state" h
JOIN "PRD_work_unit" m ON m.id = h.work_unit_id
WHERE NOT h.is_simulated OR h.source <> 'SIMULATION' OR h.quality <> 'SIMULATED'
    OR NOT m.is_connected OR h.ended_at IS NULL OR h.ended_at > CURRENT_TIMESTAMP
    OR h.year IS DISTINCT FROM EXTRACT(YEAR FROM h.started_at AT TIME ZONE 'Europe/Rome')::smallint
    OR h.month IS DISTINCT FROM EXTRACT(MONTH FROM h.started_at AT TIME ZONE 'Europe/Rome')::smallint
    OR h.week IS DISTINCT FROM EXTRACT(WEEK FROM h.started_at AT TIME ZONE 'Europe/Rome')::smallint
SQL);
if ((int) $invalid->n !== 0) {
    throw new RuntimeException('Metadati, date o colonne temporali non corretti.');
}
$gaps = DB::selectOne(<<<'SQL'
WITH ordered AS (
    SELECT started_at, lag(ended_at) OVER (PARTITION BY work_unit_id ORDER BY started_at) AS previous_end
    FROM "PRD_work_unit_state"
)
SELECT count(*) AS n FROM ordered WHERE previous_end IS NOT NULL AND previous_end <> started_at
SQL);
if ((int) $gaps->n !== 0) {
    throw new RuntimeException('Storico non contiguo.');
}
echo "OK {$summary->days} giorni: da {$summary->min_working} a {$summary->max_working} macchine in lavorazione ogni giorno, sempre per 4–15 ore.".PHP_EOL;
echo 'OK storico contiguo, nessun dato futuro e anno/mese/settimana coerenti.'.PHP_EOL;
echo 'Record: '.DB::table('PRD_work_unit_state')->count().PHP_EOL;
