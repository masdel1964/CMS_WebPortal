{{-- Visualizza lo stato macchine e lo aggiorna periodicamente. --}}
@extends("layouts.app")

@section("title", "Dashboard Machines")

@section("content")
    <div class="page-header machines-page-header">
        <div>
            <h1>Stato macchine</h1>
            <p>Monitoraggio Industria 4.0 tramite protocollo OPC-UA</p>
        </div>
        <div class="machines-meta" aria-live="polite">
            <div>Ultima lettura: <strong id="machines-last-read">-</strong></div>
            <div>Aggiornamento ogni {{ $refreshSeconds }} secondi</div>
        </div>
    </div>

    <div class="machines-summary" aria-label="Riepilogo macchine">
        <div class="machines-summary-card"><span>Totali</span><strong id="machines-total">0</strong></div>
        <div class="machines-summary-card is-working"><span>In lavorazione</span><strong id="machines-working">0</strong></div>
        <div class="machines-summary-card is-online"><span>Accese</span><strong id="machines-on">0</strong></div>
        <div class="machines-summary-card is-offline"><span>Offline / spente</span><strong id="machines-offline">0</strong></div>
    </div>

    <div class="machines-filters">
        <label for="machines-plant-filter">Stabilimento</label>
        <select id="machines-plant-filter">
            <option value="">Tutti gli stabilimenti</option>
        </select>
    </div>

    <div id="machines-error" class="machines-error" role="alert" hidden></div>
    <section id="machines-list" class="machines-list" aria-live="polite" aria-busy="true"></section>
    <div id="machines-empty" class="machines-empty" hidden>Nessuna macchina presente nello snapshot.</div>

    {{-- Richiede lo stato macchine e aggiorna la dashboard alla frequenza prevista. --}}
    <script>
        (() => {
            const statusUrl = @json(route("dashboard-machines.status"));
            const refreshMs = @json($refreshSeconds * 1000);
            const list = document.getElementById("machines-list");
            const empty = document.getElementById("machines-empty");
            const errorBox = document.getElementById("machines-error");
            const lastRead = document.getElementById("machines-last-read");
            const plantFilter = document.getElementById("machines-plant-filter");
            let latestData = null;
            const counters = {
                total: document.getElementById("machines-total"),
                working: document.getElementById("machines-working"),
                on: document.getElementById("machines-on"),
                offline: document.getElementById("machines-offline"),
            };

            const valueOrDash = (value) => value === null || value === undefined || value === "" ? "-" : String(value);
            const normalized = (value) => String(value || "").trim().toLocaleLowerCase("it-IT");

            function formatDate(value) {
                if (!value) return "-";
                const date = new Date(value);
                return Number.isNaN(date.getTime()) ? String(value) : date.toLocaleString("it-IT");
            }

            function element(tag, className, text) {
                const node = document.createElement(tag);
                if (className) node.className = className;
                if (text !== undefined) node.textContent = text;
                return node;
            }

            function valueField(label, value) {
                const wrapper = element("div", "machine-value");
                wrapper.append(element("div", "machine-field-label", label));
                wrapper.append(element("div", "", valueOrDash(value)));
                return wrapper;
            }

            function updatePlantOptions(machines) {
                const selected = plantFilter.value;
                const plants = [...new Set(machines.map((item) => valueOrDash((item.machine || {}).plant)))]
                    .sort((a, b) => a.localeCompare(b, "it"));

                plantFilter.replaceChildren(new Option("Tutti gli stabilimenti", ""));
                plants.forEach((plant) => plantFilter.add(new Option(plant, plant)));
                plantFilter.value = plants.includes(selected) ? selected : "";
            }

            function render(data, refreshFilters = false) {
                const allMachines = Array.isArray(data.machines) ? [...data.machines] : [];
                if (refreshFilters) updatePlantOptions(allMachines);

                const selectedPlant = plantFilter.value;
                const machines = selectedPlant
                    ? allMachines.filter((item) => valueOrDash((item.machine || {}).plant) === selectedPlant)
                    : allMachines;
                machines.sort((left, right) => {
                    const a = left.machine || {};
                    const b = right.machine || {};
                    return valueOrDash(a.plant).localeCompare(valueOrDash(b.plant), "it")
                        || valueOrDash(a.department).localeCompare(valueOrDash(b.department), "it")
                        || valueOrDash(a.name).localeCompare(valueOrDash(b.name), "it");
                });

                const summary = { total: machines.length, working: 0, on: 0, offline: 0 };
                const fragment = document.createDocumentFragment();
                let currentPlant = null;

                for (const item of machines) {
                    const machine = item.machine || {};
                    const production = item.production || {};
                    const alarm = item.alarm || {};
                    const process = item.process || {};
                    const connection = item.connection || {};
                    const online = normalized(connection.state) === "online";
                    const state = online ? normalized(machine.state) || "sconosciuto" : "offline";
                    const quality = !online ? "bad" : Object.keys(item.errors || {}).length ? "partial" : "good";
                    const plant = valueOrDash(machine.plant);

                    if (!online || state === "spenta") summary.offline++;
                    else if (state === "lavorazione") summary.working++;
                    else summary.on++;

                    if (plant !== currentPlant) {
                        currentPlant = plant;
                        fragment.append(element("h2", "machines-plant-group", plant));
                    }

                    const row = element("article", "machine-row");
                    const identity = element("div", "machine-name");
                    identity.append(element("strong", "", valueOrDash(machine.name)));
                    identity.append(element("span", "", valueOrDash(machine.department)));
                    identity.append(element("span", "", valueOrDash(connection.endpoint) + " · " + valueOrDash(connection.state)));

                    const stateNode = element("div", "machine-state " + state);
                    stateNode.append(element("span", "machine-state-dot"));
                    stateNode.append(element("span", "", online ? valueOrDash(machine.state) : "Offline"));

                    const badgeText = alarm.active ? "Allarme" : quality === "good" ? "Dati OK" : quality === "partial" ? "Dati parziali" : "Non raggiungibile";
                    const badge = element("div", "machine-quality " + quality + (alarm.active ? " alarm" : ""), badgeText);
                    const producedPieces = production.producedPieces ?? production.goodPieces;
                    row.append(identity, stateNode, valueField("Programma / Job", machine.program), valueField("Tempo ciclo", production.cycleTime), valueField("Pezzi prod.", producedPieces), badge);
                    row.title = "Processo: " + valueOrDash(process.current) + " · Pezzi: " + valueOrDash(producedPieces) + " / " + valueOrDash(production.targetPieces);
                    fragment.append(row);
                }

                list.replaceChildren(fragment);
                Object.entries(summary).forEach(([key, value]) => counters[key].textContent = value);
                lastRead.textContent = formatDate(data.generated_at);
                empty.hidden = machines.length > 0;
                list.setAttribute("aria-busy", "false");
            }

            async function loadStatus() {
                try {
                    const response = await fetch(statusUrl, { cache: "no-store", headers: { "Accept": "application/json" } });
                    const data = await response.json().catch(() => ({}));
                    if (!response.ok) throw new Error(data.message || "Errore HTTP " + response.status);
                    latestData = data;
                    render(data, true);
                    errorBox.hidden = true;
                } catch (error) {
                    errorBox.textContent = "Impossibile aggiornare lo stato: " + error.message;
                    errorBox.hidden = false;
                    list.setAttribute("aria-busy", "false");
                }
            }

            plantFilter.addEventListener("change", () => {
                if (latestData) render(latestData);
            });

            loadStatus();
            window.setInterval(loadStatus, refreshMs);
        })();
    </script>
@endsection
