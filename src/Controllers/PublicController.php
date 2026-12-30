<?php
declare(strict_types=1);

final class PublicController
{
    public static function home(): void
    {
        $settings = clinic();
        $treatments = public_rows('treatments_all', "SELECT * FROM treatments WHERE is_published = 1 ORDER BY sort_order, title");
        $practitioners = public_rows('practitioners_all', "SELECT * FROM practitioners WHERE is_active = 1 ORDER BY sort_order, name");
        $faqs = public_rows('faqs_general', "SELECT * FROM faqs WHERE treatment_id IS NULL ORDER BY sort_order, id");
        echo View::render('public/home.php', compact('settings', 'treatments', 'practitioners', 'faqs') + [
            'pageTitle' => '{clinic} | Dentist in {suburb}',
            'metaDesc' => 'Gentle, modern dental care in {suburb}. Book online or request a callback for implants, veneers, Invisalign, emergency care and more.',
            'canonical' => '/',
            'breadcrumbs' => [['name' => 'Home', 'url' => '/']],
        ]);
    }

    public static function treatments(): void
    {
        $settings = clinic();
        $treatments = public_rows('treatments_all', "SELECT * FROM treatments WHERE is_published = 1 ORDER BY sort_order, title");
        echo View::render('public/treatments.php', compact('settings', 'treatments') + [
            'pageTitle' => 'Dental Treatments | {clinic}',
            'metaDesc' => 'Explore dental treatments at {clinic}. Clear information, personalised care, and easy booking.',
            'canonical' => '/treatments',
            'breadcrumbs' => [['name' => 'Home', 'url' => '/'], ['name' => 'Treatments', 'url' => '/treatments']],
        ]);
    }

    public static function treatment(string $slug): void
    {
        $settings = clinic();
        $treatment = public_rows('treatment_' . $slug, "SELECT * FROM treatments WHERE slug = ? AND is_published = 1 LIMIT 1", [$slug])[0] ?? null;
        if (!$treatment) {
            http_response_code(404);
            echo View::render('public/404.php', ['pageTitle' => 'Treatment not found', 'settings' => $settings]);
            return;
        }
        $faqs = public_rows('faqs_treatment_' . (int)$treatment['id'], "SELECT * FROM faqs WHERE treatment_id = ? ORDER BY sort_order, id", [(int)$treatment['id']]);
        echo View::render('public/treatment_detail.php', compact('settings', 'treatment', 'faqs') + [
            'pageTitle' => $treatment['seo_title'] ?: ($treatment['title'] . ' | {clinic}'),
            'metaDesc' => $treatment['seo_desc'] ?: $treatment['summary'],
            'canonical' => '/treatments/' . $treatment['slug'],
            'breadcrumbs' => [
                ['name' => 'Home', 'url' => '/'],
                ['name' => 'Treatments', 'url' => '/treatments'],
                ['name' => (string)$treatment['title'], 'url' => '/treatments/' . $treatment['slug']],
            ],
        ]);
    }

    public static function practitioners(): void
    {
        $settings = clinic();
        $practitioners = public_rows('practitioners_all', "SELECT * FROM practitioners WHERE is_active = 1 ORDER BY sort_order, name");
        echo View::render('public/practitioners.php', compact('settings', 'practitioners') + [
            'pageTitle' => 'Our Team | {clinic}',
            'metaDesc' => 'Meet the friendly dental team at {clinic}. Qualified practitioners focused on your comfort and care.',
            'canonical' => '/team',
            'breadcrumbs' => [['name' => 'Home', 'url' => '/'], ['name' => 'Our team', 'url' => '/team']],
        ]);
    }

