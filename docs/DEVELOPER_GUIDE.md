# Developer Guide

Architecture, route map, database schema, helpers, caching, and screenshot regeneration for the Harbour Dental website & lead CRM.

## 1. Architecture

A dependency-free PHP 8.3+ front-controller application:

```
HTTP request
  → public/router.php (built-in PHP dev server static check only)
  → public/index.php
      → src/bootstrap.php
          session_start (HttpOnly, SameSite=Lax, Secure on HTTPS)
          src/config.php, helpers.php, Database.php, Router.php,
          Csrf.php, Auth.php, View.php, Cache.php
          Database::init()  → migrations/*.sql + upgradeSchema() + seedDefaults()
          Cache::init(data/cache)
      → require controllers
      → Router::dispatch(method, path)
      → Controllers/* → src/View.php → templates/*
```

- **No Composer packages or build step.** Tailwind CSS, HTMX, and Alpine.js load via CDN; local CSS/JS live in `public/assets/`.
- Controllers are plain static classes handling HTTP concerns only; they can be ported to Slim 4 or another PSR-15 router without rewriting business logic.
- `templates/` uses plain PHP with `View::render($template, $data)`: `extract($data, EXTR_SKIP)`, output buffering, then wrapping in `layouts/public.php` or `layouts/admin.php` (override with `_layout`; `_layout => ''` renders bare HTML/partials).
- `public/` is the only web root; `data/clinic.sqlite`, `data/cache/`, and `data/backups/` are gitignored.

## 2. Route map

All routes are declared in `public/index.php`. Dynamic placeholders `{slug}` and `{id}` are exposed via `$_GET['_route_params']`.

### Public

| Method | Path | Handler |
| --- | --- | --- |
| GET | `/` | `PublicController::home` |
| GET | `/treatments` | `PublicController::treatments` |
| GET | `/treatments/{slug}` | `PublicController::treatment` |
| GET | `/team` | `PublicController::practitioners` |
| GET | `/fees` | `PublicController::fees` |
| GET | `/contact` | `PublicController::contact` |
| GET | `/privacy` | `PublicController::privacy` |
| GET | `/thanks` | `PublicController::thanks` |
| POST | `/lead` | `PublicController::submitLead` (HTMX partial or redirect) |
| GET | `/book` | `BookingController::form` |
| GET | `/book/slots?date=YYYY-MM-DD` | `BookingController::slots` (HTMX fragment) |
| POST | `/book` | `BookingController::submit` |
| GET | `/book/confirmed/{id}` | `BookingController::confirmed` |
| GET | `/book/ics/{id}` | `BookingController::ics` (`.ics` download) |
| GET | `/robots.txt`, `/sitemap.xml`, `/sitemap.php` | `SeoController::robots` / `sitemap` / `legacySitemap` (dynamic from DB) |

### Admin

| Method | Path | Handler | Access |
| --- | --- | --- | --- |
| GET/POST | `/admin/login` | `AdminController::loginForm` / `login` | public (rate-limited) |
| POST | `/admin/logout` | `AdminController::logout` | any user |
| GET | `/admin` | `AdminController::dashboard` | any user |
| GET | `/admin/leads` | `AdminController::leads` | any user |
| GET | `/admin/leads/export` | `AdminController::exportLeads` (CSV) | any user |
| GET/POST | `/admin/leads/{id}` | `AdminController::showLead` / `updateLead` | any user |
| POST | `/admin/leads/{id}/note` | `AdminController::addLeadNote` | any user |
| GET | `/admin/appointments` | `AdminController::appointments` | any user |
| POST | `/admin/appointments/{id}` | `AdminController::updateAppointment` | any user |
| GET/POST | `/admin/settings` | `AdminContentController::settings` / `saveSettings` | view: any, save: `owner` |
| GET/POST | `/admin/content` | `AdminSiteController::content` / `saveContent` | any user |
| GET/POST | `/admin/seo` | `AdminSiteController::seo` / `saveSeo` | `owner` |
| GET/POST | `/admin/users` | `AdminSiteController::users` / `saveUser` | `owner` |
| GET/POST | `/admin/system` | `AdminSiteController::system` / `systemAction` | `owner` |
| GET/POST | `/admin/treatments`, `/admin/treatments/new` | list / create | any user |
| GET/POST | `/admin/treatments/{id}/edit` | edit / save | any user |
| POST | `/admin/treatments/{id}/delete` | delete | any user |
| GET/POST | `/admin/practitioners`, `/admin/practitioners/new` | list / create | any user |
| GET/POST | `/admin/practitioners/{id}/edit` | edit / save | any user |
| POST | `/admin/practitioners/{id}/delete` | delete | any user |
| GET/POST | `/admin/faqs` | list / add or update | any user |
| POST | `/admin/faqs/{id}/delete` | delete | any user |

