<?php
declare(strict_types=1);

final class BookingController
{
    private const TZ = 'Australia/Melbourne';
    public const MAX_DAYS_AHEAD = 60;
    private const SLOT_MINUTES = 30;

    public static function form(): void
    {
        $settings = clinic();
        $treatments = public_rows('treatments_all', "SELECT * FROM treatments WHERE is_published = 1 ORDER BY sort_order, title");
        $practitioners = public_rows('practitioners_all', "SELECT * FROM practitioners WHERE is_active = 1 ORDER BY sort_order, name");
        $defaultDate = self::nextOpenDate();
        $slots = self::availableSlots($defaultDate);
        echo View::render('public/book.php', compact('settings', 'treatments', 'practitioners', 'defaultDate', 'slots') + [
            'pageTitle' => 'Book an Appointment | ' . $settings['name'],
            'metaDesc' => 'Book a dental appointment online at ' . $settings['name'] . ' in ' . $settings['suburb'] . '. Choose your treatment, preferred day and time.',
            'canonical' => '/book',
        ]);
    }

    public static function slots(): void
    {
        $date = sanitize_text((string)($_GET['date'] ?? ''), 10);
        header('Content-Type: text/html; charset=utf-8');
        if (!self::validDate($date)) {
            echo '<p class="text-sm text-muted py-3">Please choose a date within the next ' . self::MAX_DAYS_AHEAD . ' days.</p>';
            return;
        }
        $slots = self::availableSlots($date);
        echo View::partial('public/partials/booking_slots.php', ['slots' => $slots, 'date' => $date]);
    }

    public static function submit(): void
    {
        Csrf::requireValid();
        if (!rate_limit('booking:' . client_ip(), 10, 600)) {
            flash('error', 'Too many booking attempts. Please call the clinic or try again shortly.');
            redirect('/book');
        }
        if (trim((string)($_POST['company_website'] ?? '')) !== '') {
            redirect('/book');
        }

        $fullName = sanitize_text($_POST['full_name'] ?? '', 120);
        $phone = sanitize_text($_POST['phone'] ?? '', 40);
        $email = sanitize_text($_POST['email'] ?? '', 160);
        $date = sanitize_text($_POST['preferred_date'] ?? '', 10);
        $time = sanitize_text($_POST['preferred_time'] ?? '', 5);
        $treatmentSlug = sanitize_text($_POST['treatment_slug'] ?? '', 120);
        $practitionerId = ($_POST['practitioner_id'] ?? '') !== '' ? (int)$_POST['practitioner_id'] : null;
        $notes = sanitize_text($_POST['notes'] ?? '', 800);

        $errors = [];
        if (mb_strlen($fullName) < 2) $errors[] = 'Please enter your full name.';
        if (!is_valid_mobile($phone)) $errors[] = 'Please enter a valid mobile number.';
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
        if (!self::validDate($date)) $errors[] = 'Please choose a valid weekday within the next ' . self::MAX_DAYS_AHEAD . ' days.';
        if (!in_array($time, self::availableSlots($date), true)) $errors[] = 'That time is no longer available. Please choose another slot.';
        if ($treatmentSlug !== '') {
            $chk = Database::pdo()->prepare('SELECT slug FROM treatments WHERE slug=? AND is_published=1 LIMIT 1');
            $chk->execute([$treatmentSlug]);
            if (!$chk->fetch()) $treatmentSlug = '';
        } else {
            $treatmentSlug = '';
        }
        if ($practitionerId) {
            $chk = Database::pdo()->prepare('SELECT id FROM practitioners WHERE id=? AND is_active=1 LIMIT 1');
            $chk->execute([$practitionerId]);
            if (!$chk->fetch()) $practitionerId = null;
        }

        $turnstileSecret = $GLOBALS['config']['turnstile_secret'] ?? '';
        if ($turnstileSecret !== '') {
            $payload = http_build_query([
                'secret' => $turnstileSecret,
                'response' => (string)($_POST['cf-turnstile-response'] ?? ''),
                'remoteip' => client_ip(),
            ]);
            $ctx = stream_context_create(['http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
                'content' => $payload,
                'timeout' => 5,
            ]]);
            $res = @file_get_contents('https://challenges.cloudflare.com/turnstile/v0/siteverify', false, $ctx);
            $json = $res ? json_decode($res, true) : null;
            if (!is_array($json) || empty($json['success'])) $errors[] = 'Security check failed. Please try again.';
        }