    public static function fees(): void
    {
        $settings = clinic();
        $treatments = public_rows('treatments_all', "SELECT * FROM treatments WHERE is_published = 1 ORDER BY sort_order, title");
        echo View::render('public/fees.php', compact('settings', 'treatments') + [
            'pageTitle' => 'Fees & Payment Options | {clinic}',
            'metaDesc' => 'Transparent dental fees and payment options at {clinic}. Contact us for a personalised estimate.',
            'canonical' => '/fees',
            'breadcrumbs' => [['name' => 'Home', 'url' => '/'], ['name' => 'Fees', 'url' => '/fees']],
        ]);
    }

    public static function contact(): void
    {
        $settings = clinic();
        $treatments = public_rows('treatments_all', "SELECT * FROM treatments WHERE is_published = 1 ORDER BY sort_order, title");
        echo View::render('public/contact.php', compact('settings', 'treatments') + [
            'pageTitle' => 'Contact & Book | {clinic}',
            'metaDesc' => 'Contact {clinic} in {suburb}. Request a callback or book an appointment online.',
            'canonical' => '/contact',
            'breadcrumbs' => [['name' => 'Home', 'url' => '/'], ['name' => 'Contact', 'url' => '/contact']],
        ]);
    }

    public static function privacy(): void
    {
        $settings = clinic();
        echo View::render('public/privacy.php', compact('settings') + [
            'pageTitle' => 'Privacy Policy | {clinic}',
            'metaDesc' => 'Privacy policy and collection notice for {clinic}.',
            'canonical' => '/privacy',
            'breadcrumbs' => [['name' => 'Home', 'url' => '/'], ['name' => 'Privacy Policy', 'url' => '/privacy']],
        ]);
    }

    public static function thanks(): void
    {
        $settings = clinic();
        echo View::render('public/thanks.php', compact('settings') + [
            'pageTitle' => 'Thank you | {clinic}',
            'metaDesc' => 'Thanks for contacting {clinic}.',
            'canonical' => '/thanks',
            'robots' => 'noindex,follow',
        ]);
    }

    public static function submitLead(): void
    {
        Csrf::requireValid();

        $ip = client_ip();
        if (!rate_limit('lead:' . $ip, 8, 600)) {
            self::leadError('Too many requests. Please call us directly or try again shortly.');
            return;
        }

        // Honeypot
        $honeypot = trim((string)($_POST['company_website'] ?? ''));
        if ($honeypot !== '') {
            self::leadSuccess(); // silently accept
            return;
        }

        $fullName = sanitize_text($_POST['full_name'] ?? '', 120);
        $phone = sanitize_text($_POST['phone'] ?? '', 40);
        $email = sanitize_text($_POST['email'] ?? '', 160);
        $treatmentSlug = sanitize_text($_POST['treatment_slug'] ?? '', 120);
        $preferredWindow = sanitize_text($_POST['preferred_window'] ?? '', 60);
        $message = sanitize_text($_POST['message'] ?? '', 1000);
        $sourcePage = sanitize_text($_POST['source_page'] ?? ($_SERVER['HTTP_REFERER'] ?? '/'), 300);
        $utmSource = sanitize_text($_POST['utm_source'] ?? '', 100);
        $utmMedium = sanitize_text($_POST['utm_medium'] ?? '', 100);
        $utmCampaign = sanitize_text($_POST['utm_campaign'] ?? '', 100);
        $priority = (($_POST['priority'] ?? '') === 'high') ? 'high' : 'normal';
        $formType = sanitize_text($_POST['form_type'] ?? 'callback', 40);

        $errors = [];
        if ($fullName === '' || mb_strlen($fullName) < 2) $errors[] = 'Please enter your full name.';
        if (!is_valid_mobile($phone)) $errors[] = 'Please enter a valid mobile number.';
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
        $allowedWindows = ['', 'Morning', 'Afternoon', 'ASAP', 'Anytime'];
        if (!in_array($preferredWindow, $allowedWindows, true)) $preferredWindow = 'Anytime';
        if ($treatmentSlug !== '') {
            $chk = Database::pdo()->prepare('SELECT slug FROM treatments WHERE slug = ? LIMIT 1');
            $chk->execute([$treatmentSlug]);
            if (!$chk->fetch()) $treatmentSlug = '';
        }

        // Turnstile verification (optional if not configured)
        $turnstileSecret = app_setting('turnstile_secret');
        if ($turnstileSecret !== '') {
            $token = (string)($_POST['cf-turnstile-response'] ?? '');
            if ($token === '' || !self::verifyTurnstile($token, $turnstileSecret, $ip)) {
                $errors[] = 'Security check failed. Please try again.';
            }
        }

        if ($errors) {
            self::leadError(implode(' ', $errors));
            return;
        }

        if ($formType === 'emergency') $priority = 'high';

        $stmt = Database::pdo()->prepare('INSERT INTO leads (full_name, phone, email, treatment_slug, preferred_window, priority, status, source_page, utm_source, utm_medium, utm_campaign, message) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)');
        $stmt->execute([
            $fullName,
            $phone,
            $email ?: null,
            $treatmentSlug ?: null,
            $preferredWindow ?: null,
            $priority,
            'New',
            $sourcePage ?: null,
            $utmSource ?: null,
            $utmMedium ?: null,
            $utmCampaign ?: null,
            $message ?: null,
        ]);
        $leadId = (int) Database::pdo()->lastInsertId();
        $act = Database::pdo()->prepare('INSERT INTO lead_activities (lead_id, user_id, type, content) VALUES (?, NULL, ?, ?)');
        $act->execute([$leadId, 'note', 'Lead submitted via website (' . $formType . ').']);

        self::notifyReception($leadId, $fullName, $phone, $priority, $treatmentSlug);
        self::leadSuccess();
    }