Every POST calls `Csrf::requireValid()` (returns HTTP 419 on mismatch, or an HTMX-friendly error fragment).

## 3. Database schema

SQLite 3 in WAL mode with `busy_timeout=5000`, `foreign_keys=ON`, `synchronous=NORMAL`. Schema lives in `migrations/*.sql` (`001_init.sql`, `002_appointments.sql`, `003_site_config.sql`, `004_india_localisation.sql`); `Database::migrate()` runs every `*.sql` file idempotently on each boot, and `Database::upgradeSchema()` renames legacy columns (`price_from_aud` → `price_from_inr`, `abn` → `registration_no`, `ahpra_ref` → `registration_ref`) and converts one-time legacy Australian seed text to Indian localisation.

| Table | Purpose |
| --- | --- |
| `clinic_settings` | Single row (`id=1`): clinic profile, `registration_no`, `hours_json`, `map_url`, `booking_url`, `socials_json` |
| `site_settings` | Key/value configuration: localisation (`site_lang=en-US`, `site_locale=en_US`, `country_code=IN`, `timezone=Asia/Kolkata`), ₹ currency, SEO/robots/sitemap/schema, verification, analytics, booking rules, display toggles, Turnstile |
| `users` | Staff accounts: `name`, `email` (unique), `password_hash` (Argon2id), `role` (`owner`/`reception`), `active`, `last_login_at` |
| `treatments` | `slug`, `title`, `category`, `summary`, `body_md`, `price_from_inr`, `hero_image`, SEO fields, `is_published`, `sort_order` |
| `practitioners` | `name`, `role`, `registration_ref`, `bio_md`, `photo_path`, `sort_order`, `is_active` |
| `site_content` | Key/value editable public copy (all headings, notices, CTAs, privacy policy) |
| `page_seo` | Per-route `meta_title`, `meta_desc`, `og_title`, `og_desc`, `og_type`, `robots`, `canonical` |
| `faqs` | Optional `treatment_id` FK (NULL = general), `question`, `answer_md`, `sort_order` |
| `leads` | `full_name`, `phone`, `email`, `treatment_slug`, `preferred_window`, `priority` (`normal`/`high`), `status` (`New`/`Attempted Contact`/`Contacted`/`Booked`/`Lost`), `lost_reason`, `assigned_to`, `next_followup_at`, `source_page`, `utm_source`, `utm_medium`, `utm_campaign`, `message` |
| `lead_activities` | `lead_id`, `user_id`, `type` (`note`/`call`/`status_change`), `content`, `created_at` |
| `appointments` | `lead_id`, contact/treatment/practitioner fields, `preferred_date`, `preferred_time`, `status` (`Pending`/`Confirmed`/`Cancelled`/`Attended`), `notes`, `source_page` |
| `audit_logs` | `user_id`, `action`, `entity_type`, `entity_id`, `meta_json`, `created_at` |
| `rate_limits` | `key`, `hits`, `window_start` — SQLite-backed sliding windows for login/lead/booking limits |

