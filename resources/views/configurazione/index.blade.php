{{-- Raccoglie le impostazioni generali e il ripristino controllato dei dati. --}}
@extends("layouts.app")

@section("title", "Configurazione")

@section("content")
    <div class="page-header">
        <div>
            <h1>Configurazione</h1>
            <p>Parametri generali del portale.</p>
        </div>
    </div>

    @if (session("status"))
        <div class="notice notice-ok">{{ session("status") }}</div>
    @endif

    @if ($errors->any())
        <div class="notice notice-error">{{ $errors->first() }}</div>
    @endif

    <section class="menu-editor-create configuration-panel">
        {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
        <form method="POST" action="{{ route("configurazione.update") }}" class="auth-mode-form" enctype="multipart/form-data">
            @csrf
            @method("PATCH")

            <div class="configuration-block">
                <div class="configuration-block-heading">
                    <h2>Organizzazione</h2>
                    <p>Identita del portale e logo in testata.</p>
                </div>

                <div class="menu-form organization-form">
                    <label>
                        Nome organizzazione
                        <input
                            type="text"
                            name="organization_name"
                            value="{{ old("organization_name", $organizationName) }}"
                            maxlength="255"
                            required
                        >
                    </label>

                    <label class="organization-welcome-text">
                        Testo pagina di benvenuto
                        <textarea
                            name="organization_welcome_text"
                            rows="4"
                            maxlength="2000"
                            placeholder="Inserisci un messaggio da mostrare prima del login"
                        >{{ old("organization_welcome_text", \App\Models\AppSetting::organizationWelcomeText()) }}</textarea>
                        <small class="field-hint">Il testo verra mostrato nella pagina pubblica di benvenuto.</small>
                    </label>

                    <label>
                        Logo in testata
                        <input type="file" name="organization_logo" accept=".png,.jpg,.jpeg,.webp,.svg,image/png,image/jpeg,image/webp,image/svg+xml">
                        @error("organization_logo")
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                    </label>

                    <div class="organization-logo-preview">
                        <span>Logo attuale</span>
                        <img src="{{ $organizationLogoPath ? \Illuminate\Support\Facades\Storage::url($organizationLogoPath) : asset("images/logo_default.png") }}" alt="{{ $organizationName }}">
                    </div>
                </div>
                <div class="configuration-block-actions">
                    <button type="submit" class="primary-action">Salva</button>
                </div>
            </div>

            <div class="configuration-block">
                <div class="configuration-block-heading">
                    <h2>Servizio SMTP</h2>
                    <p>Parametri per l invio delle email dal portale.</p>
                </div>

                <div class="menu-form configuration-form">
                    <label class="check-field">
                        <input type="hidden" name="smtp_enabled" value="0">
                        <input type="checkbox" name="smtp_enabled" value="1" @checked(old("smtp_enabled", $smtp["enabled"]))>
                        <span>Abilita invio email tramite SMTP</span>
                    </label>
                    <label>Host SMTP
                        <input type="text" name="smtp_host" value="{{ old("smtp_host", $smtp["host"]) }}" maxlength="255" placeholder="smtp.example.com">
                    </label>
                    <label>Porta SMTP
                        <input type="number" name="smtp_port" value="{{ old("smtp_port", $smtp["port"]) }}" min="1" max="65535">
                    </label>
                    <label>Cifratura
                        <select name="smtp_scheme" required>
                            <option value="tls" @selected(old("smtp_scheme", $smtp["scheme"]) === "tls")>TLS</option>
                            <option value="ssl" @selected(old("smtp_scheme", $smtp["scheme"]) === "ssl")>SSL</option>
                        </select>
                    </label>
                    <label>Nome utente SMTP
                        <input type="text" name="smtp_username" value="{{ old("smtp_username", $smtp["username"]) }}" maxlength="255" autocomplete="off">
                    </label>
                    <label>Password SMTP
                        <input type="password" name="smtp_password" maxlength="255" autocomplete="new-password" placeholder="Lascia vuoto per mantenere quella attuale">
                    </label>
                    <label>Email mittente portale
                        <input type="email" name="organization_mail_from" value="{{ old("organization_mail_from", $organizationMailFrom) }}" maxlength="255" placeholder="nome@dominio.it">
                    </label>
                    <label>Destinatario email di prova
                        <input type="email" name="smtp_test_recipient" value="{{ old("smtp_test_recipient", auth()->user()?->email) }}" maxlength="255" placeholder="destinatario@dominio.it">
                    </label>
                </div>
                <div class="configuration-block-actions">
                    <button type="submit" class="primary-action">Salva</button>
                    <button type="submit" name="send_smtp_test" value="1" class="secondary-action">Salva e invia email di prova</button>
                </div>
            </div>

            <div class="configuration-block">
                <div class="configuration-block-heading">
                    <h2>Autenticazione</h2>
                    <p>Modalita con cui gli utenti accedono al portale.</p>
                </div>

                <label class="auth-mode-option">
                    <input type="radio" name="auth_mode" value="{{ \App\Models\AppSetting::AUTH_MODE_LOCAL }}" @checked(old("auth_mode", $authMode) === \App\Models\AppSetting::AUTH_MODE_LOCAL)>
                    <span>
                        <strong>Locale</strong>
                        <small>Utenti definiti dentro il portale.</small>
                    </span>
                </label>

                <label class="auth-mode-option">
                    <input type="radio" name="auth_mode" value="{{ \App\Models\AppSetting::AUTH_MODE_LDAP }}" @checked(old("auth_mode", $authMode) === \App\Models\AppSetting::AUTH_MODE_LDAP)>
                    <span>
                        <strong>LDAP</strong>
                        <small>Utenti definiti all'esterno e autenticati attraverso LDAP.</small>
                    </span>
                </label>

                <label class="auth-mode-option">
                    <input type="radio" name="auth_mode" value="{{ \App\Models\AppSetting::AUTH_MODE_MIXED }}" @checked(old("auth_mode", $authMode) === \App\Models\AppSetting::AUTH_MODE_MIXED)>
                    <span>
                        <strong>Misto</strong>
                        <small>Utenti definiti internamente ed esternamente.</small>
                    </span>
                </label>
                <div class="configuration-block-actions">
                    <button type="submit" class="primary-action">Salva</button>
                </div>
            </div>

            <div class="configuration-block">
                <div class="configuration-block-heading">
                    <h2>Sessioni</h2>
                    <p>Scadenza per inattivita e accessi simultanei degli utenti.</p>
                </div>

                <div class="menu-form configuration-form">
                    <label>
                        Tempo massimo di inattivita utenti generici
                        <input
                            type="number"
                            name="session_timeout_minutes"
                            value="{{ old("session_timeout_minutes", $sessionTimeoutMinutes) }}"
                            min="{{ \App\Models\AppSetting::MIN_SESSION_TIMEOUT_MINUTES }}"
                            max="{{ \App\Models\AppSetting::MAX_SESSION_TIMEOUT_MINUTES }}"
                            step="1"
                            required
                        >
                    </label>

                    <label class="check-field">
                        <input type="hidden" name="session_multiple_allowed" value="0">
                        <input
                            type="checkbox"
                            name="session_multiple_allowed"
                            value="1"
                            @checked(old("session_multiple_allowed", $multipleSessionsAllowed))
                        >
                        <span>Consenti piu sessioni contemporanee per lo stesso utente</span>
                    </label>
                </div>
                <div class="configuration-block-actions">
                    <button type="submit" class="primary-action">Salva</button>
                </div>
            </div>
            <div class="configuration-block">
                <div class="configuration-block-heading">
                    <h2>Database di scambio</h2>
                    <p>Parametri opzionali per una seconda connessione dati esterna al database principale.</p>
                </div>

                <div class="menu-form exchange-database-form">
                    <label class="check-field exchange-database-enabled">
                        <input type="hidden" name="exchange_database_enabled" value="0">
                        <input
                            type="checkbox"
                            name="exchange_database_enabled"
                            value="1"
                            @checked(old("exchange_database_enabled", $exchangeDatabase["enabled"] ?? false))
                        >
                        <span>Abilita secondo database per scambio dati</span>
                    </label>

                    <label>
                        Tipo database
                        <select name="exchange_database_driver" data-exchange-driver>
                            @foreach ($exchangeDatabaseDrivers as $driver => $label)
                                <option value="{{ $driver }}" @selected(old("exchange_database_driver", $exchangeDatabase["driver"] ?? "pgsql") === $driver)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>

                    <label data-exchange-field="host">
                        Host / percorso
                        <input
                            type="text"
                            name="exchange_database_host"
                            value="{{ old("exchange_database_host", $exchangeDatabase["host"] ?? "") }}"
                            maxlength="255"
                            placeholder="127.0.0.1 oppure percorso SQLite"
                        >
                    </label>

                    <label data-exchange-field="port">
                        Porta
                        <input
                            type="number"
                            name="exchange_database_port"
                            value="{{ old("exchange_database_port", $exchangeDatabase["port"] ?? ($exchangeDatabaseDefaultPorts[$exchangeDatabase["driver"] ?? "pgsql"] ?? "")) }}"
                            data-exchange-port
                            min="1"
                            max="65535"
                            step="1"
                            placeholder="5432"
                        >
                    </label>

                    <label data-exchange-field="database">
                        Nome database
                        <input
                            type="text"
                            name="exchange_database_database"
                            value="{{ old("exchange_database_database", $exchangeDatabase["database"] ?? "") }}"
                            maxlength="255"
                        >
                    </label>

                    <label data-exchange-field="username">
                        Utente
                        <input
                            type="text"
                            name="exchange_database_username"
                            value="{{ old("exchange_database_username", $exchangeDatabase["username"] ?? "") }}"
                            maxlength="255"
                        >
                    </label>

                    <label data-exchange-field="password">
                        Password
                        <input
                            type="password"
                            name="exchange_database_password"
                            maxlength="255"
                            autocomplete="current-password"
                            value="{{ old("exchange_database_password", $exchangeDatabase["password"] ?? "") }}"
                        >
                    </label>
                    <label class="check-field sqlsrv-option" data-exchange-field="sqlsrv">
                        <input type="hidden" name="exchange_database_sqlsrv_encrypt" value="0">
                        <input type="checkbox" name="exchange_database_sqlsrv_encrypt" value="1" @checked(old("exchange_database_sqlsrv_encrypt", $exchangeDatabase["sqlsrv_encrypt"] ?? true))>
                        <span>Cifra connessione SQL Server</span>
                    </label>

                    <label class="check-field sqlsrv-option" data-exchange-field="sqlsrv">
                        <input type="hidden" name="exchange_database_sqlsrv_trust_certificate" value="0">
                        <input type="checkbox" name="exchange_database_sqlsrv_trust_certificate" value="1" @checked(old("exchange_database_sqlsrv_trust_certificate", $exchangeDatabase["sqlsrv_trust_certificate"] ?? true))>
                        <span>Accetta certificato SQL Server self-signed/non verificato</span>
                    </label>
                </div>
                <div class="configuration-block-actions">
                    <a href="{{ route("prova.database-secondario.tabelle") }}" class="secondary-action">Tabelle DB secondario</a>
                    <button type="submit" name="check_exchange_database" value="1" class="secondary-action">Verifica collegamento</button>
                    <button type="submit" class="primary-action">Salva</button>
                </div>
            </div>
            <div class="configuration-block">
                <div class="configuration-block-heading">
                    <h2>Dashboard pubblica — Visualizzazione su schermo</h2>
                    <p>Le pagine si adattano allo spazio disponibile. Disattiva la rotazione per tornare alla tabella completa con scorrimento.</p>
                </div>
                <div class="menu-form configuration-form">
                    <label class="check-field">
                        <input type="hidden" name="public_pagination_enabled" value="0">
                        <input id="public-pagination-enabled" type="checkbox" name="public_pagination_enabled" value="1" @checked(old("public_pagination_enabled", $publicDashboard["enabled"]))>
                        <span>Rotazione automatica delle pagine</span>
                    </label>
                    <div id="public-pagination-options">
                        <label for="public-pagination-seconds">Tempo per pagina (secondi)</label>
                        <input id="public-pagination-seconds" type="number" name="public_pagination_seconds" min="5" max="300" required value="{{ old('public_pagination_seconds', $publicDashboard['seconds']) }}">
                        <label class="check-field">
                            <input type="hidden" name="public_pagination_indicator" value="0">
                            <input type="checkbox" name="public_pagination_indicator" value="1" @checked(old("public_pagination_indicator", $publicDashboard["indicator"]))>
                            <span>Mostra indicatore di pagina e conto alla rovescia</span>
                        </label>
                    </div>
                    <p>Valori applicati alla prossima apertura o ricarica della dashboard pubblica.</p>
                </div>
                <div class="configuration-block-actions"><button type="submit" class="primary-action">Salva</button></div>
            </div>
            <script>
                (() => {
                    const enabled = document.getElementById('public-pagination-enabled');
                    const options = document.getElementById('public-pagination-options');
                    const update = () => { options.hidden = !enabled.checked; };
                    enabled.addEventListener('change', update);
                    update();
                })();
            </script>
            <div class="configuration-block">
                <div class="configuration-block-heading">
                    <h2>Widget Panoramica</h2>
                    <p>Controlla quali riquadri mostrare nella pagina Dashboard / Panoramica.</p>
                </div>

                <div class="menu-form configuration-form">
                    <label class="check-field">
                        <input type="hidden" name="dashboard_widget_date" value="0">
                        <input type="checkbox" name="dashboard_widget_date" value="1" @checked(old("dashboard_widget_date", $dashboardWidgets["date"] ?? true))>
                        <span>Mostra giorno e data</span>
                    </label>

                    <label class="check-field">
                        <input type="hidden" name="dashboard_widget_weather" value="0">
                        <input type="checkbox" name="dashboard_widget_weather" value="1" @checked(old("dashboard_widget_weather", $dashboardWidgets["weather"] ?? true))>
                        <span>Mostra meteo locale</span>
                    </label>

                    <label class="check-field">
                        <input type="hidden" name="dashboard_widget_summary" value="0">
                        <input type="checkbox" name="dashboard_widget_summary" value="1" @checked(old("dashboard_widget_summary", $dashboardWidgets["summary"] ?? true))>
                        <span>Mostra riepilogo profilo, accesso e gruppi</span>
                    </label>

                    <label class="check-field">
                        <input type="hidden" name="dashboard_widget_quick_actions" value="0">
                        <input type="checkbox" name="dashboard_widget_quick_actions" value="1" @checked(old("dashboard_widget_quick_actions", $dashboardWidgets["quick_actions"] ?? true))>
                        <span>Mostra azioni rapide</span>
                    </label>

                    <label class="check-field">
                        <input type="hidden" name="dashboard_widget_profile" value="0">
                        <input type="checkbox" name="dashboard_widget_profile" value="1" @checked(old("dashboard_widget_profile", $dashboardWidgets["profile"] ?? true))>
                        <span>Mostra dettagli accesso utente</span>
                    </label>
                </div>
                <div class="configuration-block-actions">
                    <button type="submit" class="primary-action">Salva</button>
                </div>
            </div>

            <div class="configuration-block">
                <div class="configuration-block-heading">
                    <h2>Stampe</h2>
                    <p>Abilita o nasconde l'area Stampe per gli utenti autenticati.</p>
                </div>

                <div class="menu-form configuration-form">
                    <label class="check-field">
                        <input type="hidden" name="prints_enabled" value="0">
                        <input
                            type="checkbox"
                            name="prints_enabled"
                            value="1"
                            @checked(old("prints_enabled", $printsEnabled))
                        >
                        <span>Gestisci e mostra la voce Stampe nella Dashboard</span>
                    </label>
                </div>
                <div class="configuration-block-actions">
                    <button type="submit" class="primary-action">Salva</button>
                </div>
            </div>
        </form>

        @if (auth()->user()?->isSupervisor())
            <div class="configuration-block configuration-reset-block">
                <div class="configuration-block-heading">
                    <h2>Cancellazione/ripristino dati default</h2>
                    <p>Elimina gli utenti diversi dal supervisor, le sessioni, i log applicativi nel database, le code, le stampe e il logo. Ripristina organizzazione, autenticazione locale, SMTP, database di scambio, widget e layout. La password del supervisor e la versione installata restano invariate.</p>
                </div>

                <p>Stabilimenti, associazione del supervisor alla sede, configurazioni e certificati OPC UA, stato delle macchine, intervallo di scansione e file .env sono conservati. Aree, menu, gruppi e relative abilitazioni restano invariati salvo selezione dell’opzione aggiuntiva.</p>

                {{-- Invia i dati dell’operazione; il token CSRF protegge le richieste di modifica. --}}
                <form
                    method="POST"
                    action="{{ route("configurazione.reset-defaults") }}"
                    class="configuration-reset-form"
                    data-default-reset-form
                >
                    @csrf

                    <div class="menu-form configuration-form">
                    <label>
                        Password supervisor
                        <input
                            type="password"
                            name="supervisor_password"
                            autocomplete="current-password"
                            required
                            data-default-reset-password
                        >
                        @error("reset")
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                        @error("supervisor_password")
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                    </label>

                    <label class="check-field">
                        <input type="checkbox" name="purge_custom_structure" value="1" @checked(old("purge_custom_structure")) data-default-reset-custom-structure>
                        <span>Ripristina anche aree, menu, gruppi e abilitazioni predefiniti, eliminando tutte le personalizzazioni, incluse le voci aggiunte nelle aree di sistema</span>
                    </label>

                    <label class="check-field">
                        <input type="checkbox" name="reset_confirmation" value="1" @checked(old("reset_confirmation")) required data-default-reset-confirmation>
                        <span>Confermo la cancellazione definitiva dei dati e il ripristino dei valori predefiniti</span>
                    </label>
                    </div>

                    <div class="configuration-block-actions">
                        <button type="submit" class="danger-action" disabled data-default-reset-submit>
                            Cancella e ripristina dati default
                        </button>
                    </div>
                </form>
            </div>
        @endif
    </section>
    {{-- Abilita il ripristino dopo le conferme e chiede conferma prima dell’invio. --}}
    <script>
        (() => {
            const form = document.querySelector("[data-default-reset-form]");

            if (! form) {
                return;
            }

            const password = form.querySelector("[data-default-reset-password]");
            const confirmation = form.querySelector("[data-default-reset-confirmation]");
            const customStructure = form.querySelector("[data-default-reset-custom-structure]");
            const submit = form.querySelector("[data-default-reset-submit]");

            const updateSubmit = () => {
                submit.disabled = password.value.trim() === "" || ! confirmation.checked;
            };

            password.addEventListener("input", updateSubmit);
            confirmation.addEventListener("change", updateSubmit);
            form.addEventListener("submit", (event) => {
                const message = customStructure.checked
                    ? "Confermi la cancellazione definitiva, comprese tutte le aree e i menu personalizzati, e il ripristino dei dati predefiniti?"
                    : "Confermi la cancellazione definitiva e il ripristino dei dati predefiniti?";
                if (! window.confirm(message)) {
                    event.preventDefault();
                }
            });
            updateSubmit();
        })();
    </script>
    {{-- Adatta campi e porta al motore scelto per il database di scambio. --}}
    <script>
        (() => {
            const driverSelect = document.querySelector('[data-exchange-driver]');
            const portInput = document.querySelector('[data-exchange-port]');
            const fieldGroups = document.querySelectorAll('[data-exchange-field]');
            const defaultPorts = @json($exchangeDatabaseDefaultPorts);
            const enabledByDriver = {
                pgsql: ['host', 'port', 'database', 'username', 'password'],
                mysql: ['host', 'port', 'database', 'username', 'password'],
                sqlsrv: ['host', 'port', 'database', 'username', 'password', 'sqlsrv'],
                sqlite: ['host'],
            };

            if (! driverSelect || ! portInput) {
                return;
            }

            let lastDefault = defaultPorts[driverSelect.value] || '';

            function applyDriverFields() {
                const driver = driverSelect.value;
                const enabledFields = enabledByDriver[driver] || [];
                const nextDefault = defaultPorts[driver] || '';

                if (portInput.value === '' || portInput.value === lastDefault) {
                    portInput.value = nextDefault;
                }

                portInput.placeholder = nextDefault;
                lastDefault = nextDefault;

                fieldGroups.forEach((group) => {
                    const enabled = enabledFields.includes(group.dataset.exchangeField);
                    group.classList.toggle('field-disabled', ! enabled);
                    group.querySelectorAll('input:not([type="hidden"]), select, textarea').forEach((input) => {
                        input.disabled = ! enabled;
                    });
                });
            }

            driverSelect.addEventListener('change', applyDriverFields);
            applyDriverFields();
        })();
    </script>
@endsection
