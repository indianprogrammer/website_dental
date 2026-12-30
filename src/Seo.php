<?php
declare(strict_types=1);

/**
 * Site configuration, editable content, and SEO/Metadata helpers.
 *
 * Settings live in site_settings, editable copy in site_content, and per-route
 * metadata in page_seo (all seeded by Database::seedDefaults() and cached via
 * Cache::remember(); every admin save calls Cache::flush()).
 */

function site_setting_defaults(): array
{
    return [
        // Identity & localisation
        'site_url'              => '',
        'site_lang'             => 'en-US',
        'site_locale'           => 'en_US',
        'country_code'          => 'IN',
        'timezone'              => 'Asia/Kolkata',
        'currency_symbol'       => '₹',
        'currency_name'         => 'Indian Rupees',
        'price_range'           => '₹₹',
        'phone_placeholder'     => '+91 98765 43210',
        // SEO defaults
        'default_meta_title'    => '',
        'default_meta_desc'     => 'Gentle, modern dental care in India. Book online or request a callback.',
        'og_image'              => '/assets/img/clinic/hero-900.jpg',
        'og_type'               => 'website',
        'twitter_card'          => 'summary_large_image',
        'twitter_site'          => '',
        'robots_index'          => '1',
        'robots_sitemap'        => '1',
        'sitemap_enabled'       => '1',
        'sitemap_changefreq'    => 'weekly',
        'sitemap_priority'      => '0.8',
        'robots_extra'          => '',
        'canonical_enabled'     => '1',
        'schema_enabled'        => '1',
        'schema_type'           => 'Dentist',
        'geo_latitude'          => '',
        'geo_longitude'         => '',
        'google_site_verification' => '',
        'bing_site_verification'   => '',
        'ga_measurement_id'     => '',
        'gtm_id'                => '',
        'head_scripts'          => '',
        'body_scripts'          => '',
        // Map & display toggles
        'map_enabled'           => '1',
        'map_embed_url'         => '',
        'show_mobile_bar'       => '1',
        'show_callback_drawer'  => '1',
        'show_booking'          => '1',
        'show_staff_login'      => '1',
        // Booking & notification settings
        'booking_slot_minutes'  => '30',
        'booking_days_ahead'    => '60',
        'booking_closed_sunday' => '1',
        'booking_time_label'    => 'Indian Standard Time (IST)',
        'notify_email'          => '',
        'turnstile_site_key'    => '',
        'turnstile_secret'      => '',
    ];
}

/** Admin form groups for site_settings (key => label, type, hint). */
function site_setting_groups(): array
{
    return [
        'SEO & indexing' => [
            'site_url'                => ['Site URL (canonical base)', 'url', 'e.g. https://www.example.com — used for canonical URLs, sitemap, robots.txt and structured data'],
            'default_meta_title'      => ['Default meta title', 'text', 'Used when a page has no custom title'],
            'default_meta_desc'       => ['Default meta description', 'textarea', 'Fallback description for pages without a custom one'],
            'og_image'                => ['Default social share image', 'text', 'Absolute URL or path under /assets/ or /uploads/'],
            'robots_index'            => ['Allow search engine indexing', 'checkbox', 'Turn off to add noindex,nofollow site-wide (staging)'],
            'canonical_enabled'       => ['Output canonical links', 'checkbox', ''],
            'sitemap_enabled'         => ['Enable XML sitemap (/sitemap.xml)', 'checkbox', ''],
            'robots_sitemap'          => ['Advertise sitemap in robots.txt', 'checkbox', ''],
            'sitemap_changefreq'      => ['Sitemap changefreq', 'select:always,hourly,daily,weekly,monthly,yearly,never', ''],
            'sitemap_priority'        => ['Sitemap priority (0.1–1.0)', 'text', 'Default priority for static pages'],
            'robots_extra'            => ['Extra robots.txt rules', 'textarea', 'One rule per line: Allow:, Disallow: or Crawl-delay:'],
        ],
        'Localisation & business data' => [
            'site_lang'               => ['HTML language code', 'text', 'e.g. en-US, en-IN'],
            'site_locale'             => ['Open Graph locale', 'text', 'e.g. en_US, en_IN'],
            'country_code'            => ['Address country code', 'text', 'ISO 2-letter code used in schema.org address, e.g. IN'],
            'timezone'                => ['Clinic timezone', 'text', 'PHP timezone used for booking slots, e.g. Asia/Kolkata'],
            'currency_symbol'         => ['Price symbol', 'text', 'e.g. ₹'],
            'currency_name'           => ['Currency name', 'text', 'e.g. Indian Rupees'],
            'price_range'             => ['Schema priceRange', 'text', 'e.g. ₹₹'],
            'phone_placeholder'       => ['Form phone placeholder', 'text', ''],
            'schema_enabled'          => ['Output JSON-LD structured data', 'checkbox', 'Dentist, WebSite, FAQPage, BreadcrumbList, Service'],
            'schema_type'             => ['Schema business type', 'select:Dentist,MedicalBusiness,LocalBusiness', ''],
            'geo_latitude'            => ['Clinic latitude', 'text', 'Optional — adds geo coordinates to schema & map links'],
            'geo_longitude'           => ['Clinic longitude', 'text', 'Optional — adds geo coordinates to schema & map links'],
        ],
        'Search verification & analytics' => [
            'google_site_verification' => ['Google Search Console verification', 'text', 'Content value of google-site-verification meta tag'],
            'bing_site_verification'   => ['Bing Webmaster verification', 'text', 'Content value of msvalidate.01 meta tag'],
            'ga_measurement_id'       => ['Google Analytics 4 measurement ID', 'text', 'e.g. G-XXXXXXXXXX'],
            'gtm_id'                  => ['Google Tag Manager container ID', 'text', 'e.g. GTM-XXXXXXX'],
            'head_scripts'            => ['Custom <head> scripts / tags', 'textarea', 'Owner only. Rendered raw in the public <head>.'],
            'body_scripts'            => ['Custom body-end scripts', 'textarea', 'Owner only. Rendered raw before </body>.'],
        ],
        'Map & display options' => [
            'map_enabled'             => ['Show clinic map on contact page', 'checkbox', ''],
            'map_embed_url'           => ['Custom map iframe URL', 'text', 'Leave blank to generate from the clinic address or coordinates'],
            'show_mobile_bar'         => ['Show sticky mobile Call / Navigate / Callback bar', 'checkbox', ''],
            'show_callback_drawer'    => ['Show mobile callback drawer', 'checkbox', ''],
            'show_booking'            => ['Enable online booking', 'checkbox', ''],
            'show_staff_login'        => ['Show staff login link in footer', 'checkbox', ''],
            'twitter_card'            => ['Twitter card type', 'select:summary_large_image,summary', ''],
            'twitter_site'            => ['Twitter/X handle', 'text', 'e.g. @yourclinic'],
        ],
        'Booking, notifications & spam protection' => [
            'booking_slot_minutes'    => ['Slot length (minutes)', 'number', 'e.g. 30'],
            'booking_days_ahead'      => ['Days available to book ahead', 'number', 'e.g. 60'],
            'booking_closed_sunday'   => ['Close bookings on Sunday', 'checkbox', ''],
            'booking_time_label'      => ['Timezone label shown in booking form', 'text', 'e.g. Indian Standard Time (IST)'],
            'notify_email'            => ['Lead notification email', 'email', 'Falls back to CLINIC_NOTIFY_EMAIL env, then clinic email'],
            'turnstile_site_key'      => ['Cloudflare Turnstile site key', 'text', 'Optional — adds widget to forms'],
            'turnstile_secret'        => ['Cloudflare Turnstile secret key', 'text', 'Optional — required to verify Turnstile'],
        ],
    ];
}

