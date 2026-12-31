# Harbour Dental — Indian Dental Website, Lead CRM & SEO Toolkit

A complete, dependency-free PHP 8.3+ website and reception CRM for one Indian dental clinic. Built from the product requirements: an editorial public marketing site with real dental photography, lead capture with UTM attribution, real online appointment booking in `Asia/Kolkata` / IST, ₹ pricing, and an owner/reception admin panel backed by SQLite in WAL mode. Every piece of public copy, clinic configuration and SEO metadata is editable from the admin panel.

![Homepage (desktop)](docs/screenshots/home-desktop.png)

## Documentation & manuals

| Manual | Contents |
| --- | --- |
| [Documentation index & screenshot gallery](docs/README.md) | Every screen, desktop/mobile, public and admin |
| [Installation & setup guide](docs/INSTALLATION.md) | Requirements, first run, seeded accounts, environment variables, verification |
| [Installation & service management manual](docs/SERVICE_MANUAL.md) | Step-by-step `scripts/deploy.sh`: install, enable, disable, start, stop, restart, change port, logs, backup, troubleshooting |
| [User manual](docs/USER_MANUAL.md) | Public site walkthrough, booking, callback forms, admin CRM/CMS, settings & SEO step-by-step |
| [Deployment & operations guide](docs/DEPLOYMENT.md) | HTTPS, cron backups, Turnstile, notifications, security checklist |
| [Developer guide](docs/DEVELOPER_GUIDE.md) | Architecture, routes, database schema, helpers, caching, screenshot regeneration |
| [Image credits & licences](public/assets/img/clinic/CREDITS.txt) | Source and licence of every bundled photo |

## Stack

- **Backend:** PHP 8.3+, PDO SQLite 3 (`journal_mode=WAL`, `busy_timeout=5000`, `foreign_keys=ON`), front controller + lightweight router (controllers stay portable to Slim 4)
- **Frontend:** Server-rendered PHP templates, Tailwind CSS, HTMX (instant lead feedback & live time slots), Alpine.js (callback drawer & admin nav), multi-plane 3D parallax, perspective scroll reveals and pointer-tilt depth cards with `prefers-reduced-motion` support
- **Security:** Argon2id password hashing, HttpOnly/SameSite/Secure cookies, CSRF tokens on every POST, honeypot + per-IP rate limiting, optional Cloudflare Turnstile
- **Indian localisation:** `en-US` HTML language + `en_US` Open Graph locale, `Asia/Kolkata` timezone (IST), `IN` country code, ₹ / INR pricing, Indian mobile validation (`+91` / `6–9xxxxxxxx`), DPDP Act 2023 privacy notice, Dental Council registration numbers, insurance/cashless billing wording, sample Bengaluru address (fully editable)
- **SEO-ready:** dynamic per-page metadata, canonical URLs, `noindex` on admin/confirmation/404 routes, Open Graph + Twitter cards, Google/Bing verification, GA4/GTM + custom head/body scripts, JSON-LD `@graph` (Dentist, WebSite, BreadcrumbList, FAQPage, Service, ContactPage), dynamic `/robots.txt` and `/sitemap.xml`, sitemap legacy redirect, and an admin SEO health check

## Quick start

```bash
cd website_dental
php -S 0.0.0.0:8080 -t public public/router.php
```

- Public site: http://localhost:8080/
- Book an appointment: http://localhost:8080/book
- Admin panel: http://localhost:8080/admin/login
  - Seeded owner account: `admin@x3m.in` / `admin` — **change this before production**
- Sitemap: http://localhost:8080/sitemap.xml
- Robots: http://localhost:8080/robots.txt

The SQLite database is created automatically at `data/clinic.sqlite` (outside the public web root) from `migrations/*.sql`, with seeded clinic settings, site configuration, editable copy, page SEO, treatments, practitioners and FAQs. Existing Australian-seeded databases are upgraded automatically by `migrations/004_india_localisation.sql` and `Database::upgradeSchema()`.

## Install as a managed service

`scripts/deploy.sh` handles installation, boot startup, lifecycle control and logs:

```bash
# Local user service
./scripts/deploy.sh install --port 8081
./scripts/deploy.sh enable
./scripts/deploy.sh start
./scripts/deploy.sh status
./scripts/deploy.sh logs -f
./scripts/deploy.sh restart
./scripts/deploy.sh stop
./scripts/deploy.sh disable

# Production (root + Apache reverse proxy)
sudo ./scripts/deploy.sh install --domain dental.example.com
sudo ./scripts/deploy.sh enable && sudo ./scripts/deploy.sh start
```

