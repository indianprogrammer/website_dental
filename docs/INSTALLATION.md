# Installation & Setup Guide

## 1. Requirements

- **PHP 8.3+** with extensions: `pdo_sqlite`, `mbstring`, `json`, `openssl` (Argon2id support)
- **SQLite 3** (with the `sqlite3` CLI for `scripts/backup.sh`)
- A writable directory for `data/` (kept **outside** the public web root)
- For regenerating screenshots: Python 3, `requests`, `websocket-client`, Google Chrome or Chromium

No Composer packages or build step are required. Tailwind CSS, HTMX and Alpine.js are loaded via CDN.

Check your PHP setup:

```bash
php -v
php -m | grep -E 'pdo_sqlite|mbstring|openssl'
sqlite3 --version
```

## 2. Run locally

```bash
cd website_dental
php -S 0.0.0.0:8080 -t public public/router.php
```

Open:

| URL | Purpose |
| --- | --- |
| http://localhost:8080/ | Public homepage |
| http://localhost:8080/book | Online appointment booking |
| http://localhost:8080/admin/login | Staff portal login |
| http://localhost:8080/sitemap.xml | XML sitemap |
| http://localhost:8080/robots.txt | Crawler directives |
| http://localhost:8080/admin/content | Editable public copy |
| http://localhost:8080/admin/seo | SEO settings & per-page metadata |

On first request the bootstrap automatically:

1. Creates `data/` and `data/cache/`
2. Opens `data/clinic.sqlite` with `journal_mode=WAL`, `busy_timeout=5000`, `foreign_keys=ON`
3. Applies `migrations/*.sql` idempotently, including `003_site_config.sql` and `004_india_localisation.sql` (upgrades legacy Australian-seeded databases to Indian localisation)
4. Seeds `clinic_settings`, `users`, `treatments`, `practitioners`, `faqs`, `site_settings`, `site_content` and `page_seo` on an empty database (Indian defaults: `en-US`, `Asia/Kolkata`, `IN`, ₹, sample Bengaluru address)
5. Runs `Database::upgradeSchema()` to rename legacy columns (`price_from_aud` → `price_from_inr`, `abn` → `registration_no`, `ahpra_ref` → `registration_ref`)

![Homepage](screenshots/home-desktop.png)

## 3. Seeded owner account

| Field | Value |
| --- | --- |
| Email | `admin@x3m.in` |
| Password | `admin` |
| Role | `owner` |

**Change this password immediately** in a real deployment:

```bash
php -r 'require "src/bootstrap.php";
$hash = password_hash("YourNewStrongPassword!", PASSWORD_ARGON2ID);
$db = Database::pdo();
$db->prepare("UPDATE users SET password_hash = ? WHERE email = ?")->execute([$hash, "admin@x3m.in"]);
echo "Updated\n";'
```

Create additional staff accounts (e.g. reception) in `/admin/users`, or directly in the `users` table using an Argon2id hash (see [Developer guide](DEVELOPER_GUIDE.md)).

## 4. Environment variables (optional)

Set these in the web server environment (or export before `php -S`):

| Variable | Default | Purpose |
| --- | --- | --- |
| `APP_URL` | `http://localhost:8080` | Fallback canonical URLs; database `site_url` in `/admin/seo` takes precedence |
| `TURNSTILE_SITE_KEY` | *(unset)* | Cloudflare Turnstile site key for lead forms |
| `TURNSTILE_SECRET` | *(unset)* | Cloudflare Turnstile secret for server-side verification |
| `CLINIC_NOTIFY_EMAIL` | *(unset)* | Reception email for new lead/booking notifications (PHP `mail()`) |
| `BACKUP_DIR` | `data/backups` | Destination directory for `scripts/backup.sh` |

`TURNSTILE_SITE_KEY` and `TURNSTILE_SECRET` must both be set to enable verification; when unset, the form relies on CSRF, the honeypot and per-IP rate limits.

## 5. Verify the installation

1. Submit a callback request on `/contact` — it should show an instant HTMX success card and appear in `/admin/leads`.
2. Book a time on `/book` — choose a treatment, load slots, submit; the confirmation page should offer an `.ics` download and the appointment should appear in `/admin/appointments`.
3. Log in at `/admin/login` — no sidebar is shown on the login page; after signing in the full sidebar appears.
4. Edit a treatment in `/admin/treatments`, save, then reload `/treatments` to confirm the cache was purged and your change is visible.
5. Run `bash scripts/backup.sh` to confirm a gzip backup is created in `data/backups/`.

![Clean staff login](screenshots/admin-login.png)

## 6. Directory layout

```text
website_dental/
├── public/                     # Web root (only this directory is served)
│   ├── index.php               # Front controller / route declarations (incl. dynamic SEO routes)
│   ├── router.php              # Built-in PHP server static-file router
│   ├── assets/css/app.css      # Custom styles, photo layers, motion
│   ├── assets/js/app.js        # Scroll reveals, HTMX hooks, header state
│   ├── assets/img/clinic/      # Local AVIF/WebP/JPEG photos + CREDITS.txt
│   └── uploads/                # CMS image uploads (.gitkeep)
├── src/                        # Bootstrap, config, router, auth, cache, controllers
├── templates/                  # layouts/, public/, admin/ PHP templates
├── migrations/                 # SQLite schema migrations
├── scripts/                    # deploy.sh, backup.sh, screenshots.py
├── data/                       # Runtime DB, cache, backups, logs (gitignored)
├── docs/                       # Manuals and screenshots/
└── README.md
```

## 7. Service installation & management

`scripts/deploy.sh` is a single CLI to install the site as a managed service and control its lifecycle. It auto-detects the mode: `system` (root + systemd), `user` (`systemd --user`), or `direct` (PID file + crontab fallback).

```bash
# Local user service on port 8081 (does not touch a dev server on 8080)
./scripts/deploy.sh install --port 8081
./scripts/deploy.sh enable
./scripts/deploy.sh start
./scripts/deploy.sh status
./scripts/deploy.sh logs -f
./scripts/deploy.sh restart
./scripts/deploy.sh stop
./scripts/deploy.sh disable
./scripts/deploy.sh uninstall

# Production service with Apache reverse proxy (root)
sudo ./scripts/deploy.sh install --domain dental.example.com
sudo ./scripts/deploy.sh enable && sudo ./scripts/deploy.sh start
sudo ./scripts/deploy.sh doctor
sudo ./scripts/deploy.sh logs -n 200
```

`install` checks PHP 8.3+ and extensions, prepares `data/` (`cache`, `backups`, `logs`) and `public/uploads`, initialises the SQLite database, writes the service unit, installs a daily 02:15 backup cron, and (with `--domain`) an Apache vhost and log rotation. `install` saves the port, host and mode to `data/deploy.conf`, so `start`, `restart`, `status`, `logs` and `stop` reuse them without repeating `--port`. Changing the port with `install --port <N>` or `restart --port <N>` updates both the service unit and the saved config automatically (precedence: CLI flags > environment > `data/deploy.conf` > defaults).

`logs` tails `data/logs/*.log` by default, or use `--journal` for `journalctl`. Run `./scripts/deploy.sh help` for all options, or see the full [Installation & service management manual](SERVICE_MANUAL.md).
