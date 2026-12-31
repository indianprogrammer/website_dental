# Documentation & Screenshot Gallery

Complete manuals for installing, using, operating and extending the Harbour Dental Indian dental website, lead CRM and SEO toolkit.

## Manuals

1. [Installation & setup guide](INSTALLATION.md) — requirements, first run, default login, environment variables, smoke test
2. [Installation & service management manual](SERVICE_MANUAL.md) — `scripts/deploy.sh` install, enable/disable, start/stop/restart, persisted port/host settings, changing ports, logs, backups, troubleshooting
3. [User manual](USER_MANUAL.md) — public website, appointment booking, lead forms, admin CRM/CMS, site content, settings & SEO
4. [Deployment & operations guide](DEPLOYMENT.md) — HTTPS, backups, email/SMS, Turnstile, security checklist
5. [Developer guide](DEVELOPER_GUIDE.md) — routes, schema, helpers, templates, caching, screenshot regeneration
6. [Photography credits](../public/assets/img/clinic/CREDITS.txt) — sources and licences for all bundled images

## Screenshots

All screenshots were captured from the live application with `scripts/screenshots.py` (headless Chrome, 1440×900 desktop / 390×844 mobile, reduced motion enabled so reveal animations settle).

### Public website

| Screen | Preview |
| --- | --- |
| Homepage — hero, treatments, emergency band, fee guide, FAQ | ![Homepage desktop](screenshots/home-desktop.png) |
| Homepage — mobile (sticky call/callback bar) | ![Homepage mobile](screenshots/home-mobile.png) |
| Treatments index | ![Treatments](screenshots/treatments.png) |
| Treatment detail (Dental Implants) | ![Treatment detail](screenshots/treatment-detail.png) |
| Our team | ![Team](screenshots/team.png) |
| Fees & payment options | ![Fees](screenshots/fees.png) |
| Contact & callback request | ![Contact](screenshots/contact.png) |
| Contact — mobile (clinic map & Navigate button) | ![Contact mobile](screenshots/contact-mobile.png) |
| Online appointment booking | ![Book](screenshots/book.png) |

### Admin panel

| Screen | Preview |
| --- | --- |
| Clean staff login (no sidebar) | ![Admin login](screenshots/admin-login.png) |
| KPI dashboard | ![Admin dashboard](screenshots/admin-dashboard.png) |
| Lead pipeline | ![Admin leads](screenshots/admin-leads.png) |
| Appointments schedule | ![Admin appointments](screenshots/admin-appointments.png) |
| CMS — treatments | ![Admin CMS](screenshots/admin-cms.png) |
| CMS — editable site content | ![Admin site content](screenshots/admin-content.png) |
| Clinic settings, localisation & booking rules | ![Admin settings](screenshots/admin-settings.png) |
| SEO settings & per-page metadata | ![Admin SEO](screenshots/admin-seo.png) |

## Regenerating screenshots

With the site running on `http://localhost:8080`:

```bash
python3 scripts/screenshots.py --base-url http://localhost:8080 --out docs/screenshots
```

Requires Python `requests` + `websocket-client` and Google Chrome/Chromium. Override the seeded owner credentials with `--email` / `--password` if changed.