    private static function verifyTurnstile(string $token, string $secret, string $ip): bool
    {
        $payload = http_build_query([
            'secret' => $secret,
            'response' => $token,
            'remoteip' => $ip,
        ]);
        $ctx = stream_context_create(['http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
            'content' => $payload,
            'timeout' => 5,
        ]]);
        $res = @file_get_contents('https://challenges.cloudflare.com/turnstile/v0/siteverify', false, $ctx);
        if (!$res) return false;
        $json = json_decode($res, true);
        return is_array($json) && !empty($json['success']);
    }

    private static function notifyReception(int $leadId, string $name, string $phone, string $priority, string $treatment): void
    {
        $settings = clinic();
        $to = app_setting('notify_email') ?: (string)($settings['email'] ?? '');
        if ($to === '') return;
        $subject = ($priority === 'high' ? '[HIGH PRIORITY] ' : '') . 'New dental lead #' . $leadId;
        $body = "New lead received\n\nName: {$name}\nPhone: {$phone}\nPriority: {$priority}\nTreatment: {$treatment}\n\nLog in to the admin panel to follow up.";
        @mail($to, $subject, $body, "Content-Type: text/plain; charset=UTF-8\r\n");
    }

    private static function leadError(string $message): void
    {
        if (is_hx()) {
            http_response_code(422);
            header('Content-Type: text/html; charset=utf-8');
            echo View::partial('public/partials/lead_form.php', [
                'settings' => clinic(),
                'error' => $message,
                'formType' => sanitize_text((string)($_POST['form_type'] ?? 'callback'), 40),
                'defaultTreatment' => sanitize_text((string)($_POST['treatment_slug'] ?? ''), 120),
                'priority' => (($_POST['priority'] ?? '') === 'high') ? 'high' : 'normal',
                'compact' => (($_POST['form_type'] ?? '') === 'drawer'),
                'btnText' => 'Request a callback',
            ]);
            return;
        }
        flash('error', $message);
        redirect('/contact');
    }

    private static function leadSuccess(): void
    {
        if (is_hx()) {
            header('Content-Type: text/html; charset=utf-8');
            echo View::partial('public/partials/lead_success.php', ['settings' => clinic()]);
            return;
        }
        redirect('/thanks');
    }
}