/** Editable public copy: key => [label, type, default]. */
function content_defaults(): array
{
    return [
        // Navigation & shared controls
        'skip_link'            => ['Accessibility skip link', 'text', 'Skip to content'],
        'nav_treatments'       => ['Treatments nav label', 'text', 'Treatments'],
        'nav_team'             => ['Our team nav label', 'text', 'Our team'],
        'nav_team_short'       => ['Team mobile nav label', 'text', 'Team'],
        'nav_fees'             => ['Fees nav label', 'text', 'Fees'],
        'nav_contact'          => ['Contact nav label', 'text', 'Contact'],
        'nav_book'             => ['Book CTA label', 'text', 'Book an appointment'],
        'nav_book_short'       => ['Book mobile nav label', 'text', 'Book'],
        'nav_callback'         => ['Callback CTA label', 'text', 'Request a callback'],
        'mobile_call_label'    => ['Mobile bar call label', 'text', 'Call'],
        'mobile_nav_label'     => ['Mobile bar directions label', 'text', 'Navigate'],
        'mobile_callback_label'=> ['Mobile bar callback label', 'text', 'Callback'],
        'drawer_title'         => ['Callback drawer heading', 'text', 'Request a callback'],
        'drawer_intro'         => ['Callback drawer intro (use {phone} for the phone link)', 'text', 'Tell us when suits you and our reception team will give you a call. Prefer to talk now? Call {phone}'],
        'drawer_btn'           => ['Callback drawer submit', 'text', 'Request my callback'],
        'form_collection_notice' => ['Form privacy / DPDP collection notice', 'textarea', '<strong>Privacy Collection Notice:</strong> We collect your contact details solely to respond to your enquiry and arrange an appointment. We do not collect sensitive health information through this form. Your information is handled in accordance with our <a href="/privacy">Privacy Policy</a> and the Digital Personal Data Protection Act, 2023. Please do not include medical history here.'],
        'lead_success_title'   => ['Callback success heading', 'text', "We've received your enquiry"],
        'lead_success_text'    => ['Callback success message', 'textarea', "Our reception team will call you within the timeframe you selected. If it's urgent, please call us directly on {phone}."],

        // Home — hero
        'hero_eyebrow'         => ['Hero eyebrow', 'text', '{suburb} · General, Cosmetic & Emergency Dentistry'],
        'hero_title'           => ['Hero heading (allows br, em, strong tags)', 'html', 'Dental care that feels<br><em>like being listened to.</em>'],
        'hero_text'            => ['Hero description', 'textarea', "From a gentle check-up to a full smile restoration, we take the time to explain your options clearly — so you can choose what's right for you, without pressure."],
        'hero_primary_cta'     => ['Hero primary button', 'text', 'Book an appointment'],
        'hero_secondary_cta'   => ['Hero secondary button', 'text', 'Request a callback'],
        'hero_badge_title'     => ['Hero callout title', 'text', 'Toothache or injury?'],
        'hero_trust_1'         => ['Hero highlight 1', 'text', '✦ New patients welcome'],
        'hero_trust_2'         => ['Hero highlight 2', 'text', '✦ Clear fee estimates upfront'],
        'hero_trust_3'         => ['Hero highlight 3', 'text', 'Emergency slots reserved daily'],

        // Home — trust stats
        'stat_1_value'         => ['Stat 1 value', 'text', '15+ yrs'],
        'stat_1_label'         => ['Stat 1 label', 'text', 'Caring for {suburb} smiles'],
        'stat_2_value'         => ['Stat 2 value', 'text', 'Gentle'],
        'stat_2_label'         => ['Stat 2 label', 'text', 'Unhurried, pressure-free visits'],
        'stat_3_value'         => ['Stat 3 value', 'text', 'Transparent'],
        'stat_3_label'         => ['Stat 3 label', 'text', 'Written plans & upfront fees'],
        'stat_4_value'         => ['Stat 4 value', 'text', 'Same-day'],
        'stat_4_label'         => ['Stat 4 label', 'text', 'Urgent care slots reserved'],

        // Home — treatments & clinic
        'treatments_eyebrow'   => ['Treatments section eyebrow', 'text', 'What we do'],
        'treatments_title'     => ['Treatments section heading', 'text', 'Care for every stage of your smile'],
        'treatments_link'      => ['Treatments section link', 'text', 'View all treatments'],
        'about_eyebrow'        => ['About section eyebrow', 'text', 'Inside the practice'],
        'about_title'          => ['About section heading', 'text', 'A calm space, modern care'],
        'about_text'           => ['About section body', 'textarea', "We've designed our rooms to feel light and unhurried — with modern equipment, clear explanations, and a team who remembers your name. Whether it's your first visit or your fiftieth, you'll always know what's happening and what it costs."],
        'about_bullets'        => ['About bullet points (one per line)', 'lines', "Digital X-rays & intraoral imaging\nWritten treatment plans before you decide\nCashless insurance & corporate dental benefits"],
        'about_primary_cta'    => ['About primary button', 'text', 'Book your visit'],
        'about_secondary_cta'  => ['About secondary button', 'text', 'Meet the team'],

        // Home — emergency, team, guide, FAQ
        'emergency_eyebrow'    => ['Emergency band eyebrow', 'text', 'Toothache, broken tooth or swelling?'],
        'emergency_title'      => ['Emergency band heading', 'text', 'Need an emergency dentist?'],
        'emergency_text'       => ['Emergency band text', 'textarea', 'Call us first for prompt advice. If you have severe swelling, trouble breathing, or a serious injury, seek urgent medical care immediately.'],
        'emergency_call_cta'   => ['Emergency call button prefix', 'text', 'Call now'],
        'emergency_info_cta'   => ['Emergency info button', 'text', 'Emergency info'],
        'team_eyebrow'         => ['Home team eyebrow', 'text', 'The people behind the care'],
        'team_title'           => ['Home team heading', 'text', 'Meet your dental team'],
        'team_link'            => ['Home team link', 'text', 'More about our team'],
        'guide_eyebrow'        => ['Fee guide eyebrow', 'text', 'Plain-English guidance'],
        'guide_title'          => ['Fee guide heading', 'text', 'Want an estimate before you book?'],
        'guide_text'           => ['Fee guide body', 'textarea', "Leave your details and we'll send our cosmetic treatment & fee guide, or simply give you a call to talk through likely costs. Fees vary depending on your individual treatment plan."],
        'guide_bullets'        => ['Fee guide bullets (one per line)', 'lines', "Indicative 'from' pricing in {currency}\nWhat to expect at your first visit\nNo obligation, no pressure"],
        'guide_btn'            => ['Fee guide submit button', 'text', 'Send me the guide'],
        'faq_eyebrow'          => ['Home FAQ eyebrow', 'text', 'Good to know'],
        'faq_title'            => ['Home FAQ heading', 'text', 'Frequently asked questions'],

        // Treatments page
        'treatments_banner_eyebrow' => ['Treatments banner eyebrow', 'text', 'Treatments'],
        'treatments_banner_title'   => ['Treatments banner heading', 'text', 'Thoughtful dentistry, tailored to you'],
        'treatments_banner_text'    => ['Treatments banner text', 'textarea', 'Explore our services below. Every treatment starts with a conversation about your goals and a clear explanation of your options.'],
        'treatments_cta_title'      => ['Treatments bottom CTA heading', 'text', 'Not sure which treatment you need?'],
        'treatments_cta_text'       => ['Treatments bottom CTA text', 'text', "Book a check-up and we'll talk through the options together."],
        'treatment_enquire_title'   => ['Treatment detail form heading', 'text', "Let's talk it through"],
        'treatment_enquire_text'    => ['Treatment detail form intro', 'text', "Request a callback and we'll answer your questions and help you book a consultation."],
        'treatment_emergency_text'  => ['Emergency treatment warning', 'text', 'Need to speak with us now? Call our emergency line. If you have severe swelling, difficulty breathing, or serious trauma, seek urgent medical attention.'],

        // Fees page
        'fees_banner_eyebrow'   => ['Fees banner eyebrow', 'text', 'Fees & payment options'],
        'fees_banner_title'     => ['Fees banner heading', 'text', 'Clear costs, no surprises'],
        'fees_banner_text'      => ['Fees banner text', 'textarea', "The figures below are indicative 'from' prices in {currency_name} ({currency}). Your dentist will provide a personalised written treatment plan and exact fees before treatment begins."],
        'fees_funds_title'      => ['Insurance & cashless options card heading', 'text', 'Insurance & cashless options'],
        'fees_funds_text'       => ['Insurance card text', 'textarea', 'We can provide itemised bills and treatment estimates for insurance reimbursement or cashless corporate dental plans. Please contact us to confirm the options available to you.'],
        'fees_payment_title'    => ['Payment options card heading', 'text', 'Payment options'],
        'fees_payment_text'     => ['Payment options card text', 'textarea', "We'll discuss payment options with you before treatment starts. Ask our reception team for current arrangements."],
        'fees_cta_title'        => ['Fees bottom CTA heading', 'text', 'Request a personalised estimate'],
        'fees_cta_text'         => ['Fees bottom CTA text', 'text', "Leave your contact details and we'll call to discuss your options."],

        // Team page
        'team_banner_eyebrow'   => ['Team banner eyebrow', 'text', 'Our team'],
        'team_banner_title'     => ['Team banner heading', 'text', 'Friendly faces, genuine care'],
        'team_banner_text'      => ['Team banner text', 'textarea', "Our practitioners combine clinical care with a calm, unhurried approach. We're always happy to answer questions about treatment and fees."],
        'team_book_cta'         => ['Team card button', 'text', 'Book with our team'],

        // Contact page
        'contact_banner_eyebrow'=> ['Contact banner eyebrow', 'text', 'Contact'],
        'contact_banner_title'  => ['Contact banner heading', 'text', 'Get in touch'],
        'contact_banner_text'   => ['Contact banner text', 'textarea', "Call us, request a callback, or book online. We're here to help with bookings, fees, and urgent dental concerns."],
        'contact_callback_title'=> ['Contact callback card heading', 'text', "We'll call you back"],
        'contact_callback_text' => ['Contact callback card intro', 'text', 'Fill in your details and preferred call window. For urgent pain or injury, please call us directly.'],
        'contact_map_title'     => ['Map section heading', 'text', 'Clinic location'],
        'contact_navigate_cta'  => ['Navigate button label', 'text', 'Navigate to clinic'],
        'contact_maps_cta'      => ['Open in Google Maps label', 'text', 'Open in Google Maps ↗'],

        // Booking page
        'book_banner_eyebrow'   => ['Booking banner eyebrow', 'text', 'Online booking'],
        'book_banner_title'     => ['Booking banner heading', 'text', 'Book an appointment'],
        'book_banner_text'      => ['Booking banner text', 'textarea', 'Choose your treatment, preferred day and time. Our reception team will confirm your appointment by phone or email shortly after.'],
        'book_general_title'    => ['General check-up choice title', 'text', 'General check-up & clean'],
        'book_general_sub'      => ['General check-up choice subtitle', 'text', 'Not sure? Start here'],
        'book_submit_cta'       => ['Booking submit button', 'text', 'Request this appointment'],
        'book_collection_notice'=> ['Booking privacy / DPDP notice', 'textarea', '<strong>Privacy Collection Notice:</strong> We collect your name, phone, email and appointment preferences to confirm your booking and contact you about your visit. We do not collect sensitive health information through this form. See our <a href="/privacy">Privacy Policy</a> and the Digital Personal Data Protection Act, 2023. Please do not include medical history here.'],
        'book_reception_title'  => ['Booking sidebar heading', 'text', 'Call our reception'],
        'book_reception_text'   => ['Booking sidebar text', 'text', 'We can help with urgent slots, family bookings and fee questions.'],
        'book_next_steps'       => ['Booking "what happens next" steps (one per line)', 'lines', "Your preferred time is held while we review the request.\nOur reception team confirms by phone or email.\nAdd the appointment to your calendar from the confirmation page."],
        'booking_confirmed_title' => ['Booking confirmation heading', 'text', "We've reserved your time"],
        'booking_confirmed_text'  => ['Booking confirmation text', 'text', 'Our reception team will call to confirm your appointment shortly.'],

        // Footer, privacy, thank-you, 404
        'footer_blurb'          => ['Footer introduction', 'textarea', 'Thoughtful, gentle dental care in {suburb}. We take the time to listen, explain, and help you make confident decisions about your smile.'],
        'footer_book_cta'       => ['Footer booking button', 'text', 'Book an appointment'],
        'footer_portal_cta'     => ['Footer portal link', 'text', 'Or book via our patient portal ↗'],
        'footer_privacy_label'  => ['Footer privacy link', 'text', 'Privacy Policy'],
        'footer_staff_label'    => ['Footer staff login link', 'text', 'Staff login'],
        'privacy_title'         => ['Privacy page heading', 'text', 'Privacy Policy & Collection Notice'],
        'privacy_body_md'       => ['Privacy policy (Markdown)', 'markdown', "**{clinic}** (\"we\", \"us\") is committed to protecting your privacy in accordance with the *Digital Personal Data Protection Act, 2023* (DPDP Act) and applicable Indian data protection rules.\n\n## What we collect\nWhen you submit an enquiry form on this website, we collect your name, phone number, optional email address, preferred call window, treatment interest, and any non-sensitive note you choose to provide. We also record basic attribution information such as the page you enquired from and UTM campaign parameters.\n\n**We do not collect sensitive health information through our web forms.** Please do not include medical histories, Aadhaar numbers, health insurance identifiers, or details of health conditions in website messages.\n\n## How we use it\nWe use your contact details solely to respond to your enquiry, contact you about your appointment request, and manage our clinic's patient communication. We do not sell or disclose your details to third parties for marketing, except where required by law or with your consent.\n\n## Access, correction and grievances\nYou may request access to, or correction or erasure of, the personal information we hold about you by contacting us at [{email}](mailto:{email}) or {phone}. If you have a grievance about our handling of your information, please contact us so we can respond.\n\n## Registration & advertising\nInformation on this website is general in nature and does not constitute medical advice. Treatment suitability, fees, and outcomes vary between individuals and require a clinical assessment. We do not publish patient testimonials, outcome guarantees, or unverified before-and-after imagery."],
        'thanks_title'          => ['Thank-you page heading', 'text', 'Thank you for getting in touch'],
        'thanks_text'           => ['Thank-you page text', 'textarea', 'Your enquiry has been received. Our reception team will call you during your preferred window, or as soon as we can.'],
        'thanks_home_cta'       => ['Thank-you home button', 'text', 'Back to home'],
        'not_found_title'       => ['404 page heading', 'text', 'Page not found'],
        'not_found_text'        => ['404 page text', 'textarea', 'The page you are looking for may have moved or no longer exists.'],
    ];
}

