# Installation & Service Management Manual

Step-by-step manual for `scripts/deploy.sh` — the single installer and lifecycle manager for the Harbour Dental website & lead CRM. It installs the app, enables/disables boot startup, starts/stops/restarts the website, and shows logs.

> See also: [Installation & setup](INSTALLATION.md), [Deployment & operations](DEPLOYMENT.md), [User manual](USER_MANUAL.md).

## Contents

1. [Requirements](#1-requirements)
2. [How the script works](#2-how-the-script-works)
3. [Quick install (local / user service)](#3-quick-install-local--user-service)
4. [Production install (root + Apache domain)](#4-production-install-root--apache-domain)
5. [Command reference](#5-command-reference)
6. [Options & environment variables](#6-options--environment-variables)
7. [Logs](#7-logs)
8. [Backups & restore](#8-backups--restore)
9. [Troubleshooting](#9-troubleshooting)
10. [Uninstall](#10-uninstall)

---

## 1. Requirements

- Linux with **PHP 8.3+** CLI and extensions `pdo_sqlite`, `mbstring`, `json`, `openssl`
- `sqlite3` CLI (for `scripts/backup.sh`), `curl` (for HTTP health checks)
- `systemd` (system or user session) for service mode, or `cron` for the direct fallback
- Optional: Apache 2 with `mod_proxy`, `mod_proxy_http`, `mod_headers` when using `--domain`

Check prerequisites:

```bash
php -v
php -m | grep -Ei 'pdo_sqlite|mbstring|json|openssl'
sqlite3 --version
```

The script runs `require_php` before installing, so missing requirements are reported clearly.

## 2. How the script works

`scripts/deploy.sh` auto-detects one of three management modes (override with `--mode`):

| Mode | When used | What gets installed | Control commands |
| --- | --- | --- | --- |
| `system` | Run as `root` | `/etc/systemd/system/harbour-dental.service` (runs PHP as `--app-user`, default `www-data`), `/etc/cron.d/harbour-dental-backup`, `/etc/logrotate.d/harbour-dental`, optional Apache vhost | `systemctl` |
| `user` | Non-root with an active `systemd --user` session | `~/.config/systemd/user/harbour-dental.service`, daily user crontab backup | `systemctl --user` |
| `direct` | Non-root without a user systemd bus (or `--mode direct`) | PID file `data/service.pid`, `@reboot` crontab entry, daily backup crontab | `kill` / `crontab` |

In every mode the website is served by PHP's built-in server using `public/router.php`, which keeps the app completely dependency-free. By default it binds to **`0.0.0.0:$PORT`** (all interfaces); restrict it with `--host 127.0.0.1` if needed. When `--domain` is used, Apache proxies to loopback (`127.0.0.1:$PORT`). The public web root is always `public/`; `data/`, `src/`, `templates/`, `migrations/`, `docs/` and `scripts/` are never exposed.

On `install` the script:

1. Verifies PHP version and required extensions.
2. Creates `data/cache`, `data/backups`, `data/logs`, `public/uploads` and sets permissions (root mode chowns to `--app-user`).
3. Boots `src/bootstrap.php` to create/migrate/seed `data/clinic.sqlite` and confirm the owner account exists.
4. Writes the service unit and calls `daemon-reload` (systemd modes).
5. Installs a daily 02:15 WAL-safe SQLite backup cron and (root mode) daily log rotation.
6. If `--domain` is provided (root mode), enables Apache proxy modules, writes `/etc/apache2/sites-available/harbour-dental.conf`, runs `a2ensite` and `apache2ctl configtest`, and reloads Apache if active.
7. Saves the resolved port, host and mode to `data/deploy.conf` so every later command reuses them without repeating `--port`.

## 3. Quick install (local / user service)

Use this when you want the site running as a managed service without root privileges:

```bash
cd website_dental

# Install on port 8081 (change if 8080 is already in use)
./scripts/deploy.sh install --port 8081

# Start at login and start now
./scripts/deploy.sh enable
./scripts/deploy.sh start

# Verify
./scripts/deploy.sh status
./scripts/deploy.sh doctor
curl http://127.0.0.1:8081/
```

Open:

| URL | Purpose |
| --- | --- |
| http://127.0.0.1:8081/ | Public homepage |
| http://127.0.0.1:8081/admin/login | Staff portal (`admin@x3m.in` / `admin`) |
| http://127.0.0.1:8081/robots.txt | Crawler directives |
| http://127.0.0.1:8081/sitemap.xml | XML sitemap |

`install` saves the resolved port, host and mode to `data/deploy.conf`, so later commands reuse them automatically:

```bash
./scripts/deploy.sh restart          # remembers port 8081
./scripts/deploy.sh logs -f
./scripts/deploy.sh stop
./scripts/deploy.sh status
```

To move the site to another port, pass `--port` to `install` or directly to `restart` — the service unit and `data/deploy.conf` are updated automatically:

```bash
./scripts/deploy.sh install --port 8082
# or, on an existing install:
./scripts/deploy.sh restart --port 8082
```

Settings precedence is **CLI flags → environment variables → `data/deploy.conf` → built-in defaults**, so `PORT=8083 ./scripts/deploy.sh restart` also works and persists the new port.

## 4. Production install (root + Apache domain)

```bash
sudo git clone <repo-url> /var/www/website_dental
cd /var/www/website_dental

# Install service on 0.0.0.0:8080, backup cron, log rotation and Apache vhost on port 80
sudo ./scripts/deploy.sh install --domain dental.example.com --app-user www-data

# Enable at boot, start now, verify health
sudo ./scripts/deploy.sh enable
sudo ./scripts/deploy.sh start
sudo ./scripts/deploy.sh doctor
sudo ./scripts/deploy.sh status
```

1. Set the public **Site URL** in `/admin/seo` to `https://dental.example.com` (or set `APP_URL` in the environment) so canonical URLs, JSON-LD, `/robots.txt`, `/sitemap.xml`, and `.ics` invitations use the real domain.
2. Change the seeded owner password in `/admin/users` or `/admin/system` immediately.
3. Terminate TLS with Let's Encrypt / Cloudflare in front of Apache, and enforce HTTPS + HSTS (see [Deployment §2](DEPLOYMENT.md#2-https--headers)).
4. Add the database `site_url` and verification tokens in `/admin/seo`, then submit `https://dental.example.com/sitemap.xml` to Search Console.

**Using Nginx / PHP-FPM instead:** point Nginx's document root at `/var/www/website_dental/public` with `try_files $uri $uri/ /index.php?$query_string;`, and install without an Apache vhost:

```bash
sudo ./scripts/deploy.sh install --web-server none
sudo ./scripts/deploy.sh enable && sudo ./scripts/deploy.sh start
```

## 5. Command reference

| Command | What it does |
| --- | --- |
| `install` | Checks prerequisites, prepares dirs/DB, installs service unit, backup cron and optional Apache vhost |
| `enable` | Starts the website automatically at boot (systemd) or login / reboot (user/direct) |
| `disable` | Removes automatic startup while leaving the service installed |
| `start` | Starts the service and waits until `http://HOST:PORT/` returns HTTP 200 |
| `stop` | Stops the service (or kills the PID-file process in direct mode) |
| `restart` | Stops and starts the service, then verifies HTTP 200 |
| `status` | Shows systemd status (or PID) plus live HTTP check |
| `logs` | Displays recent logs; `-n N`, `-f` / `--follow`, `--journal` |
| `backup` | Runs `scripts/backup.sh` (WAL-safe gzip snapshot with 30-day rotation) |
| `doctor` | Checks PHP, extensions, `sqlite3`, database seeding, directory permissions and HTTP response |
| `uninstall` | Stops, disables and removes the service unit, Apache vhost, log rotation and backup cron; keeps `data/` unless `--purge-data` |
| `help` | Prints usage and examples |

Every command exits non-zero on failure, so they are safe to use in CI/CD or provisioning scripts.

## 6. Options & environment variables

| Option | Default | Purpose |
| --- | --- | --- |
| `--port N` | `8080` (or `PORT`) | Service listening port |
| `--host ADDR` | `0.0.0.0` (or `HOST`) | Bind address (all interfaces; use `127.0.0.1` for loopback only) |
| `--mode MODE` | `auto` | `auto`, `system`, `user`, `direct` |
| `--domain NAME` | *(none)* | Install Apache reverse-proxy vhost for NAME (system mode) |
| `--web-server S` | `auto` | `auto`, `apache2`, `none` (set `none` to skip Apache vhost) |
| `--app-user NAME` | `www-data` (or `APP_USER`) | System user running the service (system mode) |
| `-n, --lines N` | `80` | Number of log lines to show |
| `-f, --follow` | off | Follow logs live |
| `--journal` | off | Read `journalctl` instead of log files (systemd modes) |
| `--purge-data` | off | With `uninstall`, also delete `data/` (destructive) |

`data/deploy.conf` is written by `install` (and updated whenever the port or host changes), then read by every later command. CLI flags take precedence over environment variables, which take precedence over `data/deploy.conf`, which takes precedence over the built-in defaults. `uninstall` removes the file.

Application environment variables (`APP_URL`, `TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET`, `CLINIC_NOTIFY_EMAIL`, `BACKUP_DIR`) are documented in [Installation §4](INSTALLATION.md#4-environment-variables-optional) and [Deployment §1](DEPLOYMENT.md#1-deploy-the-application).

## 7. Logs

Log files live in `data/logs/` (gitignored):

- `data/logs/access.log` — standard output (reserved for reverse-proxy/access lines)
- `data/logs/error.log` — PHP built-in server request lines and PHP errors/warnings
- `data/logs/backup.log` — scheduled backup output

```bash
# Last 80 lines from all non-empty log files
./scripts/deploy.sh logs

# Last 200 lines
./scripts/deploy.sh logs -n 200

# Follow live (Ctrl+C to exit)
./scripts/deploy.sh logs -f

# systemd journal (with timestamps and service metadata)
sudo ./scripts/deploy.sh logs --journal -n 100
sudo ./scripts/deploy.sh logs --journal -f
```

In root/systemd mode, `/etc/logrotate.d/harbour-dental` rotates `data/logs/*.log` daily, keeps 14 compressed copies, and uses `copytruncate` so the running service keeps writing without a restart. With `--domain`, Apache logs are at `${APACHE_LOG_DIR}/harbour-dental-access.log` and `harbour-dental-error.log`.

## 8. Backups & restore

`./scripts/deploy.sh backup` calls `scripts/backup.sh`, which runs SQLite's WAL-safe `.backup`, gzips the result into `data/backups/clinic-YYYYMMDD-HHMMSS.sqlite.gz`, and deletes files older than 30 days. `install` schedules this daily at 02:15.

To restore:

```bash
./scripts/deploy.sh stop
gunzip -c data/backups/clinic-YYYYMMDD-HHMMSS.sqlite.gz > data/clinic.sqlite
rm -f data/cache/*.cache
./scripts/deploy.sh start
./scripts/deploy.sh doctor
```

Store copies off-site and encrypt them — backups contain patient contact details and Argon2id hashes.

## 9. Troubleshooting

| Symptom | Check / fix |
| --- | --- |
| `PHP 8.3+ required` | Install PHP 8.3+ CLI (`php -v`) and enable `pdo_sqlite`, `mbstring`, `json`, `openssl`. |
| `System user 'www-data' does not exist` | Pass `--app-user <existing-user>`, e.g. `sudo ./scripts/deploy.sh install --app-user deploy`. |
| `Address already in use` / not responding | Another process is on `PORT`. Check `ss -ltnp \| grep :8080`; stop it or choose `--port 8081`. |
| `Restarted but http://localhost:8080/ is not responding` after changing the port | The installed port was still `8080`. Run `./scripts/deploy.sh install --port <NEW_PORT>` or `./scripts/deploy.sh restart --port <NEW_PORT>` — the script rewrites the service unit, saves `data/deploy.conf`, and restarts on the new port. Plain `restart` now uses the saved port. |
| `Started but http://... is not responding` | Run `./scripts/deploy.sh logs -n 50` (or `--journal`) to see PHP errors; check `./scripts/deploy.sh doctor`. |
| Service enabled but does not start at boot | User mode requires a lingering user session: `loginctl enable-linger "$USER"`. System mode: `sudo systemctl is-enabled harbour-dental`. |
| Permission denied writing to `data/` | Re-run `sudo ./scripts/deploy.sh install` to restore ownership/permissions, or fix manually (`chown -R "$USER" data public/uploads` in user mode). |
| Apache `configtest` fails | Check for conflicting sites on port 80 or rerun with `--web-server none`. |
| Logs empty | Make a request to the site first; the PHP built-in server writes startup and request lines to `error.log`. |

## 10. Uninstall

```bash
# Remove service unit, Apache vhost, log rotation and backup cron; keep data/
sudo ./scripts/deploy.sh uninstall

# Destructive: also delete data/ (database, cache, backups, logs)
sudo ./scripts/deploy.sh uninstall --purge-data
```

Re-installing later with `install` reuses the existing `data/clinic.sqlite`, so no leads, appointments or settings are lost unless `--purge-data` was used.