        if ($errors) {
            flash('error', implode(' ', $errors));
            set_old($_POST);
            redirect('/book');
        }
        clear_old();

        $pdo = Database::pdo();
        $priority = ($treatmentSlug === 'emergency-dental') ? 'high' : 'normal';
        $pdo->prepare('INSERT INTO leads (full_name, phone, email, treatment_slug, preferred_window, priority, status, source_page, utm_source, utm_medium, utm_campaign, message) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)')
            ->execute([
                $fullName, $phone, $email ?: null, $treatmentSlug ?: null, $time . ' on ' . $date,
                $priority, 'Booked', '/book',
                sanitize_text($_POST['utm_source'] ?? '', 100) ?: null,
                sanitize_text($_POST['utm_medium'] ?? '', 100) ?: null,
                sanitize_text($_POST['utm_campaign'] ?? '', 100) ?: null,
                $notes ?: null,
            ]);
        $leadId = (int)$pdo->lastInsertId();

        try {
            $pdo->prepare('INSERT INTO appointments (lead_id, full_name, phone, email, treatment_slug, practitioner_id, preferred_date, preferred_time, status, notes, source_page) VALUES (?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([$leadId, $fullName, $phone, $email ?: null, $treatmentSlug ?: null, $practitionerId, $date, $time, 'Pending', $notes ?: null, '/book']);
        } catch (PDOException $e) {
            // Slot was taken simultaneously
            $pdo->prepare('DELETE FROM leads WHERE id=?')->execute([$leadId]);
            flash('error', 'That time was just booked. Please choose another slot.');
            set_old($_POST);
            redirect('/book');
        }
        $apptId = (int)$pdo->lastInsertId();

        $pdo->prepare('INSERT INTO lead_activities (lead_id, user_id, type, content) VALUES (?, NULL, ?, ?)')
            ->execute([$leadId, 'note', "Online appointment booked for " . $date . " at " . $time . " AEST/AEDT (reference #" . $apptId . ")."]);

        self::notifyReception($apptId, $fullName, $phone, $date, $time, $treatmentSlug);
        redirect('/book/confirmed/' . $apptId);
    }

    public static function confirmed(int $id): void
    {
        $settings = clinic();
        $stmt = Database::pdo()->prepare('SELECT a.*, t.title AS treatment_title, p.name AS practitioner_name FROM appointments a LEFT JOIN treatments t ON t.slug=a.treatment_slug LEFT JOIN practitioners p ON p.id=a.practitioner_id WHERE a.id=? LIMIT 1');
        $stmt->execute([$id]);
        $booking = $stmt->fetch();
        if (!$booking) { http_response_code(404); echo View::render('public/404.php', ['pageTitle' => 'Booking not found', 'settings' => $settings]); return; }
        echo View::render('public/booking_confirmed.php', compact('settings', 'booking') + [
            'pageTitle' => 'Appointment Request Received | ' . $settings['name'],
            'metaDesc' => 'Your appointment request with ' . $settings['name'] . ' has been received.',
            'canonical' => '/book/confirmed/' . $id,
        ]);
    }

    public static function ics(int $id): void
    {
        $stmt = Database::pdo()->prepare('SELECT a.*, t.title AS treatment_title FROM appointments a LEFT JOIN treatments t ON t.slug=a.treatment_slug WHERE a.id=? LIMIT 1');
        $stmt->execute([$id]);
        $b = $stmt->fetch();
        if (!$b) { http_response_code(404); exit; }
        $start = new DateTimeImmutable($b['preferred_date'] . ' ' . $b['preferred_time'], new DateTimeZone(self::TZ));
        $end = $start->modify('+30 minutes');
        $fmt = fn(DateTimeImmutable $d): string => $d->setTimezone(new DateTimeZone('UTC'))->format('Ymd\THis\Z');
        $settings = clinic();
        $lines = [
            'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//' . $settings['name'] . '//Booking//EN', 'CALSCALE:GREGORIAN',
            'BEGIN:VEVENT',
            'UID:booking-' . $id . '@' . parse_url($GLOBALS['config']['app_url'], PHP_URL_HOST),
            'DTSTAMP:' . $fmt(new DateTimeImmutable('now')),
            'DTSTART:' . $fmt($start),
            'DTEND:' . $fmt($end),
            'SUMMARY:' . self::icsEscape(($b['treatment_title'] ?: 'Dental') . ' Appointment - ' . $settings['name']),
            'LOCATION:' . self::icsEscape($settings['address_line'] . ', ' . $settings['suburb'] . ' ' . $settings['state'] . ' ' . $settings['postcode']),
            'DESCRIPTION:' . self::icsEscape('Booking reference #' . $id . '. Please confirm with the clinic on ' . $settings['phone'] . '.'),
            'END:VEVENT', 'END:VCALENDAR',
        ];
        header('Content-Type: text/calendar; charset=UTF-8');
        header('Content-Disposition: attachment; filename="appointment-' . $id . '.ics"');
        echo implode("\r\n", $lines) . "\r\n";
        exit;
    }