**Seeding:** `Database::seedIfEmpty()` inserts Indian defaults for `clinic_settings` (sample Bengaluru address), `users`, `treatments`, `practitioners`, and `faqs` only when each table is empty; `Database::seedDefaults()` inserts `site_settings`, `site_content` and `page_seo` idempotently. Seeded clinic contact: `+918770375201` / `indianprogrammer.in@gmail.com`. Seeded owner login: `admin@x3m.in` / `admin` (Argon2id hash in `src/Database.php`).

**Map & mobile navigation:** `clinic_address()` builds the full address from `clinic_settings`; `clinic_map_url()` produces the Google Maps embed, Google Maps search/directions, Android `geo:` intent, and iOS `maps.apple.com` directions URL. `templates/public/partials/navigate_button.php` renders a link with `data-navigate`, and `public/assets/js/app.js` switches to the Android `geo:` URI or iOS Apple Maps universal link based on the user agent (desktop keeps the Google Maps directions link). The contact page embeds the map in `.map-frame` and the sticky mobile bar exposes Call / Navigate / Callback.

**Motion & 3D depth:** `bg_photo()` emits two counter-moving planes: `.bg-photo-layer[data-parallax="<speed>"]` (photo) and `.parallax-atmosphere[data-parallax="<speed>"]` (drifting blurred light orbs and a light ray). `public/assets/js/app.js` adds `html.js-parallax` only when motion is allowed, then updates `--parallax-y` / `--parallax-rx` on each `<picture>`, `--parallax-y` on the atmosphere, and `--depth-y` on foreground `[data-depth]` elements via `requestAnimationFrame` on passive scroll/resize. Background and foreground counter-move for genuine multi-plane parallax, damped by 50% below 768px and clamped so no edges expose. `public/assets/css/app.css` oversizes parallax pictures to 112%×150% with a subtle `rotateX` perspective tilt, adds 3D perspective scroll reveals (`.reveal`), a stacked `.hero-photo-stack` frame with CSS `translateZ` layers, and pointer-driven 3D tilt + specular glare on `[data-tilt]` cards (`html.js-tilt`, non-coarse pointers only). `prefers-reduced-motion: reduce` disables parallax, tilt and reveals.

To create a staff user from PHP:

```bash
php -r 'require "src/bootstrap.php";
$stmt = Database::pdo()->prepare("INSERT INTO users (name,email,password_hash,role,active) VALUES (?,?,?,?,1)");
$stmt->execute(["Reception", "reception@example.com", password_hash("StrongPassword!", PASSWORD_ARGON2ID), "reception"]);'
```

## 4. Key helpers & classes

| Symbol | File | Purpose |
| --- | --- | --- |
| `Database::init/pdo/migrate` | `src/Database.php` | Connection, PRAGMAs, migrations, seeding |
| `Auth::attempt/user/check/id/role/requireLogin/requireRole` | `src/Auth.php` | Argon2id verification, session regeneration, role gates |
| `Csrf::token/field/verify/requireValid` | `src/Csrf.php` | Session-bound CSRF token (`_csrf` or `X-CSRF-TOKEN`) |
| `Cache::remember/get/put/flush` | `src/Cache.php` | JSON fragment/data cache in `data/cache/*.cache`, default TTL 300 s |
| `View::render/partial` | `src/View.php` | Template + layout rendering |
| `Router::get/post/dispatch` | `src/Router.php` | Exact + `{placeholder}` routing |
| `e`, `redirect`, `flash`, `flashes`, `old`, `set_old` | `src/helpers.php` | Escaping, redirects, one-time session messages, form repopulation |
| `clinic`, `setting`, `public_rows` | `src/helpers.php` | Cached settings and public query reads |
| `clinic_address`, `clinic_map_url` | `src/helpers.php` | Address string and Google/Apple/Android map URLs derived from `clinic_settings` |
| `format_inr` | `src/helpers.php` | Formats indicative treatment prices as `<currency_symbol><amount>` (default `₹`) |
| `site_setting`, `site_flag`, `content`, `content_html`, `content_lines`, `seo_meta`, `structured_data`, `robots_txt`, `sitemap_xml`, `seo_checks` | `src/Seo.php` | Database-backed configuration, editable copy and SEO output |
| `rate_limit`, `audit`, `client_ip` | `src/helpers.php` | Rate limiting, audit log, client IP |
| `sanitize_text`, `slugify`, `markdown_to_html`, `is_valid_mobile` | `src/helpers.php` | Input normalisation and safe minimal Markdown |
| `picture`, `bg_photo`, `treatment_image` | `src/helpers.php` | Responsive `<picture>` (AVIF/WebP/JPEG) and curated photo mapping |