/** Admin section grouping for site_content keys. */
function content_groups(): array
{
    return [
        'Navigation & forms' => ['skip_link','nav_treatments','nav_team','nav_team_short','nav_fees','nav_contact','nav_book','nav_book_short','nav_callback','mobile_call_label','mobile_nav_label','mobile_callback_label','drawer_title','drawer_intro','drawer_btn','form_collection_notice','lead_success_title','lead_success_text'],
        'Home — hero & highlights' => ['hero_eyebrow','hero_title','hero_text','hero_primary_cta','hero_secondary_cta','hero_badge_title','hero_trust_1','hero_trust_2','hero_trust_3','stat_1_value','stat_1_label','stat_2_value','stat_2_label','stat_3_value','stat_3_label','stat_4_value','stat_4_label'],
        'Home — sections' => ['treatments_eyebrow','treatments_title','treatments_link','about_eyebrow','about_title','about_text','about_bullets','about_primary_cta','about_secondary_cta','emergency_eyebrow','emergency_title','emergency_text','emergency_call_cta','emergency_info_cta','team_eyebrow','team_title','team_link','guide_eyebrow','guide_title','guide_text','guide_bullets','guide_btn','faq_eyebrow','faq_title'],
        'Treatments & fees' => ['treatments_banner_eyebrow','treatments_banner_title','treatments_banner_text','treatments_cta_title','treatments_cta_text','treatment_enquire_title','treatment_enquire_text','treatment_emergency_text','fees_banner_eyebrow','fees_banner_title','fees_banner_text','fees_funds_title','fees_funds_text','fees_payment_title','fees_payment_text','fees_cta_title','fees_cta_text'],
        'Team, contact & booking' => ['team_banner_eyebrow','team_banner_title','team_banner_text','team_book_cta','contact_banner_eyebrow','contact_banner_title','contact_banner_text','contact_callback_title','contact_callback_text','contact_map_title','contact_navigate_cta','contact_maps_cta','book_banner_eyebrow','book_banner_title','book_banner_text','book_general_title','book_general_sub','book_submit_cta','book_collection_notice','book_reception_title','book_reception_text','book_next_steps','booking_confirmed_title','booking_confirmed_text'],
        'Footer, privacy & messages' => ['footer_blurb','footer_book_cta','footer_portal_cta','footer_privacy_label','footer_staff_label','privacy_title','privacy_body_md','thanks_title','thanks_text','thanks_home_cta','not_found_title','not_found_text'],
    ];
}

