@extends("layouts.guest")

@section("title", "Stato macchine")

@section("body-class", "machine-status-page")

@push("styles")
<link rel="stylesheet" href="{{ asset('css/stato-macchine.css') }}?v={{ filemtime(public_path('css/stato-macchine.css')) }}">
@endpush

@section("header-content")
    <h1>Stato macchine</h1>
    <button id="fullscreen" type="button" hidden>Schermo intero</button>
@endsection

@section("content")
<main class="machine-monitor">
    <p>Aggiornamento automatico ogni {{ $refreshSeconds }} secondi. Ultima lettura: <strong id="last-read">—</strong></p>
    <p id="status-error" role="alert" hidden></p>
    <p id="loading" role="status">Caricamento dello stato delle macchine…</p>
    <nav id="pagination-controls" aria-label="Pagine macchine" hidden>
        <button id="page-previous" type="button" aria-label="Pagina precedente">← Indietro</button>
        <span id="page-indicator" role="status"></span>
        <button id="page-pause" type="button">Pausa</button>
        <button id="page-next" type="button" aria-label="Pagina successiva">Avanti →</button>
        <progress id="page-progress" max="100" value="0" aria-label="Tempo trascorso nella pagina"></progress>
    </nav>
    <div class="table-wrap">
        <table>
            <caption class="sr-only">Elenco e stato delle macchine</caption>
            <thead><tr><th scope="col">Macchina</th><th scope="col">Stabilimento</th><th scope="col">Reparto</th><th scope="col">Stato</th></tr></thead>
            <tbody id="machine-rows"></tbody>
        </table>
    </div>
</main>
<script src="{{ asset('js/machine-pagination.js') }}?v={{ filemtime(public_path('js/machine-pagination.js')) }}"></script>
<script>
(() => {
    const url = @json(route('stato-macchine.status', [], false));
    const refreshMs = @json($refreshSeconds * 1000);
    const rows = document.getElementById('machine-rows');
    const error = document.getElementById('status-error');
    const loading = document.getElementById('loading');
    const pagination = window.machinePagination(rows, @json($pagination));
    const labels = {spenta: 'Spenta', accesa: 'Accesa', produzione: 'Lavorazione', sconosciuto: 'Sconosciuto'};
    async function refresh() {
        try {
            const response = await fetch(url, {cache: 'no-store', headers: {Accept: 'application/json'}});
            const data = await response.json();
            if (!response.ok) throw new Error(data.message || 'Stato non disponibile.');
            if (!Array.isArray(data.machines)) throw new Error('Risposta non valida.');
            const fragment = document.createDocumentFragment();
            for (const machine of data.machines) {
                const row = document.createElement('tr');
                for (const key of ['name', 'plant', 'department', 'state']) {
                    const cell = document.createElement('td');
                    cell.dataset.label = {name: 'Macchina', plant: 'Stabilimento', department: 'Reparto', state: 'Stato'}[key];
                    if (key === 'state') {
                        const state = Object.hasOwn(labels, machine.state) ? machine.state : 'sconosciuto';
                        const badge = document.createElement('span');
                        badge.className = 'state ' + state;
                        badge.textContent = labels[state];
                        cell.append(badge);
                    } else cell.textContent = machine[key] || '—';
                    row.append(cell);
                }
                fragment.append(row);
            }
            rows.replaceChildren(fragment);
            const date = new Date(data.generated_at);
            document.getElementById('last-read').textContent = data.generated_at && !Number.isNaN(date.getTime()) ? date.toLocaleString('it-IT') : '—';
            loading.textContent = 'Nessuna macchina presente.';
            loading.hidden = data.machines.length > 0;
            error.hidden = true;
            pagination.update();
        } catch (exception) {
            error.textContent = 'Impossibile aggiornare lo stato. ' + exception.message + ' Gli eventuali dati visualizzati si riferiscono all’ultima lettura riuscita.';
            error.hidden = false;
            loading.hidden = true;
            pagination.update();
        } finally {
            window.setTimeout(refresh, refreshMs);
        }
    }
    const fullscreen = document.getElementById('fullscreen');
    if (document.fullscreenEnabled) {
        fullscreen.hidden = false;
        fullscreen.addEventListener('click', async () => {
            try {
                if (document.fullscreenElement) await document.exitFullscreen();
                else await document.documentElement.requestFullscreen();
            } catch (_) {
                fullscreen.textContent = 'Schermo intero non disponibile';
            }
        });
        document.addEventListener('fullscreenchange', () => {
            fullscreen.textContent = document.fullscreenElement ? 'Esci da schermo intero' : 'Schermo intero';
        });
    }
    refresh();
})();
</script>
@endsection
