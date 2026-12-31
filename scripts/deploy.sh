#!/usr/bin/env bash
# Install and manage the Harbour Dental website & lead CRM as a service.
# Commands: install, uninstall, enable, disable, start, stop, restart, status,
#           logs, backup, doctor
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
CONFIG_FILE="$ROOT/data/deploy.conf"
SERVICE="harbour-dental"

# Persisted install settings: CLI flags > environment > deploy.conf > built-in defaults.
CFG_PORT="" CFG_HOST="" CFG_MODE="" CFG_APP_USER="" CFG_DOMAIN="" CFG_WEB_SERVER=""
if [ -f "$CONFIG_FILE" ]; then
  while IFS='=' read -r key val; do
    case "$key" in
      PORT|HOST|MODE|APP_USER|DOMAIN|WEB_SERVER) printf -v "CFG_$key" '%s' "$val" ;;
    esac
  done < "$CONFIG_FILE"
fi

PHP_BIN="${PHP_BIN:-$(command -v php || true)}"
HOST="${HOST:-${CFG_HOST:-0.0.0.0}}"     # listen on all interfaces by default
CHECK_HOST="${CHECK_HOST:-127.0.0.1}"
PROXY_TARGET="${PROXY_TARGET:-127.0.0.1}"
PORT="${PORT:-${CFG_PORT:-8080}}"
MODE="${MODE:-${CFG_MODE:-auto}}"        # auto | system | user | direct
APP_USER="${APP_USER:-${CFG_APP_USER:-www-data}}"
DOMAIN="${DOMAIN:-${CFG_DOMAIN:-}}"      # optional Apache reverse-proxy vhost (system mode)
WEB_SERVER="${WEB_SERVER:-${CFG_WEB_SERVER:-auto}}" # auto | apache2 | none
LOG_DIR="$ROOT/data/logs"
ACCESS_LOG="$LOG_DIR/access.log"
ERROR_LOG="$LOG_DIR/error.log"
BACKUP_LOG="$LOG_DIR/backup.log"
PID_FILE="$ROOT/data/service.pid"
LINES=80
FOLLOW=0
JOURNAL=0
PURGE_DATA=0

die() { echo "ERROR: $*" >&2; exit 1; }
info() { echo "==> $*"; }
ok() { echo "OK: $*"; }

usage() {
  cat <<EOF
Harbour Dental — installation & deployment manager

Usage: $(basename "$0") <command> [options]

Commands:
  install      Check prerequisites, prepare dirs/DB, install service unit, backup cron
               and (optionally) an Apache virtual host
  uninstall    Stop/disable and remove the service unit & cron (keeps data unless --purge-data)
  enable       Start the website automatically at boot/log-in
  disable      Stop automatic startup at boot/log-in
  start        Start the website
  stop         Stop the website
  restart      Restart the website
  status       Show service and HTTP status
  logs         Show access + error logs (-n N, -f/--follow, --journal)
  backup       Run a WAL-safe SQLite backup
  doctor       Verify PHP, extensions, database, permissions and HTTP health
  help         Show this help

Options:
  --port N         Service port (default: ${PORT})
  --host ADDR      Bind address (default: ${HOST}, all interfaces; use 127.0.0.1 for loopback only)
  --mode MODE      auto | system (root/systemd) | user (systemd --user) | direct (no systemd)
  --domain NAME    Install an Apache reverse-proxy vhost for NAME (system mode)
  --web-server S   auto | apache2 | none (system mode vhost selection)
  --app-user NAME  System user for the service (default: ${APP_USER}, system mode)
  -n, --lines N    Number of log lines to show (default: ${LINES})
  -f, --follow     Follow logs live
  --journal        Read systemd journal instead of log files
  --purge-data     With uninstall: also delete data/ (destructive)

Settings are saved to data/deploy.conf on install and reused by later commands.
Precedence: CLI flags > environment > data/deploy.conf > built-in defaults.
Environment overrides: PORT, HOST, MODE, APP_USER, DOMAIN, PHP_BIN

Examples:
  sudo ./scripts/deploy.sh install --domain dental.example.com
  sudo ./scripts/deploy.sh enable && sudo ./scripts/deploy.sh start
  sudo ./scripts/deploy.sh restart
  sudo ./scripts/deploy.sh logs -f

  ./scripts/deploy.sh install --port 8081        # local user service
  ./scripts/deploy.sh restart                    # remembers port 8081
  ./scripts/deploy.sh restart --port 8082        # switches port automatically
  ./scripts/deploy.sh logs -n 200
EOF
}

