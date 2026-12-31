# Deployment & Operations Guide

Production deployment, HTTPS, backups, notifications, Turnstile, and security checklist for the Harbour Dental website & lead CRM.

## 1. Deploy the application

The public web root is `public/`. Everything else (`src/`, `templates/`, `migrations/`, `data/`, `docs/`, `scripts/`) must stay **outside** the served directory.

1. Clone the repository onto the server:
   ```bash
   git clone <repo-url> /var/www/website_dental
   cd /var/www/website_dental
   ```
2. Install, enable and start the managed service (checks PHP 8.3+ and extensions, prepares `data/` and `public/uploads`, runs migrations/seeding, writes the systemd unit, backup cron, log rotation, and optionally an Apache reverse-proxy vhost):
   ```bash
   sudo ./scripts/deploy.sh install --domain dental.example.com --app-user www-data
   sudo ./scripts/deploy.sh enable
   sudo ./scripts/deploy.sh start
   sudo ./scripts/deploy.sh doctor
   ```
   The service binds to `0.0.0.0:8080` (all interfaces) by default; change the port with `--port` or restrict to loopback with `--host 127.0.0.1`. Installed settings are saved in `data/deploy.conf` so later commands reuse them automatically, and `restart --port <N>` rewrites the service unit and updates the saved port. Apache proxies to `127.0.0.1:$PORT` (8080 by default). For Nginx/PHP-FPM instead, point the document root at `/var/www/website_dental/public`, route all non-file requests to `public/index.php` (`try_files $uri $uri/ /index.php?$query_string;`), and run `sudo ./scripts/deploy.sh install --web-server none`.