`BookingController::availableSlots($date)` parses `hours_json` opening ranges with a regex (`8:00 am – 6:00 pm`, `Closed`, etc.), generates slots at `booking_slot_minutes` (default 30) in `timezone` (default `Asia/Kolkata`), excludes times within 60 minutes of "now" for same-day bookings, and removes any appointment whose status is not `Cancelled`. Bookings are allowed up to `booking_days_ahead` (default 60) days out, and Sundays are blocked when `booking_closed_sunday` is enabled.

## 5. Caching & invalidation

`Cache::remember($key, $callback, 300)` stores JSON payloads at `data/cache/sha1($key).cache` with an `expires` timestamp. Public queries use keys `clinic_settings`, `treatments_all`, `practitioners_all`, `faqs_general`, `treatment_{slug}`, and `faqs_treatment_{id}`.

Per-session HTML (CSRF tokens, flash messages, form old input) is **never** cached. All CMS/config/SEO writes in `AdminContentController` and `AdminSiteController` call `Cache::flush()` after saving/deleting, so public pages update immediately. To clear manually: `rm -f data/cache/*.cache` or use **Admin > System > Purge cache**.

## 6. Security model

- Argon2id password hashes (`password_hash(..., PASSWORD_ARGON2ID)`), `password_verify` on login, `session_regenerate_id(true)` on login/logout.
- CSRF token required on every POST; `Csrf::requireValid()` returns 419 (or an HTMX error fragment).
- Honeypot field `company_website` silently accepted on `/lead` and ignored on `/book`.
- SQLite-backed `rate_limit()`: 10 logins / 15 min per IP, 8 leads / 10 min per IP, 10 bookings / 10 min per IP. Fails open if the DB is unavailable.
- Optional Cloudflare Turnstile siteverify on `/lead` and `/book`.
- Admin pages and 404/confirmation routes send `noindex, nofollow` / `noindex, follow`; dynamic `/robots.txt` disallows `/admin`, `/lead`, `/book/confirmed`, `/book/slots`, `/book/ics`.
- Uploads in `AdminContentController::handleUpload()` allow JPEG/PNG/WebP/AVIF up to 5 MB, verified via `finfo`, renamed to random hex, written to `public/uploads/`.

## 7. Local development & screenshot regeneration

```bash
php -S localhost:8080 -t public public/router.php
```

Regenerate all 13 documentation screenshots from a running instance:

```bash
python3 -m pip install requests websocket-client
python3 scripts/screenshots.py --base-url http://localhost:8080 --out docs/screenshots
```

The script drives headless Chrome/Chromium over CDP at 1440×900 desktop and 390×844 mobile with `prefers-reduced-motion: reduce`, scrolls to trigger reveals and lazy images, then authenticates via `POST /admin/login` using `--email` / `--password` (defaults: `admin@x3m.in` / `admin`) before capturing admin screens. Keep the seeded/admin credentials in sync between `src/Database.php`, `scripts/screenshots.py`, `README.md`, and `docs/INSTALLATION.md`.

See [README.md](../README.md), [INSTALLATION.md](INSTALLATION.md), [USER_MANUAL.md](USER_MANUAL.md), and [DEPLOYMENT.md](DEPLOYMENT.md).