# ------------------------------------------------------------------ argument parsing
COMMAND="${1:-help}"
if [ $# -gt 0 ]; then shift; fi

while [ $# -gt 0 ]; do
  case "$1" in
    --port)      PORT="${2:?--port needs a value}"; shift 2 ;;
    --host)      HOST="${2:?--host needs a value}"; shift 2 ;;
    --mode)      MODE="${2:?--mode needs a value}"; shift 2 ;;
    --domain)    DOMAIN="${2:?--domain needs a value}"; shift 2 ;;
    --web-server) WEB_SERVER="${2:?--web-server needs a value}"; shift 2 ;;
    --app-user)  APP_USER="${2:?--app-user needs a value}"; shift 2 ;;
    -n|--lines)  LINES="${2:?--lines needs a value}"; shift 2 ;;
    -f|--follow) FOLLOW=1; shift ;;
    --journal)   JOURNAL=1; shift ;;
    --purge-data) PURGE_DATA=1; shift ;;
    *) die "Unknown option: $1 (run '$0 help')" ;;
  esac
done

case "$COMMAND" in
  install|uninstall|enable|disable|start|stop|restart|status|logs|backup|doctor|help) ;;
  *) die "Unknown command: $COMMAND (run '$0 help')" ;;
esac

[[ "$PORT" =~ ^[0-9]+$ ]] && [ "$PORT" -ge 1 ] && [ "$PORT" -le 65535 ] || die "Invalid port: $PORT"
[[ "$LINES" =~ ^[0-9]+$ ]] || die "Invalid line count: $LINES"
APP_HOST="$HOST"
if [ "$APP_HOST" = "0.0.0.0" ] || [ "$APP_HOST" = "::" ]; then APP_HOST="localhost"; fi
DISPLAY_URL="http://$APP_HOST:$PORT/"

# ------------------------------------------------------------------ mode detection
if [ "$MODE" = "auto" ]; then
  if [ "$(id -u)" -eq 0 ]; then MODE="system"
  elif command -v systemctl >/dev/null 2>&1 && [ -n "${XDG_RUNTIME_DIR:-}" ] \
       && systemctl --user is-system-running >/dev/null 2>&1; then MODE="user"
  else MODE="direct"
  fi
fi
case "$MODE" in
  system|user|direct) ;;
  *) die "Invalid mode: $MODE" ;;
esac

SYSTEMD=0
if { [ "$MODE" = "system" ] && [ "$(id -u)" -eq 0 ]; } || [ "$MODE" = "user" ]; then
  if command -v systemctl >/dev/null 2>&1; then SYSTEMD=1; fi
fi
if [ "$MODE" = "system" ] && [ "$(id -u)" -ne 0 ]; then
  die "System mode requires root (use sudo, or --mode user / --mode direct)"
fi

if [ "$SYSTEMD" = 1 ]; then
  CTL=(systemctl)
  [ "$MODE" = "user" ] && CTL+=(--user)
  if [ "$MODE" = "system" ]; then
    UNIT_DIR="/etc/systemd/system"
  else
    UNIT_DIR="${XDG_CONFIG_HOME:-$HOME/.config}/systemd/user"
  fi
  UNIT="$UNIT_DIR/$SERVICE.service"
else
  CTL=()
  UNIT=""
fi

APACHE_VHOST="/etc/apache2/sites-available/$SERVICE.conf"