function page_seo_defaults(): array
{
    return [
        '/'           => ['{clinic} | Dentist in {suburb}', 'Gentle, modern dental care in {suburb}. Book online or request a callback for implants, veneers, Invisalign, emergency care and more.', '', 'index,follow', ''],
        '/treatments' => ['Dental Treatments | {clinic}', 'Explore dental treatments at {clinic}. Clear information, personalised care, and easy booking.', '', 'index,follow', ''],
        '/team'       => ['Our Team | {clinic}', 'Meet the friendly dental team at {clinic}. Qualified practitioners focused on your comfort and care.', '', 'index,follow', ''],
        '/fees'       => ['Fees & Payment Options | {clinic}', 'Transparent dental fees and payment options at {clinic}. Contact us for a personalised estimate.', '', 'index,follow', ''],
        '/contact'    => ['Contact & Book | {clinic}', 'Contact {clinic} in {suburb}. Request a callback or book an appointment online.', '', 'index,follow', ''],
        '/book'       => ['Book an Appointment | {clinic}', 'Book a dental appointment online at {clinic} in {suburb}. Choose your treatment, preferred day and time.', '', 'index,follow', ''],
        '/privacy'    => ['Privacy Policy | {clinic}', 'Privacy policy and collection notice for {clinic}.', '', 'index,follow', ''],
        '/thanks'     => ['Thank You | {clinic}', 'Your enquiry has been received.', '', 'noindex,follow', ''],
    ];
}

