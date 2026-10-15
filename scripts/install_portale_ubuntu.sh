#!/usr/bin/env bash
# Installa CMS_WebPortal su Ubuntu Server 24.04 LTS pulito.
# Non eseguire sul server di produzione esistente. Usare --help per le opzioni.
set -Eeuo pipefail
set +x
umask 027

REPOSITORY=git@github.com:masdel1964/CMS_WebPortal.git
RELEASE=v1.0.0
INSTALL_DIR=/var/www/portale
SERVER_NAME=
APP_NAME='Portale Aziendale'
DEPLOY_USER=${SUDO_USER:-portale}
[[ $DEPLOY_USER != root ]] || DEPLOY_USER=portale
DB_NAME=portale
DB_USER=portale
ADMIN_PASSWORD_FILE=
SSH_KEY=
TLS_EMAIL=
PUBLIC_KEY_FILE=
WITH_SQLSERVER=0
ACCEPT_MS_EULA=0
ASSUME_YES=0
CHECK_ONLY=0
WORK=

log() { printf '\n[Portale] %s\n' "$*"; }
die() { printf 'Errore: %s\n' "$*" >&2; exit 1; }
usage() {
    cat <<'HELP'
Uso: sudo bash install_portale_ubuntu.sh --server-name portale.example.it [opzioni]

  --server-name NOME          Nome DNS o IPv4 del nuovo server (obbligatorio).
  --release TAG              Release Git da installare (predefinita: v1.0.0).
  --repository URL           Repository GitHub SSH oppure HTTPS pubblico.
  --install-dir PERCORSO     Directory nuova sotto /var/www (default: /var/www/portale).
  --deploy-user UTENTE       Proprietario del codice e della chiave GitHub.
  --ssh-key FILE             Chiave privata del deploy user; altrimenti usa/genera ~/.ssh/CMS_WebPortal.
  --app-name NOME            Nome visualizzato dell'organizzazione.
  --db-name NOME             Nome del nuovo database PostgreSQL.
  --db-user NOME             Nome del nuovo utente PostgreSQL.
  --admin-password-file FILE Password supervisor da file privato; altrimenti richiesta a video.
  --juaristi-public-key FILE  Importa la chiave pubblica reale del server Juaristi.
  --tls-email EMAIL          Abilita HTTPS Let's Encrypt e accetta i relativi termini.
  --with-sqlserver           Installa anche ODBC e driver PHP SQL Server.
  --accept-ms-eula           Accetta la licenza Microsoft richiesta dai driver opzionali.
  --yes                     Nessuna attesa interattiva; richiede password da file e accesso Git già autorizzato.
  --check                   Solo controlli preliminari; nessuna installazione o modifica.
  --help                    Mostra questa guida.

La password PostgreSQL è generata automaticamente e salvata soltanto nella configurazione privata.
La password supervisor deve avere almeno 12 caratteri e sostituisce quella iniziale delle migrazioni.
La chiave GitHub pubblica eventualmente generata va autorizzata nelle Deploy keys del repository.
LDAP/SMTP restano da configurare; l'elenco macchine iniziale è vuoto.
HELP
}

# Legge soltanto opzioni note; le password non sono accettate sulla riga di comando.
parse_args() {
    while (($#)); do
        case $1 in
            --help|-h) usage; exit 0 ;;
            --yes) ASSUME_YES=1; shift ;;
            --check) CHECK_ONLY=1; shift ;;
            --with-sqlserver) WITH_SQLSERVER=1; shift ;;
            --accept-ms-eula) ACCEPT_MS_EULA=1; shift ;;
            --server-name|--release|--repository|--install-dir|--deploy-user|--ssh-key|--app-name|--db-name|--db-user|--admin-password-file|--tls-email|--juaristi-public-key)
                (($# >= 2)) && [[ -n $2 && $2 != --* ]] || die "Valore mancante per $1"
                case $1 in
                    --server-name) SERVER_NAME=$2;; --release) RELEASE=$2;; --repository) REPOSITORY=$2;;
                    --install-dir) INSTALL_DIR=$2;; --deploy-user) DEPLOY_USER=$2;; --ssh-key) SSH_KEY=$2;;
                    --app-name) APP_NAME=$2;; --db-name) DB_NAME=$2;; --db-user) DB_USER=$2;;
                    --admin-password-file) ADMIN_PASSWORD_FILE=$2;; --juaristi-public-key) PUBLIC_KEY_FILE=$2;; --tls-email) TLS_EMAIL=$2;;
                esac
                shift 2 ;;
            *) die "Opzione sconosciuta: $1" ;;
        esac
    done
}