# ------------------------------------------------------------------ helpers
require_php() {
  [ -n "$PHP_BIN" ] && [ -x "$PHP_BIN" ] || die "PHP CLI not found. Install PHP 8.3+ with pdo_sqlite, mbstring, json, openssl."
  local ver ext
  ver="$("$PHP_BIN" -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')"
  "$PHP_BIN" -r 'exit(PHP_MAJOR_VERSION < 8 || (PHP_MAJOR_VERSION === 8 && PHP_MINOR_VERSION < 3) ? 1 : 0);' \
    || die "PHP 8.3+ required (found $ver)"
  for ext in pdo_sqlite mbstring json openssl; do
    "$PHP_BIN" -m | grep -qi "^$ext$" || die "Missing PHP extension: $ext"
  done
  ok "PHP $ver with required extensions"
}

prepare_dirs() {
  mkdir -p "$ROOT/data/cache" "$ROOT/data/backups" "$LOG_DIR" "$ROOT/public/uploads"
  touch "$ACCESS_LOG" "$ERROR_LOG" "$BACKUP_LOG" "$ROOT/public/uploads/.gitkeep"
  if [ "$MODE" = "system" ]; then
    id "$APP_USER" >/dev/null 2>&1 || die "System user '$APP_USER' does not exist (set --app-user)"
    chown -R "$APP_USER":"$APP_USER" "$ROOT/data" "$ROOT/public/uploads"
    chmod -R u+rwX,go-rwx "$ROOT/data"
  else
    chmod -R u+rwX "$ROOT/data"
  fi
  ok "Directories and permissions ready"
}

init_db() {
  "$PHP_BIN" -r 'require "src/bootstrap.php"; $p = Database::pdo(); if (!$p->query("SELECT 1 FROM users LIMIT 1")->fetchColumn()) { throw new RuntimeException("Seed failed"); }' \
    || die "Database initialisation failed"
  ok "SQLite database ready (${ROOT}/data/clinic.sqlite)"
}

write_unit() {
  mkdir -p "$UNIT_DIR"
  local exec_line="ExecStart=$PHP_BIN -S $HOST:$PORT -t $ROOT/public $ROOT/public/router.php"
  if [ "$MODE" = "system" ]; then
    cat > "$UNIT" <<EOF
[Unit]
Description=Harbour Dental website & lead CRM
After=network.target

[Service]
Type=simple
User=$APP_USER
Group=$APP_USER
WorkingDirectory=$ROOT
Environment=APP_URL=http://$APP_HOST:$PORT
$exec_line
Restart=always
RestartSec=2
KillSignal=SIGINT
TimeoutStopSec=10
StandardOutput=append:$ACCESS_LOG
StandardError=append:$ERROR_LOG

[Install]
WantedBy=multi-user.target
EOF
  else
    cat > "$UNIT" <<EOF
[Unit]
Description=Harbour Dental website & lead CRM (user service)
After=network.target

[Service]
Type=simple
WorkingDirectory=$ROOT
Environment=APP_URL=http://$APP_HOST:$PORT
$exec_line
Restart=on-failure
RestartSec=2
KillSignal=SIGINT
TimeoutStopSec=10
StandardOutput=append:$ACCESS_LOG
StandardError=append:$ERROR_LOG

[Install]
WantedBy=default.target
EOF
  fi
  "${CTL[@]}" daemon-reload
  ok "Service unit installed: $UNIT"
}

install_backup_cron() {
  local line="15 2 * * *"
  if [ "$MODE" = "system" ]; then
    cat > "/etc/cron.d/$SERVICE-backup" <<EOF
# Daily WAL-safe SQLite backup for Harbour Dental
SHELL=/bin/bash
PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin
$line $APP_USER $ROOT/scripts/backup.sh >> $BACKUP_LOG 2>&1
EOF
    chmod 0644 "/etc/cron.d/$SERVICE-backup"
    ok "Daily backup cron installed: /etc/cron.d/$SERVICE-backup"
  elif command -v crontab >/dev/null 2>&1; then
    local entry="$line cd $ROOT && ./scripts/backup.sh >> $BACKUP_LOG 2>&1 # harbour-dental-backup"
    ( crontab -l 2>/dev/null || true ) | grep -v 'harbour-dental-backup' > /tmp/opencode-hd-crontab || true
    echo "$entry" >> /tmp/opencode-hd-crontab
    crontab /tmp/opencode-hd-crontab
    rm -f /tmp/opencode-hd-crontab
    ok "Daily backup cron installed in user crontab"
  else
    info "crontab not found; run '$0 backup' manually or schedule $ROOT/scripts/backup.sh"
  fi
}