/** All site settings with defaults applied. */
function site_settings(): array
{
    static $all = null;
    if ($all === null) {
        $rows = Cache::remember('site_settings', fn() =>
            Database::pdo()->query('SELECT key, value FROM site_settings')->fetchAll()
        );
        $kv = [];
        foreach ($rows as $r) $kv[(string)$r['key']] = (string)$r['value'];
        $all = array_merge(site_setting_defaults(), $kv);
    }
    return $all;
}

function site_setting(string $key, string $fallback = ''): string
{
    $all = site_settings();
    if (array_key_exists($key, $all) && $all[$key] !== '') return $all[$key];
    // Checkbox settings explicitly set to '0' must stay '0'
    if (array_key_exists($key, $all) && in_array($key, ['robots_index','robots_sitemap','sitemap_enabled','canonical_enabled','schema_enabled','map_enabled','show_mobile_bar','show_callback_drawer','show_booking','show_staff_login','booking_closed_sunday'], true)) {
        return $all[$key];
    }
    return $fallback;
}

/** True for '1', 'on', 'true', 'yes'. */
function site_flag(string $key, bool $default = true): bool
{
    $v = site_settings()[$key] ?? ($default ? '1' : '0');
    return in_array(strtolower((string)$v), ['1','on','true','yes'], true);
}