    private static function icsEscape(string $s): string
    {
        return str_replace(['\\', ';', ',', "\n"], ['\\\\', '\\;', '\\,', '\\n'], $s);
    }

    private static function notifyReception(int $id, string $name, string $phone, string $date, string $time, string $treatment): void
    {
        $to = $GLOBALS['config']['mail_to'] ?? '';
        if ($to === '') return;
        $subject = 'New online appointment request #' . $id;
        $body = "Name: {$name}\nPhone: {$phone}\nDate: {$date}\nTime: {$time} (Melbourne time)\nTreatment: {$treatment}\n\nReview in Admin > Appointments.";
        @mail($to, $subject, $body, "Content-Type: text/plain; charset=UTF-8\r\n");
    }

    public static function validDate(string $date): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) return false;
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date, new DateTimeZone(self::TZ));
        if (!$d || $d->format('Y-m-d') !== $date) return false;
        $today = new DateTimeImmutable('today', new DateTimeZone(self::TZ));
        $diff = (int)$today->diff($d)->days;
        if ($d < $today || $diff > self::MAX_DAYS_AHEAD) return false;
        return $d->format('N') !== '7'; // closed Sundays
    }

    public static function nextOpenDate(): string
    {
        $d = new DateTimeImmutable('+1 day', new DateTimeZone(self::TZ));
        for ($i = 0; $i < 7; $i++) {
            $candidate = $d->modify("+{$i} days");
            if (self::availableSlots($candidate->format('Y-m-d'))) return $candidate->format('Y-m-d');
        }
        return $d->format('Y-m-d');
    }

    /** @return array<int,string> */
    public static function availableSlots(string $date): array
    {
        if (!self::validDate($date)) return [];
        $d = new DateTimeImmutable($date, new DateTimeZone(self::TZ));
        $day = $d->format('l');
        $hours = json_decode((string)(clinic()['hours_json'] ?? '{}'), true) ?: [];
        $raw = (string)($hours[$day] ?? '');
        if (!preg_match('/(\d{1,2})(?::(\d{2}))?\s*(am|pm)\s*[-–—]\s*(\d{1,2})(?::(\d{2}))?\s*(am|pm)/iu', $raw, $m)) return [];
        $to24 = function (string $h, string $min, string $ampm): int {
            $h = (int)$h % 12;
            if (strtolower($ampm) === 'pm') $h += 12;
            return $h * 60 + (int)($min ?: '0');
        };
        $open = $to24($m[1], $m[2] ?? '', $m[3]);
        $close = $to24($m[4], $m[5] ?? '', $m[6]);
        if ($close <= $open) return [];

        $now = new DateTimeImmutable('now', new DateTimeZone(self::TZ));
        $stmt = Database::pdo()->prepare("SELECT preferred_time FROM appointments WHERE preferred_date=? AND status != 'Cancelled'");
        $stmt->execute([$date]);
        $taken = array_column($stmt->fetchAll(), 'preferred_time');

        $slots = [];
        for ($t = $open + self::SLOT_MINUTES; $t + self::SLOT_MINUTES <= $close; $t += self::SLOT_MINUTES) {
            $label = sprintf('%02d:%02d', intdiv($t, 60), $t % 60);
            if ($d->format('Y-m-d') === $now->format('Y-m-d') && $t <= (int)$now->format('H') * 60 + (int)$now->format('i') + 60) continue;
            if (in_array($label, $taken, true)) continue;
            $slots[] = $label;
        }
        return $slots;
    }
}