`install` checks PHP and extensions, prepares directories and the SQLite database, writes the systemd unit (system or `--user`), schedules daily WAL-safe backups and log rotation, and optionally installs an Apache vhost. The service binds to `0.0.0.0:8080` (all interfaces) by default and saves its port/host/mode to `data/deploy.conf`, so later commands reuse them automatically. Change ports anytime with `./scripts/deploy.sh install --port 8082` or `./scripts/deploy.sh restart --port 8082` — the unit and saved settings update automatically (precedence: CLI flags → environment → `data/deploy.conf` → defaults). See the [service management manual](docs/SERVICE_MANUAL.md) for every command, option and troubleshooting step.

## Features

**Public site:** homepage, treatment index and detail pages, team, fees, contact (with embedded clinic map and OS-aware **Navigate to clinic** button for Android/iOS), privacy, sticky mobile call/navigate/callback bar, callback drawer, treatment-specific mini-forms with automatic UTM + `source_page` attribution, emergency triage call button + high-priority callback, fee-guide lead magnet, full-bleed photographic backgrounds with multi-plane 3D parallax, layered atmospheric light, a stacked hero photo frame, pointer-tilt cards and perspective scroll-reveal animations. All dental photography is bundled locally in `public/assets/img/clinic/` as responsive AVIF/WebP/progressive JPEG with `<picture>`/`srcset`.

**Online booking (`/book`):** choose treatment and practitioner, pick a date/time slot loaded via HTMX from the clinic's opening hours (`Asia/Kolkata`, configurable 30-minute increments, taken-slot exclusion, configurable days ahead and Sunday closing), enter contact details, and create both a `Booked` lead and an `appointments` row. Confirmation page offers an `.ics` calendar download; reception can confirm/cancel/mark attended in `/admin/appointments`. An optional external `booking_url` can still be configured in settings.

**Admin panel:**
- `owner` and `reception` roles (owner: settings, SEO, users, system tools; reception: leads, notes, follow-ups, CMS content)
- KPI dashboard: new today, uncontacted, high priority, upcoming appointments, overdue follow-ups, 7/30-day conversion rate
- Lead pipeline (`New → Attempted Contact → Contacted → Booked → Lost` with lost reason), priority flag, assignment, `next_followup_at`, timestamped notes/call log, click-to-call/email, search/filter, CSV export
- Appointments schedule: filter by status, confirm/cancel/mark attended (prevents double-booking a confirmed slot), linked to the source lead
- CMS: clinic profile, treatments (Markdown, ₹ "from" fee, SEO fields, image upload), practitioners (photo, bio, Dental Council registration ref), FAQs, and **Site content** (`/admin/content`) for every editable public heading, paragraph, notice and CTA — saving purges the cache
- **Clinic settings (`/admin/settings`):** identity, GSTIN/registration no., phone & emergency phone, email, address/city/state/PIN, map embed & geo coordinates, hours, social profiles (`sameAs`), language/locale/country/timezone/currency, booking rules, notification email and Turnstile keys
- **SEO (`/admin/seo`):** health check, site URL, default meta, robots/sitemap controls, schema toggles, search verification, analytics/GTM, custom head/body scripts, and per-page title/description/robots/canonical/Open Graph editor
- **Users (`/admin/users`)** and **System (`/admin/system`):** staff account CRUD and roles, cache purge, SQLite backup download, password change, audit log
- All prices display with ₹; `$` and `AUD` are removed from the codebase and database

**Operations:** `scripts/deploy.sh` installs and manages the site as a service (`install`, `enable`, `disable`, `start`, `stop`, `restart`, `status`, `logs`, `backup`, `doctor`) via systemd, systemd --user, or a direct PID-file fallback, with persisted port/host settings, automatic unit updates when changing ports, optional Apache vhost and daily backup cron; `scripts/backup.sh` performs a WAL-safe `sqlite3 .backup` with gzip and 30-day rotation; `scripts/screenshots.py` regenerates all documentation screenshots via headless Chrome; `/robots.txt`, `/sitemap.xml` and `/sitemap.php` are served dynamically from the database.

## Environment variables (optional)

| Variable | Purpose |
| --- | --- |
| `APP_URL` | Fallback canonical base URL (database `site_url` overrides it) |
| `TURNSTILE_SITE_KEY` / `TURNSTILE_SECRET` | Enable Cloudflare Turnstile on lead/booking forms (database values override) |
| `CLINIC_NOTIFY_EMAIL` | Fallback reception notification email (database `notify_email` overrides) |

See [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) for production configuration.
