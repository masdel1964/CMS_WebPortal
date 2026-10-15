{{-- Consente di scegliere navigazione e palette con anteprima. --}}
@extends("layouts.app")

@section("title", "Layout")

@section("content")
    <div class="page-header">
        <div><h1>Layout</h1><p>Personalizza i colori e la navigazione del portale.</p></div>
    </div>

    @if (session("status")) <div class="status-message">{{ session("status") }}</div> @endif
    @if ($errors->any())
        <div class="error-message"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
    <form method="POST" action="{{ route("layout.update") }}" id="layout-form">
        @csrf
        @method("PATCH")

        <section class="menu-editor-create">
            <div class="menu-section-heading"><div><h2>Navigazione</h2><p>Scegli come visualizzare le aree e i relativi menu.</p></div></div>
            <div class="layout-navigation-options">
                @foreach ($navigations as $value => $label)
                    <label class="layout-navigation-option">
                        <input type="radio" name="navigation" value="{{ $value }}" @checked(old("navigation", $layout["navigation"]) === $value)>
                        <span><strong>{{ $label }}</strong><small>
                            @if ($value === "classic") Barra delle aree in alto e menu contestuale laterale.
                            @elseif ($value === "sidebar") Aree e menu disposti sul lato sinistro.
                            @else Barre e spazi ridotti per lasciare più spazio ai contenuti.
                            @endif
                        </small></span>
                    </label>
                @endforeach
            </div>
        </section>

        <section class="menu-editor-create">
            <div class="menu-section-heading"><div><h2>Palette colori</h2><p>Scegli una combinazione coordinata, progettata per mantenere un contrasto leggibile.</p></div></div>
            <div class="layout-palette-grid">
                @foreach ($palettes as $value => $palette)
                    <label class="layout-palette-option">
                        <input
                            type="radio"
                            name="palette"
                            value="{{ $value }}"
                            data-palette-colors='@json($palette["colors"])'
                            @checked(old("palette", $layout["palette"]) === $value)
                        >
                        <span class="layout-palette-swatches" aria-hidden="true">
                            @foreach (["header", "navigation", "accent", "background", "surface", "text"] as $color)
                                <i style="background: {{ $palette["colors"][$color] }}"></i>
                            @endforeach
                        </span>
                        <span class="layout-palette-copy">
                            <strong>{{ $palette["label"] }}</strong>
                            <small>{{ $palette["description"] }}</small>
                        </span>
                    </label>
                @endforeach
            </div>
        </section>

        <section class="menu-editor-create">
            <div class="menu-section-heading"><div><h2>Anteprima</h2><p>Le modifiche sono visibili qui prima del salvataggio.</p></div></div>
            <div class="layout-preview" id="layout-preview" data-navigation="{{ old("navigation", $layout["navigation"]) }}">
                <div class="layout-preview-header">Portale Aziendale</div>
                <div class="layout-preview-navigation"><span class="active">Dashboard</span><span>Amministrazione</span><span>Manutenzione</span></div>
                <div class="layout-preview-body">
                    <aside><strong>Dashboard</strong><span class="active">Panoramica</span><span>Stampe</span></aside>
                    <main><h3>Contenuto della pagina</h3><p>Anteprima del tema selezionato.</p><button type="button">Azione</button></main>
                </div>
            </div>
        </section>

        <div class="layout-form-actions"><button type="submit" class="primary-action">Salva layout</button></div>
    </form>

    {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
    <form method="POST" action="{{ route("layout.reset") }}" class="layout-reset-form" onsubmit="return confirm('Ripristinare il layout predefinito?')">
        @csrf @method("DELETE")
        <button type="submit" class="btn-secondary">Ripristina predefinito</button>
    </form>

    {{-- Aggiorna l’anteprima del layout e della palette selezionati. --}}
    <script>
        (() => {
            const preview = document.getElementById("layout-preview");
            const form = document.getElementById("layout-form");
            if (!preview || !form) return;
            const refresh = () => {
                const selected = form.querySelector('input[name="navigation"]:checked');
                preview.dataset.navigation = selected ? selected.value : "classic";
                const selectedPalette = form.querySelector('input[name="palette"]:checked');
                if (selectedPalette) {
                    const colors = JSON.parse(selectedPalette.dataset.paletteColors);
                    Object.entries(colors).forEach(([name, color]) => {
                        preview.style.setProperty("--preview-" + name, color);
                    });
                }
            };
            form.addEventListener("input", refresh);
            refresh();
        })();
    </script>
@endsection
