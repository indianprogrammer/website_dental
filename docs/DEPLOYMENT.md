# Deployment & Operations Guide

Production deployment, HTTPS, backups, notifications, Turnstile, and security checklist for the Harbour Dental website & lead CRM.

## 1. Deploy the application

The public web root is `public/`. Everything else (`src/`, `templates/`, `migrations/`, `data/`, `docs/`, `scripts/`) must stay **outside** the served directory.

1. Clone the repository onto the server:
   ```bash
   git clone <repo-url> /var/www/website_dental
   cd /var/www/website_dental
   ```
2. Create a writable runtime directory outside the web root:
   ```bash
   mkdir -p data/cache data/backups public/uploads
   chown -R www-data:www-data data public/uploads
   chmod 775 data data/cache data/backups public/uploads
   ```
3. Point the web server document root at `/var/www/website_dental/public` with PHP 8.3+ (FPM) and `pdo_sqlite`, `mbstring`, `json`, `openssl`. Route all non-file requests to `public/index.php` (Nginx `try_files $uri $uri/ /index.php?$query_string;`).
4. On the first request, `src/bootstrap.php` creates `data/clinic.sqlite`, applies migrations, and seeds settings, the owner user, treatments, practitioners, and FAQs.
5. **Change the default owner password immediately** (see [Installation §3](INSTALLATION.md#3-seeded-owner-account)):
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
APP_URL="https://www.harbourdental.com.au"
CLINIC_NOTIFY_EMAIL="indianprogrammer.in@gmail.com"
TURNSTILE_SITE_KEY="0x..."
TURNSTILE_SECRET="0x..."
BACKUP_DIR="/var/backups/harbour-dental"
```

Set `APP_URL` to the real HTTPS origin before submitting `public/sitemap.php` to search engines, and update the `Sitemap:` line in `public/robots.txt` (it defaults to `http://localhost:8080/sitemap.php`).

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
7. `bash scripts/backup.sh` produces a `.sqlite.gz` file.

See [INSTALLATION.md](INSTALLATION.md) for local setup and [USER_MANUAL.md](USER_MANUAL.md) for daily operations.