/** Effective runtime setting: DB value wins, then environment config, then fallback. */
function app_setting(string $key, string $fallback = ''): string
{
    $v = site_setting($key);
    if ($v !== '') return $v;
    return (string)($GLOBALS['config'][$key] ?? $fallback);
}

function site_url(): string
{
    $configured = rtrim(app_setting('site_url', ''), '/');
    if ($configured !== '') return $configured;
    // Derive from the current request so deployments work before Site URL is customised.
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost:8080';
    return $scheme . '://' . $host;
}

/** All editable copy with defaults applied. */
function site_content(): array
{
    static $all = null;
    if ($all === null) {
        $rows = Cache::remember('site_content', fn() =>
            Database::pdo()->query('SELECT key, value FROM site_content')->fetchAll()
        );
        $kv = [];
        foreach ($rows as $r) $kv[(string)$r['key']] = (string)$r['value'];
        $defaults = array_map(static fn(array $def): string => $def[2], content_defaults());
        $all = array_merge($defaults, $kv);
    }
    return $all;
}

/** Replace dynamic tokens such as {clinic}, {suburb}, {phone}, {currency}. */
function content_tokens(string $text, ?array $settings = null): string
{
    $s = $settings ?? clinic();
    $map = [
        '{clinic}'          => (string)($s['name'] ?? ''),
        '{registration_no}' => (string)($s['registration_no'] ?? ''),
        '{suburb}'          => (string)($s['suburb'] ?? ''),
        '{state}'           => (string)($s['state'] ?? ''),
        '{postcode}'        => (string)($s['postcode'] ?? ''),
        '{address}'         => clinic_address($s),
        '{phone}'           => (string)($s['phone'] ?? ''),
        '{emergency_phone}' => (string)($s['emergency_phone'] ?: ($s['phone'] ?? '')),
        '{email}'           => (string)($s['email'] ?? ''),
        '{year}'            => date('Y'),
        '{currency}'        => site_setting('currency_symbol', '₹'),
        '{currency_name}'   => site_setting('currency_name', 'Indian Rupees'),
        '{site_url}'        => site_url(),
    ];
    return strtr($text, $map);
}

function content(string $key, string $fallback = ''): string
{
    $all = site_content();
    $val = array_key_exists($key, $all) ? (string)$all[$key] : $fallback;
    return content_tokens($val, clinic());
}