3. On the first request, `src/bootstrap.php` creates `data/clinic.sqlite`, applies migrations, and seeds settings, the owner user, treatments, practitioners, and FAQs.
4. **Change the default owner password immediately** (see [Installation §3](INSTALLATION.md#3-seeded-owner-account)):
   - Default: `admin@x3m.in` / `admin`

### Environment variables

Set these in the PHP-FPM pool or web server environment:

| Variable | Default | Purpose |
| --- | --- | --- |
| `APP_URL` | `http://localhost:8080` | Canonical base for meta tags, JSON-LD, sitemap, ICS |
| `TURNSTILE_SITE_KEY` | *(unset)* | Cloudflare Turnstile site key |
| `TURNSTILE_SECRET` | *(unset)* | Cloudflare Turnstile secret for server-side verification |
| `CLINIC_NOTIFY_EMAIL` | *(unset)* | Reception address for new lead/booking notifications |
| `BACKUP_DIR` | `data/backups` | Destination for `scripts/backup.sh` |

Example for a systemd/FPM environment file:

```ini
APP_URL="https://dental.example.com"
CLINIC_NOTIFY_EMAIL="indianprogrammer.in@gmail.com"
TURNSTILE_SITE_KEY="0x..."
TURNSTILE_SECRET="0x..."
BACKUP_DIR="/var/backups/harbour-dental"
```

Set the public **Site URL** in `/admin/seo` to the real HTTPS origin (or `APP_URL` as fallback) before submitting `/sitemap.xml` to search engines; `/robots.txt` and `/sitemap.xml` are generated dynamically from that setting.

### Service lifecycle (`scripts/deploy.sh`)

```bash
sudo ./scripts/deploy.sh status              # service + HTTP 200 check
sudo ./scripts/deploy.sh restart             # restart the website
sudo ./scripts/deploy.sh stop                # stop the website
sudo ./scripts/deploy.sh start               # start the website
sudo ./scripts/deploy.sh disable             # disable boot startup
sudo ./scripts/deploy.sh enable              # enable boot startup
sudo ./scripts/deploy.sh logs -n 200         # tail service logs
sudo ./scripts/deploy.sh logs -f             # follow logs live
sudo ./scripts/deploy.sh logs --journal      # read systemd journal
sudo ./scripts/deploy.sh backup              # on-demand WAL-safe backup
sudo ./scripts/deploy.sh uninstall           # remove unit & cron (keeps data/)
```

All lifecycle commands read the saved port/host/mode from `data/deploy.conf`, so you do not need to repeat `--port` after install. To change the port on an existing install, run `sudo ./scripts/deploy.sh restart --port 8082` (or reinstall with `install --port 8082`); the unit and saved config are updated automatically. Precedence: CLI flags → environment variables → `data/deploy.conf` → built-in defaults.

Logs are written to `data/logs/access.log` and `data/logs/error.log` (rotated daily when installed as a root systemd service). With `--domain`, Apache writes its own logs to the Apache log directory. Without systemd, the same commands manage a PID file in `data/service.pid` and log to the same files. Full command reference, options and troubleshooting: [Installation & service management manual](SERVICE_MANUAL.md).

## 2. HTTPS & headers

Terminate TLS (Let's Encrypt or Cloudflare) and enforce HTTPS with HSTS:

```nginx
add_header Strict-Transport-Security "max-age=31536000; includeSubDomains" always;
add_header X-Content-Type-Options "nosniff" always;
add_header Referrer-Policy "strict-origin-when-cross-origin" always;
```

`src/bootstrap.php` automatically marks session cookies `Secure` when `$_SERVER['HTTPS']` is set and not `off`. Ensure the reverse proxy forwards `HTTPS` and `REMOTE_ADDR` correctly — per-IP rate limiting depends on `client_ip()` reading `REMOTE_ADDR`.

Deny direct web access to `data/`, `src/`, `templates/`, `migrations/`, `docs/`, and `scripts/`; only `public/` should be reachable.

## 3. Notifications

When `CLINIC_NOTIFY_EMAIL` is set, the app sends plain-text mail via PHP `mail()` on:

- New callback/lead submission — subject `[HIGH PRIORITY] New dental lead #ID` for high-priority leads
- New online appointment request — subject `New online appointment request #ID`

Configure an SMTP relay / `sendmail_path` on the host so `mail()` actually delivers. If `CLINIC_NOTIFY_EMAIL` is empty, notifications are silently skipped and leads remain available in `/admin/leads`.

## 4. Cloudflare Turnstile (optional)

1. Create a Turnstile widget in Cloudflare for your domain.
2. Set both `TURNSTILE_SITE_KEY` and `TURNSTILE_SECRET`.
3. The lead form and booking form then render/verify the invisible widget (`cf-turnstile-response`) against `https://challenges.cloudflare.com/turnstile/v0/siteverify`.

If either variable is unset, verification is disabled and forms rely on CSRF tokens, the `company_website` honeypot, and per-IP rate limits.

## 5. Backups & recovery

`scripts/backup.sh` uses SQLite's WAL-safe online backup (`.backup`), gzip-compresses it, and deletes backups older than 30 days:

```bash
# Daily cron (02:15 server time)
15 2 * * * /var/www/website_dental/scripts/backup.sh >> /var/log/harbour-backup.log 2>&1
```

Override the destination with `BACKUP_DIR` and uncomment/add an off-site sync (e.g. `aws s3 sync "$DEST_DIR" s3://your-bucket/clinic-backups/`). Store backups off-site and encrypt them — they contain patient contact details and Argon2id password hashes.

To restore:

1. Stop the web server to avoid concurrent writes.
2. Replace `data/clinic.sqlite` (and remove `clinic.sqlite-wal` / `clinic.sqlite-shm`) from a decompressed backup:
   ```bash
   gunzip -c /var/backups/harbour-dental/clinic-YYYYMMDD-HHMMSS.sqlite.gz > data/clinic.sqlite
   ```
3. Clear `data/cache/*.cache` so cached content matches the restored DB.
4. Restart the web server and verify `/` and `/admin/login`.

## 6. Security checklist

- [ ] Change the seeded `admin@x3m.in` / `admin` password to a strong unique password (Argon2id hash).
- [ ] Create separate `reception` accounts only for staff who need CRM access; remove unused accounts (`active = 0`).
- [ ] Enforce HTTPS + HSTS; confirm session cookies are `Secure`, `HttpOnly`, `SameSite=Lax`.
- [ ] Restrict `data/`, `src/`, `templates/`, `migrations/`, `docs/`, `scripts/` from web access.
- [ ] Set the public **Site URL** in `/admin/seo` to the canonical HTTPS domain (or `APP_URL` as fallback).
- [ ] Configure **Lead notification email** in `/admin/settings` (or `CLINIC_NOTIFY_EMAIL`) and verify mail delivery; consider Turnstile for public forms.
- [ ] Verify `site_lang` (`en-US`), `site_locale` (`en_US`), `country_code` (`IN`), `timezone` (`Asia/Kolkata`) and ₹ currency in `/admin/settings`.
- [ ] Schedule daily backups with off-site copy and test a restore.
- [ ] Keep PHP and the OS patched; review `audit_logs` periodically.
- [ ] Do not store sensitive medical histories in lead notes; keep the DPDP Act privacy collection notice visible on all forms.
- [ ] Treat `public/uploads/` as user-generated content: validate file types (already restricted to JPG/PNG/WebP/AVIF, 5 MB max) and serve with `X-Content-Type-Options: nosniff`.

## 7. Smoke test after deployment

1. `GET /` returns the homepage with local photos and no console/CDN errors.
2. `GET /sitemap.xml` lists your HTTPS URLs, `GET /sitemap.php` redirects to it, and `GET /robots.txt` advertises it.
3. `POST /lead` (via `/contact`) creates a lead in `/admin/leads`.
4. `GET /book` loads slot options via `/book/slots`; submitting creates both a `Booked` lead and an `appointments` row; `.ics` download works.
5. `GET /admin/login` shows the clean login page; signing in with the updated owner password shows the dashboard.
6. Editing a treatment in `/admin/treatments` immediately updates `/treatments/{slug}` (cache flush).
7. `./scripts/deploy.sh backup` (or `bash scripts/backup.sh`) produces a `.sqlite.gz` file, and `./scripts/deploy.sh logs -n 50` shows recent requests.

See [INSTALLATION.md](INSTALLATION.md) for local setup and [USER_MANUAL.md](USER_MANUAL.md) for daily operations.
