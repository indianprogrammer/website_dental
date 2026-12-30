# Harbour Dental — Single-Clinic Dental Website & Lead CRM

A complete, dependency-free PHP 8.3+ website and reception CRM for one Australian dental clinic. Built from the product requirements: an editorial public marketing site with real dental photography, lead capture with UTM attribution, real online appointment booking, and an owner/reception admin panel backed by SQLite in WAL mode.

![Homepage (desktop)](docs/screenshots/home-desktop.png)

## Documentation & manuals

| Manual | Contents |
| --- | --- |
| [Documentation index & screenshot gallery](docs/README.md) | Every screen, desktop/mobile, public and admin |
| [Installation & setup guide](docs/INSTALLATION.md) | Requirements, first run, seeded accounts, environment variables, verification |
| [User manual](docs/USER_MANUAL.md) | Public site walkthrough, booking, callback forms, admin CRM & CMS step-by-step |
| [Deployment & operations guide](docs/DEPLOYMENT.md) | HTTPS, cron backups, Turnstile, notifications, security checklist |
| [Developer guide](docs/DEVELOPER_GUIDE.md) | Architecture, routes, database schema, helpers, caching, screenshot regeneration |
| [Image credits & licences](public/assets/img/clinic/CREDITS.txt) | Source and licence of every bundled photo |

## Stack

- **Backend:** PHP 8.3+, PDO SQLite 3 (`journal_mode=WAL`, `busy_timeout=5000`, `foreign_keys=ON`), front controller + lightweight router (controllers stay portable to Slim 4)
- **Frontend:** Server-rendered PHP templates, Tailwind CSS, HTMX (instant lead feedback & live time slots), Alpine.js (callback drawer & admin nav), progressive scroll-reveal animations with `prefers-reduced-motion` support
- **Security:** Argon2id password hashing, HttpOnly/SameSite/Secure cookies, CSRF tokens on every POST, honeypot + per-IP rate limiting, optional Cloudflare Turnstile
- **Compliance:** APP 5 collection notice beneath every submit button, no sensitive medical histories, no testimonials or outcome guarantees, AHPRA registration numbers on practitioner profiles

## Quick start

```bash
cd website_dental
php -S localhost:8080 -t public public/router.php
```

- Public site: http://localhost:8080/
- Book an appointment: http://localhost:8080/book
- Admin panel: http://localhost:8080/admin/login
  - Seeded owner account: `admin@x3m.in` / `admin` — **change this before production**
- Sitemap: http://localhost:8080/sitemap.php

The SQLite database is created automatically at `data/clinic.sqlite` (outside the public web root) from `migrations/001_init.sql` and `migrations/002_appointments.sql`, with seeded clinic settings, treatments, practitioners and FAQs.

## Features

**Public site:** homepage, treatment index and detail pages, team, fees, contact, privacy, sticky mobile call/callback bar, callback drawer, treatment-specific mini-forms with automatic UTM + `source_page` attribution, emergency triage call button + high-priority callback, fee-guide lead magnet, subtle full-bleed photographic backgrounds and scroll animations. All dental photography is bundled locally in `public/assets/img/clinic/` as responsive AVIF/WebP/progressive JPEG with `<picture>`/`srcset`.

**Online booking (`/book`):** choose treatment and practitioner, pick a weekday/time slot loaded via HTMX from the clinic's opening hours (`Australia/Melbourne`, 30-minute increments, taken-slot exclusion), enter contact details, and create both a `Booked` lead and an `appointments` row. Confirmation page offers an `.ics` calendar download; reception can confirm/cancel/mark attended in `/admin/appointments`. An optional external `booking_url` can still be configured in settings.

**Admin panel:**
- `owner` and `reception` roles (owner: full settings; reception: leads, notes, follow-ups, FAQs, content)
- KPI dashboard: new today, uncontacted, high priority, upcoming appointments, overdue follow-ups, 7/30-day conversion rate
- Lead pipeline (`New → Attempted Contact → Contacted → Booked → Lost` with lost reason), priority flag, assignment, `next_followup_at`, timestamped notes/call log, click-to-call/email, search/filter, CSV export
- Appointments schedule: filter by status, confirm/cancel/mark attended (prevents double-booking a confirmed slot), linked to the source lead
- CMS: clinic profile, treatments (Markdown, AUD "from" fee, SEO fields, image upload), practitioners (photo, bio, AHPRA ref), FAQs; saving purges the public fragment/HTML cache

**Operations:** `scripts/backup.sh` performs a WAL-safe `sqlite3 .backup` with gzip and 30-day rotation; `scripts/screenshots.py` regenerates all documentation screenshots via headless Chrome; `public/robots.txt` and `public/sitemap.php` cover SEO.

## Environment variables (optional)

| Variable | Purpose |
| --- | --- |
| `APP_URL` | Canonical base URL (default `http://localhost:8080`) |
| `TURNSTILE_SITE_KEY` / `TURNSTILE_SECRET` | Enable invisible Cloudflare Turnstile on lead forms |
| `CLINIC_NOTIFY_EMAIL` | Reception notification email for new leads |

See [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) for production configuration.