/** Content with only safe inline emphasis, breaks, and internal links allowed. */
function content_html(string $key, string $fallback = ''): string
{
    $escaped = e(content($key, $fallback));
    $html = str_replace(
        ['&lt;br&gt;', '&lt;br /&gt;', '&lt;br/&gt;', '&lt;em&gt;', '&lt;/em&gt;', '&lt;strong&gt;', '&lt;/strong&gt;', '&lt;/a&gt;'],
        ['<br>', '<br>', '<br>', '<em>', '</em>', '<strong>', '</strong>', '</a>'],
        $escaped
    );
    return preg_replace_callback('/&lt;a\s+href=(?:"([^"]+)"|&quot;(.*?)&quot;)&gt;/i', function (array $m): string {
        $href = html_entity_decode($m[1] !== '' ? $m[1] : $m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (!preg_match('#^(/|https?://|mailto:|tel:)#i', $href)) return '';
        return '<a href="' . e($href) . '">';
    }, $html) ?? $html;
}

/** Content split into trimmed lines (for bullet lists / steps). */
function content_lines(string $key, string $fallback = ''): array
{
    $raw = content($key, $fallback);
    $raw = str_replace(["\r\n", "\r"], "\n", $raw);
    return array_values(array_filter(array_map('trim', explode("\n", $raw)), static fn(string $l): bool => $l !== ''));
}

/** Per-route SEO overrides. */
function page_seo(string $route): array
{
    static $all = null;
    if ($all === null) {
        $all = Cache::remember('page_seo', fn() =>
            Database::pdo()->query('SELECT * FROM page_seo')->fetchAll()
        );
    }
    foreach ($all as $row) {
        if ($row['route'] === $route) return $row;
    }
    return [];
}

function all_page_seo(): array
{
    $rows = Cache::remember('page_seo', fn() =>
        Database::pdo()->query('SELECT * FROM page_seo')->fetchAll()
    );
    $out = [];
    foreach ($rows as $r) $out[(string)$r['route']] = $r;
    return $out;
}

/**
 * Resolve final SEO metadata for a page. Page-specific DB overrides win over
 * controller defaults, which win over site-wide defaults.
 */
function seo_meta(array $data = []): array
{
    $settings = clinic();
    $route = (string)($data['canonical'] ?? request_path());
    $row = page_seo($route);
    $title = (string)($row['meta_title'] ?? '') ?: (string)($data['pageTitle'] ?? '') ?: site_setting('default_meta_title') ?: (string)($settings['name'] ?? 'Dental Clinic');
    $desc = (string)($row['meta_desc'] ?? '') ?: (string)($data['metaDesc'] ?? '') ?: site_setting('default_meta_desc');
    $robots = site_flag('robots_index')
        ? ((string)($data['robots'] ?? '') ?: (string)($row['robots'] ?? '') ?: 'index,follow')
        : 'noindex,nofollow';
    $canonicalPath = (string)($row['canonical'] ?? '') ?: $route;
    $canonical = site_flag('canonical_enabled') ? site_url() . $canonicalPath : '';
    $ogImage = (string)($row['og_image'] ?? '') ?: site_setting('og_image');
    if ($ogImage !== '' && !preg_match('#^https?://#i', $ogImage)) {
        $ogImage = site_url() . '/' . ltrim($ogImage, '/');
    }
    return [
        'title' => content_tokens($title, $settings),
        'desc' => content_tokens($desc, $settings),
        'robots' => $robots,
        'canonical' => $canonical,
        'og_image' => $ogImage,
        'og_type' => (string)($data['og_type'] ?? '') ?: site_setting('og_type', 'website'),
        'og_title' => content_tokens((string)($row['meta_title'] ?? '') ?: (string)($data['og_title'] ?? $title), $settings),
        'og_desc' => content_tokens((string)($row['meta_desc'] ?? '') ?: (string)($data['og_desc'] ?? $desc), $settings),
    ];
}

/** Build schema.org @graph JSON-LD for the current page. */
function structured_data(array $page = []): array
{
    $settings = clinic();
    $base = site_url();
    $graph = [];

    if (site_flag('schema_enabled')) {
        $hours = json_decode((string)($settings['hours_json'] ?? '{}'), true) ?: [];
        $dayMap = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];
        $specs = [];
        foreach ($dayMap as $day) {
            $raw = (string)($hours[$day] ?? '');
            if (preg_match('/(\d{1,2})(?::(\d{2}))?\s*(am|pm)\s*[-–—]\s*(\d{1,2})(?::(\d{2}))?\s*(am|pm)/iu', $raw, $m)) {
                $to24 = function (string $h, string $min, string $ampm): string {
                    $h = (int)$h % 12;
                    if (strtolower($ampm) === 'pm') $h += 12;
                    return sprintf('%02d:%02d', $h, (int)($min ?: '0'));
                };
                $specs[] = [
                    '@type' => 'OpeningHoursSpecification',
                    'dayOfWeek' => 'https://schema.org/' . $day,
                    'opens' => $to24($m[1], $m[2] ?? '', $m[3]),
                    'closes' => $to24($m[4], $m[5] ?? '', $m[6]),
                ];
            }
        }
        $socials = json_decode((string)($settings['socials_json'] ?? '{}'), true) ?: [];
        $sameAs = array_values(array_filter(array_map('strval', $socials)));
        $lat = trim(site_setting('geo_latitude'));
        $lng = trim(site_setting('geo_longitude'));
        $hasGeo = is_numeric($lat) && is_numeric($lng) && $lat !== '' && $lng !== '';
        $map = clinic_map_url($settings);

        $business = [
            '@type' => site_setting('schema_type', 'Dentist'),
            '@id' => $base . '/#business',
            'name' => (string)($settings['name'] ?? ''),
            'url' => $base,
            'telephone' => (string)($settings['phone'] ?? ''),
            'email' => (string)($settings['email'] ?? ''),
            'description' => site_setting('default_meta_desc'),
            'image' => site_setting('og_image') ? (str_starts_with(site_setting('og_image'), 'http') ? site_setting('og_image') : $base . site_setting('og_image')) : '',
            'priceRange' => site_setting('price_range', '₹₹'),
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => (string)($settings['address_line'] ?? ''),
                'addressLocality' => (string)($settings['suburb'] ?? ''),
                'addressRegion' => (string)($settings['state'] ?? ''),
                'postalCode' => (string)($settings['postcode'] ?? ''),
                'addressCountry' => site_setting('country_code', 'IN'),
            ],
            'hasMap' => !empty($settings['map_url']) ? $settings['map_url'] : $map['google'],
            'areaServed' => (string)($settings['suburb'] ?? ''),
        ];
        if (!empty($settings['registration_no'])) $business['identifier'] = $settings['registration_no'];
        if ($specs) $business['openingHoursSpecification'] = $specs;
        if ($sameAs) $business['sameAs'] = $sameAs;
        if ($hasGeo) $business['geo'] = ['@type' => 'GeoCoordinates', 'latitude' => (float)$lat, 'longitude' => (float)$lng];
        $business = array_filter($business, static fn($v): bool => $v !== '' && $v !== [] && $v !== null);
        $graph[] = $business;
        $graph[] = [
            '@type' => 'WebSite',
            '@id' => $base . '/#website',
            'url' => $base,
            'name' => (string)($settings['name'] ?? ''),
            'inLanguage' => site_setting('site_lang', 'en-US'),
            'publisher' => ['@id' => $base . '/#business'],
        ];
    }

    if (!empty($page['breadcrumbs']) && is_array($page['breadcrumbs'])) {
        $items = [];
        foreach (array_values($page['breadcrumbs']) as $i => $bc) {
            $items[] = [
                '@type' => 'ListItem',
                'position' => $i + 1,
                'name' => $bc['name'],
                'item' => !empty($bc['url']) ? $base . $bc['url'] : $base . request_path(),
            ];
        }
        $graph[] = ['@type' => 'BreadcrumbList', 'itemListElement' => $items];
    }

    if (!empty($page['faqs']) && is_array($page['faqs'])) {
        $entities = [];
        foreach ($page['faqs'] as $f) {
            $answer = trim(strip_tags(markdown_to_html((string)($f['answer_md'] ?? ''))));
            if ($answer === '') continue;
            $entities[] = [
                '@type' => 'Question',
                'name' => (string)($f['question'] ?? ''),
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $answer],
            ];
        }
        if ($entities) $graph[] = ['@type' => 'FAQPage', 'mainEntity' => $entities];
    }

    if (!empty($page['treatment']) && is_array($page['treatment'])) {
        $t = $page['treatment'];
        $service = [
            '@type' => 'Service',
            'name' => (string)($t['title'] ?? ''),
            'description' => (string)($t['summary'] ?? ''),
            'serviceType' => (string)($t['category'] ?? ''),
            'provider' => ['@id' => $base . '/#business'],
            'url' => $base . '/treatments/' . ($t['slug'] ?? ''),
        ];
        $from = format_inr($t['price_from_inr'] ?? null);
        if ($from !== '') {
            $service['offers'] = [
                '@type' => 'Offer',
                'priceCurrency' => 'INR',
                'price' => (int)$t['price_from_inr'],
                'description' => 'Indicative from price (' . $from . '); final fee confirmed after consultation.',
                'availability' => 'https://schema.org/InStock',
                'url' => $base . '/treatments/' . ($t['slug'] ?? ''),
            ];
        }
        $graph[] = $service;
    }

    if (($page['route'] ?? '') === '/contact') {
        $graph[] = [
            '@type' => 'ContactPage',
            'url' => $base . '/contact',
            'name' => 'Contact ' . (string)($settings['name'] ?? ''),
            'mainEntity' => ['@id' => $base . '/#business'],
        ];
    }

    return ['@context' => 'https://schema.org', '@graph' => $graph];
}