remove_backup_cron() {
  if [ "$MODE" = "system" ]; then
    rm -f "/etc/cron.d/$SERVICE-backup"
  elif command -v crontab >/dev/null 2>&1; then
    ( crontab -l 2>/dev/null || true ) | grep -v 'harbour-dental-backup' > /tmp/opencode-hd-crontab || true
    crontab /tmp/opencode-hd-crontab
    rm -f /tmp/opencode-hd-crontab
  fi
}

install_apache_vhost() {
  [ "$MODE" = "system" ] || die "--domain requires --mode system (root)"
  [ "$WEB_SERVER" != "none" ] || return 0
  command -v a2ensite >/dev/null 2>&1 || die "Apache2 tools not found; cannot install --domain vhost"
  DOMAIN="${DOMAIN:-localhost}"
  a2enmod proxy proxy_http headers >/dev/null
  cat > "$APACHE_VHOST" <<EOF
<VirtualHost *:80>
    ServerName $DOMAIN
    ProxyPreserveHost On
    ProxyPass / http://$PROXY_TARGET:$PORT/
    ProxyPassReverse / http://$PROXY_TARGET:$PORT/
    ErrorLog \${APACHE_LOG_DIR}/$SERVICE-error.log
    CustomLog \${APACHE_LOG_DIR}/$SERVICE-access.log combined
</VirtualHost>
EOF
  a2ensite "$SERVICE.conf" >/dev/null
  apache2ctl configtest
  if "${CTL[@]}" is-active --quiet apache2; then "${CTL[@]}" reload apache2; fi
  ok "Apache vhost installed for http://$DOMAIN/ -> http://$PROXY_TARGET:$PORT/"
}