# Interrompe l'installazione se il server o la destinazione non rispettano i requisiti.
preflight() {
    [[ -r /etc/os-release ]] || die 'Sistema operativo non riconosciuto.'
    # shellcheck source=/dev/null
    . /etc/os-release
    [[ ${ID:-} == ubuntu && ${VERSION_ID:-} == 24.04 ]] || die 'Supportato Ubuntu Server 24.04 LTS.'
    [[ $(uname -m) == x86_64 || $(uname -m) == aarch64 ]] || die 'Richiesta architettura amd64 o arm64.'
    [[ -d /run/systemd/system ]] || die 'È richiesto systemd.'
    [[ $SERVER_NAME =~ ^[A-Za-z0-9]([A-Za-z0-9.-]*[A-Za-z0-9])?$ ]] || die 'Specificare --server-name con un nome DNS o IPv4 valido.'
    [[ $INSTALL_DIR =~ ^/var/www/[A-Za-z0-9_-]+$ && $INSTALL_DIR != /var/www/html ]] || die 'Directory non valida.'
    [[ ! -e $INSTALL_DIR && ! -L $INSTALL_DIR ]] || die "La destinazione $INSTALL_DIR esiste già: nessun dato viene sovrascritto."
    [[ $DEPLOY_USER =~ ^[a-z_][a-z0-9_-]{0,31}$ && $DEPLOY_USER != root && $DEPLOY_USER != www-data && $DEPLOY_USER != postgres ]] || die 'Deploy user non valido.'
    [[ $DB_NAME =~ ^[a-z_][a-z0-9_]{0,62}$ && $DB_USER =~ ^[a-z_][a-z0-9_]{0,62}$ ]] || die 'Nomi PostgreSQL non validi.'
    [[ $RELEASE =~ ^[A-Za-z0-9][A-Za-z0-9._/-]*$ && $RELEASE != *..* ]] || die 'Branch o tag non valido.'
    [[ $REPOSITORY =~ ^git@github\.com:[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+(\.git)?$ || $REPOSITORY =~ ^https://github\.com/[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+(\.git)?$ ]] || die 'Usare un URL GitHub senza credenziali incorporate.'
    [[ $APP_NAME != *$'\n'* && $APP_NAME != *$'\r'* ]] || die 'Nome applicazione non valido.'
    if [[ -n $SSH_KEY ]]; then [[ $SSH_KEY =~ ^/[A-Za-z0-9_./-]+$ ]] || die 'Percorso chiave SSH non valido.'; fi
    if [[ -n $ADMIN_PASSWORD_FILE ]]; then
        [[ -f $ADMIN_PASSWORD_FILE && -r $ADMIN_PASSWORD_FILE ]] || die 'File password non leggibile.'
        [[ $(stat -c %a "$ADMIN_PASSWORD_FILE") =~ ^[46]00$ ]] || die 'Impostare 600 sul file password.'
    fi
    if [[ -n $PUBLIC_KEY_FILE ]]; then [[ -f $PUBLIC_KEY_FILE && -r $PUBLIC_KEY_FILE ]] || die "Chiave pubblica Juaristi non leggibile."; fi
    (( ASSUME_YES == 0 )) || [[ -n $ADMIN_PASSWORD_FILE ]] || die '--yes richiede --admin-password-file.'
    (( WITH_SQLSERVER == 0 || ACCEPT_MS_EULA == 1 )) || die 'I driver SQL Server richiedono --accept-ms-eula.'
    if [[ -n $TLS_EMAIL ]]; then
        [[ $TLS_EMAIL =~ ^[^[:space:]@]+@[^[:space:]@]+\.[^[:space:]@]+$ ]] || die 'Email TLS non valida.'
        [[ ! $SERVER_NAME =~ ^[0-9.]+$ && $SERVER_NAME == *.* ]] || die 'HTTPS automatico richiede un dominio pubblico.'
    fi
    for p in /etc/apache2/sites-available/portale.conf /etc/cron.d/portale-scheduler /etc/systemd/system/portale-queue.service; do
        [[ ! -e $p && ! -L $p ]] || die "Configurazione già presente: $p"
    done
    log 'Controlli preliminari superati.'
}

cleanup() {
    local status=$?
    trap - EXIT
    [[ -z $WORK ]] || rm -rf -- "$WORK"
    if (( status != 0 )); then
        printf '\nInstallazione non completata. Controllare l’ultimo errore; file e database eventualmente creati sono conservati.\n' >&2
    fi
    exit "$status"
}

# Usa i pacchetti ufficiali Ubuntu; il frontend attuale non richiede Node.js.
install_packages() {
    log 'Installazione Apache, PHP 8.3, PostgreSQL, Composer e Python.'
    export DEBIAN_FRONTEND=noninteractive
    apt-get update
    apt-get install -y apache2 libapache2-mod-php8.3 php8.3-cli php8.3-common php8.3-pgsql \
        php8.3-mysql php8.3-sqlite3 php8.3-ldap php8.3-mbstring php8.3-xml php8.3-curl \
        php8.3-zip php8.3-bcmath php8.3-intl php8.3-gd postgresql postgresql-client \
        composer git openssh-client curl ca-certificates openssl unzip cron python3 python3-venv python3-dev build-essential libffi-dev libssl-dev
    if [[ -n $TLS_EMAIL ]]; then apt-get install -y certbot python3-certbot-apache; fi
    if (( WITH_SQLSERVER )); then
        curl --fail --silent --show-error --location --proto '=https' \
            https://packages.microsoft.com/config/ubuntu/24.04/packages-microsoft-prod.deb -o "$WORK/microsoft.deb"
        dpkg -i "$WORK/microsoft.deb"
        apt-get update
        ACCEPT_EULA=Y apt-get install -y msodbcsql18 unixodbc-dev php8.3-dev php-pear
        pecl install sqlsrv </dev/null
        pecl install pdo_sqlsrv </dev/null
        printf '; priority=20\nextension=sqlsrv.so\n' > /etc/php/8.3/mods-available/sqlsrv.ini
        printf '; priority=30\nextension=pdo_sqlsrv.so\n' > /etc/php/8.3/mods-available/pdo_sqlsrv.ini
        phpenmod -v 8.3 sqlsrv pdo_sqlsrv
    fi
    systemctl enable --now postgresql@16-main.service cron
    pg_isready -h 127.0.0.1 -p 5432 -q || die 'PostgreSQL non è disponibile sulla porta 5432.'
}

as_deploy() { runuser -u "$DEPLOY_USER" -- env HOME="$DEPLOY_HOME" "$@"; }
artisan() { (cd "$INSTALL_DIR" && as_deploy php artisan "$@"); }

# Prepara l'utente proprietario e l'accesso al repository privato senza modificare altre chiavi.
prepare_git_access() {
    if ! id "$DEPLOY_USER" >/dev/null 2>&1; then
        useradd --create-home --shell /bin/bash "$DEPLOY_USER"
    fi
    DEPLOY_HOME=$(getent passwd "$DEPLOY_USER" | cut -d: -f6)
    [[ -d $DEPLOY_HOME && $DEPLOY_HOME =~ ^/[A-Za-z0-9_./-]+$ ]] || die 'Home del deploy user non valida.'
    usermod -a -G www-data "$DEPLOY_USER"
    chown "$DEPLOY_USER":www-data "$WORK"
    if [[ $REPOSITORY == git@* ]]; then
        SSH_KEY=${SSH_KEY:-$DEPLOY_HOME/.ssh/CMS_WebPortal}
        install -d -m 700 -o "$DEPLOY_USER" -g "$(id -gn "$DEPLOY_USER")" "$DEPLOY_HOME/.ssh"
        if [[ ! -e $SSH_KEY ]]; then
            as_deploy ssh-keygen -q -t ed25519 -N '' -f "$SSH_KEY" -C "CMS_WebPortal-$SERVER_NAME"
            printf '\nAutorizzare questa chiave pubblica nelle Deploy keys di masdel1964/CMS_WebPortal:\n'
            cat "$SSH_KEY.pub"
            if (( ASSUME_YES )); then die 'Autorizzare la chiave e ripetere l’installazione.'; fi
            read -r -p 'Premere Invio dopo aver autorizzato la chiave su GitHub. ' _ </dev/tty
        fi
        as_deploy test -r "$SSH_KEY" || die "La chiave privata non è leggibile dal deploy user."
        # Chiave host Ed25519 pubblicata nella documentazione ufficiale GitHub.
        printf '%s\n' 'github.com ssh-ed25519 AAAAC3NzaC1lZDI1NTE5AAAAIOMqqnkVzrm0SdG6UOoqKLsabgH5C9okWi0dh2l9GKJl' > "$DEPLOY_HOME/.ssh/CMS_WebPortal_known_hosts"
        chown "$DEPLOY_USER":"$(id -gn "$DEPLOY_USER")" "$DEPLOY_HOME/.ssh/CMS_WebPortal_known_hosts"
        chmod 600 "$DEPLOY_HOME/.ssh/CMS_WebPortal_known_hosts"
        GIT_SSH_COMMAND="ssh -i $SSH_KEY -o IdentitiesOnly=yes -o BatchMode=yes -o StrictHostKeyChecking=yes -o HostKeyAlgorithms=ssh-ed25519 -o UserKnownHostsFile=$DEPLOY_HOME/.ssh/CMS_WebPortal_known_hosts -o GlobalKnownHostsFile=/dev/null"
    else
        GIT_SSH_COMMAND=ssh
    fi
    as_deploy env GIT_TERMINAL_PROMPT=0 GIT_SSH_COMMAND="$GIT_SSH_COMMAND" git ls-remote --exit-code \
        "$REPOSITORY" "refs/tags/$RELEASE" "refs/heads/$RELEASE" >/dev/null \
        || die 'Repository o release non accessibili: verificare URL, tag e autorizzazione della chiave SSH.'
}

# Raccoglie la password supervisor e genera credenziali database senza stamparle.
prepare_secrets() {
    local password confirmation
    if [[ -n $ADMIN_PASSWORD_FILE ]]; then
        password=$(cat "$ADMIN_PASSWORD_FILE")
    else
        read -r -s -p 'Nuova password supervisor (minimo 12 caratteri): ' password </dev/tty; printf '\n'
        read -r -s -p 'Ripetere la password: ' confirmation </dev/tty; printf '\n'
        [[ $password == "$confirmation" ]] || die 'Le password non coincidono.'
    fi
    [[ ${#password} -ge 12 && $password != *$'\n'* && $password != *$'\r'* ]] || die 'La password deve avere almeno 12 caratteri ed essere su una sola riga.'
    printf %s "$password" > "$WORK/admin-password"
    chmod 600 "$WORK/admin-password"
    unset password confirmation
    python3 - "$WORK" "$DB_NAME" "$DB_USER" "$APP_NAME" "$SERVER_NAME" "$INSTALL_DIR" "$TLS_EMAIL" <<'PYSECRETS'
import json,secrets,sys
from pathlib import Path
work,db,user,name,host,target,email=sys.argv[1:]
p=Path(work)/'secrets.json'
p.write_text(json.dumps({'db_name':db,'db_user':user,'db_password':secrets.token_hex(32),'admin_password':(Path(work)/'admin-password').read_text(),'app_name':name,'host':host,'target':target,'tls':bool(email)}))
p.chmod(0o600)
PYSECRETS
    chown "$DEPLOY_USER":www-data "$WORK/secrets.json"
}

# Crea esclusivamente database e ruolo nuovi; non altera installazioni PostgreSQL preesistenti.
create_database() {
    [[ $(runuser -u postgres -- psql -X -Atqc "SELECT count(*) FROM pg_roles WHERE rolname='$DB_USER'") == 0 ]] || die 'Il ruolo PostgreSQL richiesto esiste già.'
    [[ $(runuser -u postgres -- psql -X -Atqc "SELECT count(*) FROM pg_database WHERE datname='$DB_NAME'") == 0 ]] || die 'Il database richiesto esiste già.'
    python3 - "$WORK/secrets.json" <<'PYSQL' | runuser -u postgres -- psql -X --quiet --set=ON_ERROR_STOP=1
import json,sys
s=json.load(open(sys.argv[1]))
identifier=lambda v:'"'+v.replace('"','""')+'"'
literal=lambda v:"'"+v.replace("'","''")+"'"
print('CREATE ROLE '+identifier(s['db_user'])+' LOGIN PASSWORD '+literal(s['db_password'])+';')
print('CREATE DATABASE '+identifier(s['db_name'])+' OWNER '+identifier(s['db_user'])+' ENCODING '+literal('UTF8')+';')
PYSQL
}

# Scarica il codice e prepara file di ambiente e cartelle locali, senza copiare dati di produzione.
install_application() {
    install -d -m 2755 -o "$DEPLOY_USER" -g www-data "$INSTALL_DIR"
    as_deploy env GIT_TERMINAL_PROMPT=0 GIT_SSH_COMMAND="$GIT_SSH_COMMAND" \
        git clone --depth 1 --branch "$RELEASE" --single-branch "$REPOSITORY" "$INSTALL_DIR"
    as_deploy git -C "$INSTALL_DIR" config core.sshCommand "$GIT_SSH_COMMAND"
    [[ -f $INSTALL_DIR/artisan && -f $INSTALL_DIR/composer.lock && -f $INSTALL_DIR/scripts/opcua-requirements.txt ]] || die 'Release del portale incompleta.'
    install -d -m 2770 -o "$DEPLOY_USER" -g www-data "$INSTALL_DIR/runtime" "$INSTALL_DIR/runtime/opcua" \
        "$INSTALL_DIR/runtime/opcua/certs" "$INSTALL_DIR/runtime/opcua-python" \
        "$INSTALL_DIR/storage/app/private/prints" "$INSTALL_DIR/storage/app/public" \
        "$INSTALL_DIR/storage/framework/cache/data" "$INSTALL_DIR/storage/framework/sessions" \
        "$INSTALL_DIR/storage/framework/views" "$INSTALL_DIR/storage/logs" "$INSTALL_DIR/bootstrap/cache"
    python3 - "$WORK/secrets.json" <<'PYENV'
import json,sys
from pathlib import Path
s=json.load(open(sys.argv[1]));root=Path(s['target'])
values={'APP_NAME':s['app_name'],'APP_ENV':'production','APP_KEY':'','APP_DEBUG':'false','APP_URL':('https' if s['tls'] else 'http')+'://'+s['host'],'APP_TIMEZONE':'Europe/Rome','APP_LOCALE':'it','APP_FALLBACK_LOCALE':'en','APP_MAINTENANCE_DRIVER':'file','DB_CONNECTION':'pgsql','DB_HOST':'127.0.0.1','DB_PORT':'5432','DB_DATABASE':s['db_name'],'DB_USERNAME':s['db_user'],'DB_PASSWORD':s['db_password'],'SESSION_DRIVER':'database','SESSION_LIFETIME':'120','SESSION_ENCRYPT':'false','SESSION_SECURE_COOKIE':'true' if s['tls'] else 'false','QUEUE_CONNECTION':'database','DB_QUEUE_RETRY_AFTER':'180','CACHE_STORE':'database','FILESYSTEM_DISK':'local','LOG_CHANNEL':'daily','LOG_LEVEL':'warning','MAIL_MAILER':'log','MAIL_HOST':'127.0.0.1','MAIL_PORT':'2525','MAIL_FROM_ADDRESS':'noreply@'+s['host'],'AD_HOST':'ldap.example.local','AD_PORT':'389','AD_SSL':'false','AD_DOMAIN':'example.local','AD_BASE_DN':'DC=example,DC=local','AD_TIMEOUT':'5','MACHINES_PYTHON_BINARY':'/usr/bin/python3','MACHINES_PYTHON_PATH':str(root/'runtime/opcua-python')}
def quote(v):return '"'+v.replace('\\','\\\\').replace('"','\\"').replace('$','\\$')+'"'
(root/'.env').write_text(''.join(k+'='+quote(v)+'\n' for k,v in values.items()))
(root/'.env').chmod(0o640)
(root/'runtime/opcua/machines_config.json').write_text('{"machines": []}\n')
(root/'runtime/opcua/machine_status_normalized.json').write_text('{"machines": [], "generated_at": null}\n')
PYENV
    if [[ -n $PUBLIC_KEY_FILE ]]; then
        openssl pkey -pubin -in "$PUBLIC_KEY_FILE" -noout >/dev/null
        install -m 0640 -o "$DEPLOY_USER" -g www-data "$PUBLIC_KEY_FILE" "$INSTALL_DIR/runtime/opcua/certs/juaristi_server_pubkey.pem"
    fi
    chown "$DEPLOY_USER":www-data "$INSTALL_DIR/.env" "$INSTALL_DIR/runtime/opcua/"*.json
    (cd "$INSTALL_DIR" && as_deploy composer install --no-dev --no-scripts --prefer-dist --optimize-autoloader --no-interaction)
    (cd "$INSTALL_DIR" && as_deploy composer check-platform-reqs --no-dev)
    # Il venv serve soltanto per installare dipendenze locali senza alterare Python di sistema.
    as_deploy python3 -m venv "$WORK/pip-venv"
    as_deploy "$WORK/pip-venv/bin/python" -m pip install --disable-pip-version-check \
        --target "$INSTALL_DIR/runtime/opcua-python" -r "$INSTALL_DIR/scripts/opcua-requirements.txt"
    artisan key:generate --force
    artisan migrate --force
    artisan package:discover
    cat > "$WORK/initialize.php" <<'PHPINIT'
<?php
$root=$argv[1];$secrets=json_decode(file_get_contents($argv[2]),true,512,JSON_THROW_ON_ERROR);
require $root.'/vendor/autoload.php';
$app=require $root.'/bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$updated=Illuminate\Support\Facades\DB::table('users')->where('name',App\Models\User::SUPERVISOR_NAME)->update(['password'=>Illuminate\Support\Facades\Hash::make($secrets['admin_password']),'is_active'=>true,'updated_at'=>now()]);
if($updated!==1)throw new RuntimeException('Account supervisor iniziale non trovato');
App\Models\AppSetting::setValue(App\Models\AppSetting::ORGANIZATION_NAME_KEY,$secrets['app_name']);
$id=Illuminate\Support\Facades\DB::table('menu_sections')->where('key','dashboard')->value('id');
if(!$id)throw new RuntimeException('Area dashboard iniziale non trovata');
foreach(['dashboard-machines.index'=>['Dashboard macchine',30],'machine-configuration.index'=>['Configurazione macchine',40]] as $route=>[$label,$order]){
 Illuminate\Support\Facades\DB::table('menu_items')->updateOrInsert(['menu_section_id'=>$id,'route_name'=>$route],['label'=>$label,'url'=>'#','sort_order'=>$order,'is_active'=>true,'created_at'=>now(),'updated_at'=>now()]);
}
App\Models\UserGroup::syncSystemGroups();
echo "Account supervisor e menu macchine inizializzati.\n";
PHPINIT
    chmod 644 "$WORK/initialize.php"
    as_deploy php "$WORK/initialize.php" "$INSTALL_DIR" "$WORK/secrets.json"
    artisan storage:link
    artisan config:cache
    artisan route:cache
    artisan view:cache
}

# Il web server può scrivere soltanto in storage, cache e configurazione runtime necessaria.
set_permissions() {
    chown -R "$DEPLOY_USER":www-data "$INSTALL_DIR"
    find "$INSTALL_DIR" -type d -exec chmod 2755 {} +
    find "$INSTALL_DIR" -type f -exec chmod u+rw,go+r {} +
    chmod 0755 "$INSTALL_DIR/artisan"
    chmod 0640 "$INSTALL_DIR/.env"
    chmod 0700 "$INSTALL_DIR/.git"
    chown -R www-data:www-data "$INSTALL_DIR/storage" "$INSTALL_DIR/bootstrap/cache"
    find "$INSTALL_DIR/storage" "$INSTALL_DIR/bootstrap/cache" -type d -exec chmod 2770 {} +
    find "$INSTALL_DIR/storage" "$INSTALL_DIR/bootstrap/cache" -type f -exec chmod 0660 {} +
    chmod 2750 "$INSTALL_DIR/runtime"
    chmod 2770 "$INSTALL_DIR/runtime/opcua"
    chmod 2750 "$INSTALL_DIR/runtime/opcua/certs"
    chmod 0660 "$INSTALL_DIR/runtime/opcua/"*.json
}

# Pubblica esclusivamente public; scheduler e worker attendono il cluster PostgreSQL reale.
configure_services() {
    cat > /etc/apache2/sites-available/portale.conf <<APACHE
<VirtualHost *:80>
    ServerName $SERVER_NAME
    DocumentRoot $INSTALL_DIR/public
    <Directory $INSTALL_DIR/public>
        Options +FollowSymLinks -Indexes
        AllowOverride All
        Require all granted
    </Directory>
    ErrorLog \${APACHE_LOG_DIR}/portale-error.log
    CustomLog \${APACHE_LOG_DIR}/portale-access.log combined
</VirtualHost>
APACHE
    # Impostazioni condivise da PHP CLI e Apache, senza modificare i rispettivi php.ini.
    cat > /etc/php/8.3/mods-available/portale.ini <<'PHPINI'
expose_php=Off
upload_max_filesize=8M
post_max_size=10M
memory_limit=256M
PHPINI
    phpenmod -v 8.3 portale
    a2enmod rewrite headers expires
    a2ensite portale.conf
    a2dissite 000-default.conf
    apache2ctl configtest
    cat > /etc/systemd/system/portale-queue.service <<SERVICE
[Unit]
Description=Worker code CMS WebPortal
After=network.target postgresql@16-main.service
Requires=postgresql@16-main.service
PartOf=postgresql@16-main.service
[Service]
Type=simple
User=www-data
Group=www-data
WorkingDirectory=$INSTALL_DIR
ExecStartPre=/usr/bin/pg_isready -h 127.0.0.1 -p 5432 -q
ExecStart=/usr/bin/php artisan queue:work database --queue=prints,default --sleep=3 --tries=3 --timeout=120
ExecReload=/usr/bin/php artisan queue:restart
Restart=always
RestartSec=5
TimeoutStopSec=130
UMask=0007
[Install]
WantedBy=multi-user.target
SERVICE
    printf '* * * * * www-data cd %s && /usr/bin/pg_isready -h 127.0.0.1 -p 5432 -q && /usr/bin/php artisan schedule:run >> /dev/null 2>&1\n' "$INSTALL_DIR" > /etc/cron.d/portale-scheduler
    chmod 0644 /etc/cron.d/portale-scheduler /etc/systemd/system/portale-queue.service
    systemctl daemon-reload
    systemctl enable --now apache2 portale-queue.service cron
    systemctl restart apache2
    if [[ -n $TLS_EMAIL ]]; then
        certbot --apache --non-interactive --agree-tos --redirect --email "$TLS_EMAIL" --domains "$SERVER_NAME"
    fi
}

verify_installation() {
    log 'Verifica finale dell’installazione.'
    as_deploy env PYTHONPATH="$INSTALL_DIR/runtime/opcua-python" python3 -B "$INSTALL_DIR/scripts/opcua_scanner_service.py" --help >/dev/null
    for extension in pdo_pgsql pdo_mysql pdo_sqlite ldap mbstring curl dom fileinfo; do
        php -r 'exit(extension_loaded($argv[1]) ? 0 : 1);' "$extension" || die "Estensione PHP assente: $extension"
    done
    if (( WITH_SQLSERVER )); then php -r 'exit(extension_loaded("sqlsrv") && extension_loaded("pdo_sqlsrv") ? 0 : 1);'; fi
    artisan migrate:status
    artisan schedule:list
    for service in apache2 postgresql@16-main.service portale-queue.service cron; do systemctl is-active --quiet "$service"; done
    local code
    code=$(curl --silent --show-error -o /dev/null -w '%{http_code}' --max-time 15 -H "Host: $SERVER_NAME" http://127.0.0.1/up)
    if [[ -n $TLS_EMAIL ]]; then
        [[ $code == 301 || $code == 302 || $code == 200 ]] || die "Controllo HTTP fallito: $code"
        code=$(curl --silent --show-error --resolve "$SERVER_NAME:443:127.0.0.1" -o /dev/null -w '%{http_code}' --max-time 15 "https://$SERVER_NAME/up")
    fi
    [[ $code == 200 ]] || die "Controllo /up fallito: HTTP $code"
    printf '\nInstallazione completata: %s://%s\n' "$( [[ -n $TLS_EMAIL ]] && printf https || printf http )" "$SERVER_NAME"
    printf 'Directory: %s — Release: %s\n' "$INSTALL_DIR" "$RELEASE"
    printf 'Accesso: supervisor, con la password scelta durante l’installazione.\n'
    printf 'Configurare stabilimenti, macchine, LDAP e SMTP secondo necessità.\n'
    printf 'Per Juaristi caricare la chiave pubblica reale in runtime/opcua/certs/juaristi_server_pubkey.pem.\n'
}

main() {
    parse_args "$@"
    preflight
    (( CHECK_ONLY == 0 )) || return 0
    [[ $EUID == 0 ]] || die 'Eseguire lo script con sudo.'
    exec 9>/run/lock/cms-webportal-install.lock
    flock -n 9 || die 'Un’altra installazione è già in corso.'
    WORK=$(mktemp -d /tmp/cms-webportal-install.XXXXXXXX)
    chmod 0700 "$WORK"
    trap cleanup EXIT
    install_packages
    prepare_git_access
    prepare_secrets
    create_database
    install_application
    set_permissions
    configure_services
    verify_installation
}

if [[ ${BASH_SOURCE[0]} == "$0" ]]; then main "$@"; fi