/** Dynamic robots.txt content. */
function robots_txt(): string
{
    $base = site_url();
    $lines = ['User-agent: *'];
    if (!site_flag('robots_index')) {
        $lines[] = 'Disallow: /';
    } else {
        $lines[] = 'Allow: /';
        foreach (['/admin', '/lead', '/book/confirmed', '/book/slots', '/book/ics'] as $p) {
            $lines[] = 'Disallow: ' . $p;
        }
        $extra = site_setting('robots_extra');
        foreach (preg_split('/\R/u', $extra) ?: [] as $raw) {
            $line = trim($raw);
            if ($line !== '' && preg_match('/^(Allow|Disallow|Crawl-delay)\s*:/i', $line)) {
                $lines[] = $line;
            }
        }
    }
    if (site_flag('robots_sitemap') && site_flag('sitemap_enabled')) {
        $lines[] = 'Sitemap: ' . $base . '/sitemap.xml';
    }
    return implode("\n", $lines) . "\n";
}

/** Dynamic XML sitemap content. */
function sitemap_xml(): string
{
    $base = site_url();
    $freq = site_setting('sitemap_changefreq', 'weekly');
    $defaultPrio = site_setting('sitemap_priority', '0.8');
    $entries = [
        ['/', '1.0', (string)(clinic()['updated_at'] ?? gmdate('Y-m-d'))],
    ];
    foreach (['/treatments', '/team', '/fees', '/contact', '/book', '/privacy'] as $path) {
        $entries[] = [$path, $defaultPrio, (string)(clinic()['updated_at'] ?? gmdate('Y-m-d'))];
    }
    foreach (Database::pdo()->query('SELECT slug, updated_at FROM treatments WHERE is_published=1 ORDER BY sort_order, title') as $t) {
        $entries[] = ['/treatments/' . rawurlencode((string)$t['slug']), '0.7', substr((string)$t['updated_at'], 0, 10)];
    }
    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($entries as [$path, $prio, $lastmod]) {
        $xml .= "  <url>\n";
        $xml .= '    <loc>' . e($base . $path, ENT_XML1) . "</loc>\n";
        if ($lastmod !== '') $xml .= '    <lastmod>' . e(substr($lastmod, 0, 10), ENT_XML1) . "</lastmod>\n";
        $xml .= '    <changefreq>' . e($freq, ENT_XML1) . "</changefreq>\n";
        $xml .= '    <priority>' . e($prio, ENT_XML1) . "</priority>\n";
        $xml .= "  </url>\n";
    }
    $xml .= "</urlset>\n";
    return $xml;
}

/** SEO health checks shown in Admin > SEO. */
function seo_checks(): array
{
    $checks = [];
    $url = site_setting('site_url');
    $checks[] = [
        'ok' => $url !== '' && !str_contains($url, 'localhost'),
        'label' => 'Canonical Site URL',
        'detail' => $url !== '' ? site_url() : 'Set a public Site URL (currently using ' . site_url() . ')',
    ];
    $checks[] = [
        'ok' => site_flag('robots_index') && site_flag('sitemap_enabled'),
        'label' => 'Indexing & XML sitemap',
        'detail' => site_flag('robots_index') ? 'Sitemap at ' . site_url() . '/sitemap.xml' : 'Site-wide noindex is enabled (staging mode)',
    ];
    $checks[] = [
        'ok' => site_flag('schema_enabled'),
        'label' => 'Structured data (JSON-LD)',
        'detail' => site_flag('schema_enabled') ? 'Dentist, WebSite, FAQ, Breadcrumbs & Service markup active' : 'Structured data disabled',
    ];
    $missing = [];
    foreach (page_seo_defaults() as $route => [$title, $desc]) {
        $row = all_page_seo()[$route] ?? [];
        if ((string)($row['meta_desc'] ?? '') === '' && $desc === '') $missing[] = $route;
    }
    $checks[] = [
        'ok' => site_setting('default_meta_desc') !== '' && !$missing,
        'label' => 'Meta descriptions',
        'detail' => site_setting('default_meta_desc') !== '' ? 'Default description set; customise per page for better CTR' : 'Add a default meta description',
    ];
    $checks[] = [
        'ok' => site_setting('google_site_verification') !== '',
        'label' => 'Google Search Console',
        'detail' => site_setting('google_site_verification') !== '' ? 'Verification tag present' : 'Add your google-site-verification token',
    ];
    $checks[] = [
        'ok' => is_numeric(site_setting('geo_latitude')) && is_numeric(site_setting('geo_longitude')) && site_setting('geo_latitude') !== '',
        'label' => 'Map coordinates in schema',
        'detail' => site_setting('geo_latitude') !== '' ? 'Lat/Lng present' : 'Optional: add latitude & longitude for stronger local SEO',
    ];
    return $checks;
}