install_logrotate() {
  [ "$MODE" = "system" ] || return 0
  cat > "/etc/logrotate.d/$SERVICE" <<EOF
$LOG_DIR/*.log {
    daily
    rotate 14
    compress
    missingok
    notifempty
    copytruncate
}
EOF
  ok "Log rotation installed: /etc/logrotate.d/$SERVICE"
}

remove_apache_vhost() {
  if [ "$MODE" = "system" ] && command -v a2dissite >/dev/null 2>&1 && [ -f "$APACHE_VHOST" ]; then
    a2dissite "$SERVICE.conf" >/dev/null 2>&1 || true
    rm -f "$APACHE_VHOST"
    if "${CTL[@]}" is-active --quiet apache2; then "${CTL[@]}" reload apache2; fi
    ok "Apache vhost removed"
  fi
}

pid_alive() {
  [ -f "$PID_FILE" ] || return 1
  local pid; pid="$(cat "$PID_FILE" 2>/dev/null || true)"
  [[ "$pid" =~ ^[0-9]+$ ]] && kill -0 "$pid" 2>/dev/null
}

port_responding() {
  local code
  code="$(curl -s -o /dev/null -w '%{http_code}' --max-time 3 "http://$CHECK_HOST:$PORT/" 2>/dev/null || true)"
  [ "$code" = "200" ]
}

wait_ready() {
  for _ in $(seq 1 30); do
    port_responding && return 0
    sleep 0.2
  done
  return 1
}

save_config() {
  mkdir -p "$ROOT/data"
  cat > "$CONFIG_FILE" <<EOF
# Saved by scripts/deploy.sh; CLI flags and environment variables override these.
PORT=$PORT
HOST=$HOST
MODE=$MODE
APP_USER=$APP_USER
DOMAIN=$DOMAIN
WEB_SERVER=$WEB_SERVER
EOF
  ok "Settings saved: $CONFIG_FILE (port $PORT, host $HOST, mode $MODE)"
}

UNIT_UPDATED=0
sync_unit_if_needed() {
  UNIT_UPDATED=0
  local config_changed=0
  if [ -f "$CONFIG_FILE" ] && { [ "$PORT" != "$CFG_PORT" ] || [ "$HOST" != "$CFG_HOST" ]; }; then
    config_changed=1
  fi
  if [ "$SYSTEMD" = 1 ] && [ -f "$UNIT" ]; then
    if ! grep -Fq -- "-S $HOST:$PORT " "$UNIT"; then
      info "Port/host changed; updating service unit to $HOST:$PORT"
      write_unit
      UNIT_UPDATED=1
    fi
  elif [ "$SYSTEMD" = 0 ] && pid_alive; then
    local pid cmd
    pid="$(cat "$PID_FILE")"
    cmd="$(tr '\0' ' ' < "/proc/$pid/cmdline" 2>/dev/null || true)"
    if [ -n "$cmd" ] && ! printf '%s' "$cmd" | grep -Fq -- "-S $HOST:$PORT"; then
      info "Port/host changed; restarting background process on $HOST:$PORT"
      "$0" stop --port "$PORT" --host "$HOST" --mode "$MODE" >/dev/null
    fi
  fi
  if [ "$config_changed" = 1 ]; then save_config; fi
}

# ------------------------------------------------------------------ commands
case "$COMMAND" in
  install)
    require_php
    prepare_dirs
    init_db
    if [ "$SYSTEMD" = 1 ]; then write_unit
    else info "systemd unavailable in $MODE mode; using PID-file process management"
    fi
    install_backup_cron
    install_logrotate
    if [ -n "$DOMAIN" ]; then install_apache_vhost; fi
    save_config
    echo
    ok "Installation complete (mode: $MODE, URL: $DISPLAY_URL)"
    info "Next: $0 enable && $0 start && $0 status"
    info "Logs: $0 logs -f   |   Backup: $0 backup   |   Health: $0 doctor"
    ;;

  uninstall)
    if [ "$SYSTEMD" = 1 ] && [ -f "$UNIT" ]; then
      "${CTL[@]}" stop "$SERVICE" 2>/dev/null || true
      "${CTL[@]}" disable "$SERVICE" 2>/dev/null || true
      rm -f "$UNIT"
      "${CTL[@]}" daemon-reload
      ok "Service unit removed"
    else
      if pid_alive; then "$0" stop --port "$PORT" --host "$HOST" --mode "$MODE" 2>/dev/null || true; fi
      info "No systemd unit installed"
    fi
    remove_apache_vhost
    remove_backup_cron
    rm -f "/etc/logrotate.d/$SERVICE" "$CONFIG_FILE" 2>/dev/null || true
    if [ "$PURGE_DATA" = 1 ]; then
      rm -rf "$ROOT/data"
      ok "Database, cache and logs deleted"
    else
      info "Data directory kept at $ROOT/data (use --purge-data to delete)"
    fi
    ;;

  enable)
    sync_unit_if_needed
    if [ "$SYSTEMD" = 1 ]; then
      [ -f "$UNIT" ] || die "Service not installed; run '$0 install' first"
      "${CTL[@]}" enable "$SERVICE"
      ok "Service enabled at boot/log-in"
    else
      entry="@reboot cd $ROOT && $ROOT/scripts/deploy.sh start --port $PORT --host $HOST --mode direct >/dev/null 2>&1 # harbour-dental-autostart"
      command -v crontab >/dev/null 2>&1 || die "crontab not available; cannot enable autostart"
      ( crontab -l 2>/dev/null || true ) | grep -v 'harbour-dental-autostart' > /tmp/opencode-hd-crontab || true
      echo "$entry" >> /tmp/opencode-hd-crontab
      crontab /tmp/opencode-hd-crontab
      rm -f /tmp/opencode-hd-crontab
      ok "Autostart enabled via @reboot crontab"
    fi
    ;;

  disable)
    if [ "$SYSTEMD" = 1 ]; then
      "${CTL[@]}" disable "$SERVICE"
      ok "Service disabled at boot/log-in"
    else
      if command -v crontab >/dev/null 2>&1; then
        ( crontab -l 2>/dev/null || true ) | grep -v 'harbour-dental-autostart' > /tmp/opencode-hd-crontab || true
        crontab /tmp/opencode-hd-crontab
        rm -f /tmp/opencode-hd-crontab
      fi
      ok "Autostart disabled"
    fi
    ;;

  start)
    sync_unit_if_needed
    if [ "$SYSTEMD" = 1 ]; then
      [ -f "$UNIT" ] || die "Service not installed; run '$0 install' first"
      if [ "$UNIT_UPDATED" = 1 ] && "${CTL[@]}" is-active --quiet "$SERVICE"; then
        "${CTL[@]}" restart "$SERVICE"
      else
        "${CTL[@]}" start "$SERVICE"
      fi
    else
      if pid_alive; then info "Already running (PID $(cat "$PID_FILE"))"; else
        mkdir -p "$LOG_DIR"
        nohup "$PHP_BIN" -S "$HOST:$PORT" -t "$ROOT/public" "$ROOT/public/router.php" >> "$ERROR_LOG" 2>&1 < /dev/null &
        echo $! > "$PID_FILE"
      fi
    fi
    wait_ready && ok "Website responding at $DISPLAY_URL" || die "Started but $DISPLAY_URL is not responding; check '$0 logs'"
    ;;

  stop)
    if [ "$SYSTEMD" = 1 ]; then
      "${CTL[@]}" stop "$SERVICE"
    else
      if pid_alive; then
        kill "$(cat "$PID_FILE")"
        for _ in $(seq 1 25); do pid_alive || break; sleep 0.2; done
        pid_alive && kill -9 "$(cat "$PID_FILE")" || true
        rm -f "$PID_FILE"
      else
        info "No PID file / process running"
      fi
    fi
    ok "Website stopped"
    ;;

  restart)
    sync_unit_if_needed
    if [ "$SYSTEMD" = 1 ]; then
      [ -f "$UNIT" ] || die "Service not installed; run '$0 install' first"
      "${CTL[@]}" restart "$SERVICE"
    else
      if pid_alive; then "$0" stop --port "$PORT" --host "$HOST" --mode "$MODE"; fi
      "$0" start --port "$PORT" --host "$HOST" --mode "$MODE"
    fi
    wait_ready && ok "Website responding at $DISPLAY_URL" || die "Restarted but $DISPLAY_URL is not responding; check '$0 logs'"
    ;;

  status)
    if [ "$SYSTEMD" = 1 ]; then
      "${CTL[@]}" status "$SERVICE" --no-pager --lines=5 || true
    else
      if pid_alive; then ok "Running (PID $(cat "$PID_FILE"))"; else info "Stopped"; fi
    fi
    if port_responding; then ok "HTTP 200 at $DISPLAY_URL"; else info "HTTP check failed at $DISPLAY_URL"; fi
    ;;

  logs)
    if [ "$JOURNAL" = 1 ]; then
      if [ "$SYSTEMD" = 1 ]; then
        args=(-u "$SERVICE" -n "$LINES" --no-pager)
        [ "$FOLLOW" = 1 ] && args+=(-f)
        journalctl "${CTL[@]:1}" "${args[@]}" 2>/dev/null || journalctl "${args[@]}"
      else
        die "--journal is only available in systemd mode"
      fi
    else
      mkdir -p "$LOG_DIR"
      touch "$ACCESS_LOG" "$ERROR_LOG"
      args=(-n "$LINES")
      [ "$FOLLOW" = 1 ] && args+=(-f)
      files=()
      [ -s "$ACCESS_LOG" ] && files+=("$ACCESS_LOG")
      [ -s "$ERROR_LOG" ] && files+=("$ERROR_LOG")
      if [ "${#files[@]}" -eq 0 ]; then
        info "No log lines yet in $LOG_DIR (with -f, new lines will appear)"
      else
        tail "${args[@]}" "${files[@]}"
      fi
    fi
    ;;

  backup)
    "$ROOT/scripts/backup.sh"
    ;;

  doctor)
    require_php
    command -v sqlite3 >/dev/null 2>&1 && ok "sqlite3 CLI available" || info "sqlite3 CLI missing (web app still works; scripted backups need it)"
    init_db
    [ -w "$ROOT/data" ] && [ -w "$LOG_DIR" ] && ok "Data and log directories writable" || die "Data/log directories not writable"
    if port_responding; then ok "Live site returns HTTP 200 at $DISPLAY_URL"; else info "Site is not running on $DISPLAY_URL"; fi
    ;;

  help)
    usage
    ;;
esac
