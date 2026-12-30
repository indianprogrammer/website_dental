# User Manual

Step-by-step guide to the public website, online booking, callback forms, and the reception/admin CRM & CMS for Harbour Dental.

> **Default staff login:** `admin@x3m.in` / `admin` (owner role). Change this password before going live — see [Installation](INSTALLATION.md#3-seeded-owner-account).

## Contents

1. [Public website](#1-public-website)
2. [Requesting a callback](#2-requesting-a-callback)
3. [Booking an appointment online](#3-booking-an-appointment-online)
4. [Privacy & collection notice](#4-privacy--collection-notice)
5. [Staff login](#5-staff-login)
6. [Dashboard](#6-dashboard)
7. [Lead pipeline (CRM)](#7-lead-pipeline-crm)
8. [Appointments schedule](#8-appointments-schedule)
9. [Content management (CMS)](#9-content-management-cms)
10. [Daily reception workflow](#10-daily-reception-workflow)
11. [Site content editor](#11-site-content-editor)
12. [SEO & metadata](#12-seo--metadata)
13. [Staff users & roles](#13-staff-users--roles)
14. [System tools](#14-system-tools)

---

## 1. Public website

| Page | URL | What it contains |
| --- | --- | --- |
| Homepage | `/` | Hero, treatment overview, emergency band, fee guide lead magnet, FAQs, team preview |
| Treatments | `/treatments` | Published treatment cards with "from" prices and links to detail pages |
| Treatment detail | `/treatments/{slug}` | Markdown treatment body, treatment-specific FAQ, callback mini-form, UTM attribution |
| Our team | `/team` | Active practitioners, roles, bios, Dental Council registration numbers |
| Fees & payment options | `/fees` | Fee guide from published treatments, payment options, callback form |
| Contact & book | `/contact` | Clinic address/hours, main callback form, emergency triage call button |
| Online booking | `/book` | Real appointment request form with live time slots |
| Privacy | `/privacy` | Privacy policy and DPDP Act collection notice |
| Thank you | `/thanks` | Fallback confirmation page when JavaScript/HTMX is unavailable |

![Homepage desktop](screenshots/home-desktop.png)
![Homepage mobile](screenshots/home-mobile.png)

On mobile, a sticky bottom bar offers **Call** and **Request a callback** at all times. The callback button opens a slide-in drawer with a compact version of the lead form.

![Treatments](screenshots/treatments.png) ![Treatment detail](screenshots/treatment-detail.png)
![Team](screenshots/team.png) ![Fees](screenshots/fees.png) ![Contact](screenshots/contact.png)

---

## 2. Requesting a callback

Callback forms appear in the contact page, the mobile drawer, the fee guide section, and on treatment detail pages.

1. Enter **Full name** and a valid **Indian or international mobile number** (`98765 43210`, `+91 98765 43210`, or `+<country code>`).
2. Email is optional but recommended.
3. Choose a **preferred call window**: Morning, Afternoon, ASAP, or Anytime.
4. Select the treatment you are interested in (pre-filled on treatment detail pages) and add an optional message.
5. Tick the **collection notice** acknowledgment, then submit.

With HTMX enabled, the form is replaced instantly by a success card; otherwise the visitor is sent to `/thanks`. Every submission creates a `New` lead in `/admin/leads` with:

- `source_page` (the page the form was submitted from)
- `utm_source`, `utm_medium`, `utm_campaign` (captured from the URL query string)
- `priority = high` for emergency forms, `normal` otherwise

**Emergency triage:** the emergency band and emergency callback form flag the lead as **High** priority and display a prominent click-to-call button. Severe symptoms should always be directed to urgent medical care, not a callback.

![Contact & callback](screenshots/contact.png)
![Contact mobile — clinic map and Navigate button](screenshots/contact-mobile.png)

### Clinic contact details & map

The contact details shown across the site (header, footer, mobile bar, emergency band, booking confirmation, privacy page, JSON-LD) are driven by **Clinic settings** (`/admin/settings`):

- **Phone & emergency phone:** `+918770375201`
- **Email:** `indianprogrammer.in@gmail.com`

The `/contact` page embeds a live map of the clinic address from Clinic settings, with **Open in Google Maps ↗** and **Navigate to clinic** buttons. The **Navigate to clinic** button is also available in the sticky mobile bottom bar and the footer, and opens the device's native map app:

| Device | Action |
| --- | --- |
| Android | `geo:0,0?q=<clinic address>` intent → maps app chooser (Google Maps, Waze, etc.) with the clinic pinned |
| iOS / iPadOS | `https://maps.apple.com/?daddr=<clinic address>&dirflg=d` → Apple Maps with turn-by-turn directions |
| Desktop / other | Google Maps directions page in a new tab |

Changing the street address, suburb, state or postcode in `/admin/settings` automatically updates the embedded map and every navigation link.

---

## 3. Booking an appointment online

![Online appointment booking](screenshots/book.png)

1. Open `/book` (or choose **Book online** from the header).
2. Pick a **treatment** and optionally a **practitioner** (leave as *Any* for first available).
3. Choose a date. The date picker allows open days within the next **60 days** (configurable) in `Asia/Kolkata` (IST) time; Sundays (when enabled as closed) and days with no opening hours return no slots.
4. Time slots load automatically via HTMX from `/book/slots`. Slots are 30-minute increments derived from the opening hours in **Clinic settings**, exclude past times (with a 60-minute same-day lead time), and hide already-booked slots.
5. Enter name, mobile, optional email, and any notes, acknowledge the collection notice, and submit.

On success:

- A **Booked** lead and an `appointments` row with status `Pending` are created and linked together.
- The patient is redirected to `/book/confirmed/{id}` with a **Download calendar invite (.ics)** link (slot-length event in IST).
- An optional notification email is sent when the **Lead notification email** is configured in `/admin/settings` (or `CLINIC_NOTIFY_EMAIL`).

If two people request the same slot at the same moment, the database rejects the duplicate and the second patient is asked to choose another time.

> The online form is an *appointment request* until reception sets the appointment status to **Confirmed**.

---

## 4. Privacy & collection notice

A Privacy Collection Notice (DPDP Act, 2023) appears beneath every submit button (callback forms and booking form). Only contact details and the visitor's message are collected — no sensitive medical histories, no testimonials, and no outcome guarantees. Staff should not record sensitive health details in lead notes. See `/privacy` for the full policy.

---

## 5. Staff login

![Clean staff login](screenshots/admin-login.png)

1. Go to `/admin/login`. The login page has no sidebar or navigation.
2. Enter the staff email and password:

   | Field | Default value |
   | --- | --- |
   | Email | `admin@x3m.in` |
   | Password | `admin` |
   | Role | `owner` |

3. Click **Sign in** to reach `/admin`. After signing in, the full sidebar appears.

Failed logins show "Invalid email or password." After 10 attempts per IP in 15 minutes, login is rate-limited. Use **Log out** in the sidebar footer to end the session; sessions are `HttpOnly` + `SameSite=Lax` (and `Secure` over HTTPS).

**Roles:**

- **owner** — everything, including `/admin/settings`, `/admin/seo`, `/admin/users` and `/admin/system`.
- **reception** — dashboard, leads, notes, appointments, and CMS content (`/admin/content`, treatments, practitioners, FAQs); no configuration, SEO, user or system tools.

---

## 6. Dashboard

![Admin dashboard](screenshots/admin-dashboard.png)

The dashboard at `/admin` shows:

- **New today** — leads created today (UTC)
- **Uncontacted** — leads in `New` or `Attempted Contact`
- **High priority** — high-priority leads not yet Booked or Lost
- **Overdue follow-ups** — leads whose `next_followup_at` has passed
- **Upcoming appointments** — `Pending` or `Confirmed` appointments from now onwards
- **7-day / 30-day conversion rate** — `Booked` leads over total leads in each window
- **Recent leads** (latest 8) and **Overdue follow-ups** (next 6), with direct links to each lead

---

## 7. Lead pipeline (CRM)

![Admin leads](screenshots/admin-leads.png)

### Finding leads

`/admin/leads` lists up to 200 leads, sorted with high-priority open leads first, then newest first. Filter by:

- **Search** — name, phone, or email
- **Status** — `New`, `Attempted Contact`, `Contacted`, `Booked`, `Lost`
- **Priority** — High / Normal
- **Treatment** — any published or historical treatment slug
- **From / To** — created date range

Click **Export filtered CSV ↓** to download the current filtered set as `leads-YYYY-MM-DD.csv` (includes attribution and next follow-up columns). Phone numbers in the table are `tel:` links.

### Working a lead

Click a lead (`#ID Name`) to open `/admin/leads/{id}`:

1. **Enquiry details** — phone (`Call` button), email (`Email` button), treatment interest, preferred call window, message.
2. **Attribution** — `source_page` and `utm_source` / `utm_medium` / `utm_campaign`.
3. **Pipeline & assignment**:
   - **Status**: move through `New → Attempted Contact → Contacted → Booked → Lost`.
   - **Lost reason**: Price, Location, No Answer, Went Elsewhere (or a custom value already recorded). Cleared automatically if status is not `Lost`.
   - **Assigned to**: assign to an active staff user or leave Unassigned.
   - **Next follow-up (UTC)**: `YYYY-MM-DD HH:MM:SS` — drives the dashboard's overdue list.
   - **High priority** checkbox — surfaces urgent/emergency enquiries at the top.
   - **Save changes** — status/priority/assignment/follow-up changes are written to the activity timeline automatically.
4. **Add activity note** — choose **Internal note** or **Call logged**, write the outcome, and click **Add note** (max 2,000 characters).
5. **Activity timeline** — chronological, timestamped log of form submission, status changes, notes, calls, and linked appointment status changes.

---

## 8. Appointments schedule

![Admin appointments](screenshots/admin-appointments.png)

`/admin/appointments` lists up to 200 appointments with `Pending`/`Confirmed` first, then chronological order. Filter by status (`Pending`, `Confirmed`, `Cancelled`, `Attended`).

Each row shows date & time (IST display of stored `YYYY-MM-DD` / `HH:MM`), patient name with `tel:` link, treatment, practitioner (or *Any*), status, and a status dropdown + **Save** button. A link to the source **Lead #ID** appears when the appointment was created from the booking form.

**Double-booking protection:** changing a `Pending` appointment to `Confirmed` is refused if another `Confirmed` appointment already holds the same date and time.

Status changes are recorded on the linked lead's activity timeline and in the audit log.

---

## 9. Content management (CMS)

Every CMS save purges the file cache (`Cache::flush()`), so public pages reflect changes immediately.

### Clinic settings (`/admin/settings`, owner only)

Edit clinic name, GSTIN / registration number, phone, emergency phone, email, street address, city/locality, state, PIN code, opening hours (one human-readable range per weekday, e.g. `8:00 am – 6:00 pm` or `Closed`), Google Maps URL, optional geo coordinates and custom map iframe, external `booking_url`, social profiles, localisation (`en-US`, `en_US`, `IN`, `Asia/Kolkata`, `₹`, `Indian Rupees`), booking rules (slot length, days ahead, closed Sundays, timezone label), notification email and Turnstile keys.

> **Opening hours directly control `/book` slot generation.** Use the `8:00 am – 6:00 pm` / `Closed` format so the slot parser can read it. Set `Sunday` to `Closed` to disable Sunday bookings.

> **Address drives the map.** The embedded map on `/contact`, footer directions link, and Android/iOS navigation buttons all use the address fields here — keep them accurate so patients are sent to the right location.

### Treatments (`/admin/treatments`)

Create, edit, publish/unpublish, and delete treatments. Fields: title, slug (auto-generated from title if blank), category, summary, Markdown body, "from" fee in ₹ (Indian Rupees), hero image (upload JPG/PNG/WebP/AVIF up to 5 MB), SEO title, SEO description, sort order, and published flag. Markdown supports `##`/`###` headings, `-` bullet lists, paragraphs, **bold**, *italic*, and safe links.

![Admin CMS — treatments](screenshots/admin-cms.png)

### Practitioners (`/admin/practitioners`)

Create, edit, activate/deactivate, and delete practitioners. Fields: name, role, **Dental Council / State registration number** (shown on `/team`), Markdown bio, photo upload (max 5 MB), sort order, active flag.

### FAQs (`/admin/faqs`)

Add, edit, and delete FAQs with a Markdown answer, sort order, and an optional treatment association. FAQs with no treatment appear on the homepage; treatment-specific FAQs appear on that treatment's detail page.

---

## 10. Daily reception workflow

1. Open `/admin` and check **New today**, **High priority**, **Overdue follow-ups**, and **Upcoming appointments**.
2. Work high-priority/overdue leads first from `/admin/leads`: call via the `tel:` link, set status to `Attempted Contact` or `Contacted`, and log a **Call logged** note with the outcome.
3. If the caller wants a specific time, direct them to `/book` or book them in and confirm the resulting `Pending` appointment in `/admin/appointments`.
4. Set a **Next follow-up (UTC)** for anyone who needs a second attempt; mark unreachable/unsuitable leads `Lost` with a reason.
5. At the end of the day, export the filtered lead CSV if needed and run `bash scripts/backup.sh` (see [Deployment](DEPLOYMENT.md)).

---

## 11. Site content editor

`/admin/content` (staff with CMS access) lists every editable piece of public copy grouped by section: navigation & forms, homepage hero/stats/sections, treatments & fees, team/contact/booking, and footer/privacy/messages.

- Change headings, button labels, bullet lists (one line per item), notices, and the full Markdown privacy policy without touching code.
- Supported tokens are substituted automatically: `{clinic}`, `{registration_no}`, `{suburb}`, `{state}`, `{postcode}`, `{address}`, `{phone}`, `{emergency_phone}`, `{email}`, `{year}`, `{currency}`, `{currency_name}`, `{site_url}`.
- **Reset to default** restores an individual key; **Save all changes** purges the cache so the live site updates immediately.

## 12. SEO & metadata

`/admin/seo` (owner only) controls search visibility and structured data:

1. **SEO health check** — flags missing public Site URL, disabled indexing/sitemap/schema, missing meta descriptions, unset social share image, and missing Google/Bing verification.
2. **Site-wide settings** — public Site URL (used for canonical links, sitemap, robots.txt, JSON-LD and ICS), default meta title/description, OG image, indexing toggle, canonical toggle, `/sitemap.xml` and `robots.txt` controls, `schema.org` type (`Dentist`, `MedicalBusiness`, `LocalBusiness`), search console verification tokens, GA4 measurement ID, GTM container ID, and custom `<head>` / body-end scripts.
3. **Per-page metadata** — edit title, description, robots directive, canonical path and OG type for `/`, `/treatments`, `/team`, `/fees`, `/contact`, `/book`, `/privacy`, `/thanks` and any treatment detail route. Tokens like `{clinic}` and `{suburb}` work here too. Confirmation and 404 pages emit `noindex,follow` automatically.

Dynamic endpoints:

| Endpoint | Purpose |
| --- | --- |
| `/robots.txt` | Generated from settings; disallows `/admin`, `/lead`, `/book/confirmed`, `/book/slots`, `/book/ics` |
| `/sitemap.xml` | XML sitemap of static pages and published treatments with `lastmod`, `changefreq`, `priority` |
| `/sitemap.php` | 301 redirect to `/sitemap.xml` for legacy links |

## 13. Staff users & roles

`/admin/users` (owner only) creates, edits, activates/deactivates and deletes staff accounts. Roles:

- **owner** — clinic & SEO settings, users, system tools, plus all CRM/CMS permissions.
- **reception** — dashboard, leads, appointments, treatments, practitioners, FAQs, site content.

Deleting your own account or demoting the last active owner is prevented. Passwords are stored as Argon2id hashes.

## 14. System tools

`/admin/system` (owner only) provides:

- **SEO health check** summary and cache purge (`Cache::flush()`).
- **Download SQLite backup** — WAL-safe snapshot of the live database (`scripts/backup.sh` is available for scheduled backups).
- **Change password** for the signed-in user.
- **Audit log** — recent configuration, CMS, user and appointment changes with user and timestamp.

Service start/stop/restart, boot enable/disable, and log viewing are available from the command line with `scripts/deploy.sh` (see the [Installation & service management manual](SERVICE_MANUAL.md), [Installation §7](INSTALLATION.md#7-service-installation--management) and [Deployment](DEPLOYMENT.md#service-lifecycle-scriptsdeploysh)).

For installation, see [INSTALLATION.md](INSTALLATION.md); for screenshot regeneration, see [DEVELOPER_GUIDE.md](DEVELOPER_GUIDE.md).
