<?php
declare(strict_types=1);

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function request_path(): string
{
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $path = parse_url($uri, PHP_URL_PATH) ?: '/';
    return rtrim($path, '/') ?: '/';
}

function request_method(): string
{
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
}

function is_post(): bool
{
    return request_method() === 'POST';
}

function input(string $key, mixed $default = ''): mixed
{
    return $_POST[$key] ?? $_GET[$key] ?? $default;
}

function old(string $key, string $default = ''): string
{
    return e((string) ($_SESSION['_old'][$key] ?? $default));
}

function set_old(array $data): void
{
    $_SESSION['_old'] = $data;
}

function clear_old(): void
{
    unset($_SESSION['_old']);
}

function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

function flashes(): array
{
    $f = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $f;
}

function setting(string $key, mixed $default = null): mixed
{
    return clinic()[$key] ?? $default;
}

function clinic(): array
{
    static $settings = null;
    if ($settings === null) {
        $settings = Cache::remember('clinic_settings', fn() =>
            Database::pdo()->query('SELECT * FROM clinic_settings WHERE id = 1')->fetch() ?: []
        );
    }
    return $settings;
}

/** Cached read for public content queries; Cache::flush() invalidates on CMS writes. */
function public_rows(string $key, string $sql, array $params = []): array
{
    return Cache::remember($key, function () use ($sql, $params) {
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    });
}

/** Format an indicative "from" price using the configured currency symbol. */
function format_inr(int|float|string|null $amount): string
{
    if ($amount === null || $amount === '' || (int)$amount <= 0) return '';
    return site_setting('currency_symbol', '₹') . number_format((int)$amount);
}

/** Full clinic address derived from clinic_settings. */
function clinic_address(?array $settings = null): string
{
    $s = $settings ?? clinic();
    $locality = trim(trim((string)($s['suburb'] ?? '')) . ' ' . trim((string)($s['state'] ?? '')) . ' ' . trim((string)($s['postcode'] ?? '')));
    return trim(implode(', ', array_filter([
        trim((string)($s['address_line'] ?? '')),
        $locality,
    ], static fn(string $part): bool => $part !== '')));
}

/**
 * Map links derived from the configured clinic address so the contact map,
 * "Open in Google Maps" link and platform-aware mobile navigation stay in sync.
 *
 * @return array{query:string,embed:string,google:string,directions:string,android:string,ios:string}
 */
function clinic_map_url(?array $settings = null): array
{
    $s = $settings ?? clinic();
    $lat = trim(site_setting('geo_latitude'));
    $lng = trim(site_setting('geo_longitude'));
    $hasCoords = is_numeric($lat) && is_numeric($lng) && $lat !== '' && $lng !== '';
    $destination = $hasCoords ? ($lat . ',' . $lng) : clinic_address($s);
    $encoded = rawurlencode($destination);
    $label = rawurlencode((string)($s['name'] ?? 'Clinic'));
    $geoQuery = str_replace('%2C', ',', $encoded);
    $customEmbed = trim(site_setting('map_embed_url'));
    return [
        'query' => $encoded,
        'embed' => $customEmbed !== '' ? $customEmbed : 'https://maps.google.com/maps?q=' . $encoded . '&output=embed',
        'google' => !empty($s['map_url']) ? (string)$s['map_url'] : 'https://www.google.com/maps/search/?api=1&query=' . $encoded,
        'directions' => 'https://www.google.com/maps/dir/?api=1&destination=' . $encoded,
        'android' => $hasCoords
            ? 'geo:' . $lat . ',' . $lng . '?q=' . $lat . ',' . $lng . '(' . $label . ')'
            : 'geo:0,0?q=' . $geoQuery . '(' . $label . ')',
        'ios' => 'https://maps.apple.com/?daddr=' . $encoded . '&dirflg=d',
    ];
}

function now_iso(): string
{
    return gmdate('Y-m-d H:i:s');
}

function fmt_date(?string $iso): string
{
    if (!$iso) return '—';
    $t = strtotime($iso);
    if (!$t) return e($iso);
    return date('j M Y, g:ia', $t);
}

function fmt_phone_display(string $phone): string
{
    return e($phone);
}

function clean_phone(string $phone): string
{
    return preg_replace('/[^\d+]/', '', $phone) ?? $phone;
}

function is_valid_mobile(string $phone): bool
{
    $phone = trim($phone);
    $digits = preg_replace('/\D/', '', $phone) ?? '';
    // Indian mobiles: 9/8/7/6xxxxxxxx or +91 9/8/7/6xxxxxxxx
    if (preg_match('/^[6-9]\d{9}$/', $digits) || preg_match('/^91[6-9]\d{9}$/', $digits)) return true;
    // International mobile numbers with country code (e.g. +1 415 555 2671)
    if (str_starts_with($phone, '+') && strlen($digits) >= 8 && strlen($digits) <= 15) return true;
    return false;
}

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    return trim($text, '-') ?: 'item';
}

function markdown_to_html(string $md): string
{
    // Minimal safe markdown renderer (headings, lists, paragraphs, bold/italic, links)
    $md = str_replace(["\r\n", "\r"], "\n", trim($md));
    if ($md === '') return '';
    $lines = explode("\n", $md);
    $html = '';
    $inList = false;
    $para = [];

    $flushPara = function () use (&$para, &$html) {
        if ($para) {
            $text = inline_md(implode(' ', $para));
            $html .= '<p>' . $text . "</p>\n";
            $para = [];
        }
    };
    $closeList = function () use (&$inList, &$html) {
        if ($inList) {
            $html .= "</ul>\n";
            $inList = false;
        }
    };

    foreach ($lines as $line) {
        $lineTrim = trim($line);
        if ($lineTrim === '') {
            $flushPara();
            $closeList();
            continue;
        }
        if (preg_match('/^(#{1,3})\s+(.*)$/', $lineTrim, $m)) {
            $flushPara();
            $closeList();
            $level = strlen($m[1]) + 1; // h2-h4
            $level = min(4, max(2, $level));
            $html .= '<h' . $level . '>' . inline_md($m[2]) . '</h' . $level . ">\n";
            continue;
        }
        if (preg_match('/^[-*]\s+(.*)$/', $lineTrim, $m)) {
            $flushPara();
            if (!$inList) {
                $html .= "<ul>\n";
                $inList = true;
            }
            $html .= '<li>' . inline_md($m[1]) . "</li>\n";
            continue;
        }
        $closeList();
        $para[] = $lineTrim;
    }
    $flushPara();
    $closeList();
    return $html;
}

function inline_md(string $text): string
{
    $text = e($text);
    // bold
    $text = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $text) ?? $text;
    // italic
    $text = preg_replace('/\*(.+?)\*/s', '<em>$1</em>', $text) ?? $text;
    // links [text](url)
    $text = preg_replace_callback('/\[([^\]]+)\]\(([^)]+)\)/', function ($m) {
        $url = $m[2];
        if (!preg_match('#^https?://|^/|^mailto:|^tel:#', $url)) {
            $url = '#';
        }
        return '<a href="' . e($url) . '" rel="noopener">' . $m[1] . '</a>';
    }, $text) ?? $text;
    return $text;
}

function excerpt(string $text, int $len = 140): string
{
    $text = trim(strip_tags($text));
    if (mb_strlen($text) <= $len) return $text;
    return rtrim(mb_substr($text, 0, $len - 1)) . '…';
}

function current_url(): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    return $scheme . '://' . $host . $uri;
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function rate_limit(string $key, int $max, int $windowSeconds): bool
{
    $pdo = Database::pdo();
    $now = time();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT key, hits, window_start FROM rate_limits WHERE key = ?');
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        if (!$row) {
            $ins = $pdo->prepare('INSERT INTO rate_limits (key, hits, window_start) VALUES (?, 1, ?)');
            $ins->execute([$key, gmdate('Y-m-d H:i:s', $now)]);
            $pdo->commit();
            return true;
        }
        $start = strtotime($row['window_start'] . ' UTC') ?: $now;
        if (($now - $start) > $windowSeconds) {
            $upd = $pdo->prepare('UPDATE rate_limits SET hits = 1, window_start = ? WHERE key = ?');
            $upd->execute([gmdate('Y-m-d H:i:s', $now), $key]);
            $pdo->commit();
            return true;
        }
        if ((int)$row['hits'] >= $max) {
            $pdo->commit();
            return false;
        }
        $upd = $pdo->prepare('UPDATE rate_limits SET hits = hits + 1 WHERE key = ?');
        $upd->execute([$key]);
        $pdo->commit();
        return true;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        return true; // fail open for availability
    }
}

function audit(string $action, string $entityType = '', ?int $entityId = null, array $meta = []): void
{
    $userId = Auth::id();
    $stmt = Database::pdo()->prepare('INSERT INTO audit_logs (user_id, action, entity_type, entity_id, meta_json) VALUES (?,?,?,?,?)');
    $stmt->execute([$userId, $action, $entityType, $entityId, json_encode($meta, JSON_UNESCAPED_SLASHES)]);
}

function is_hx(): bool
{
    return strtolower($_SERVER['HTTP_HX_REQUEST'] ?? '') === 'true';
}

function sanitize_text(?string $v, int $max = 500): string
{
    $v = trim((string)$v);
    if (mb_strlen($v) > $max) $v = mb_substr($v, 0, $max);
    return $v;
}

/** Responsive <picture> with AVIF/WebP srcset and JPEG fallback. */
function picture(string $name, string $alt, int $width, int $height, string $class = '', bool $eager = false, string $sizes = '(max-width: 640px) 100vw, 50vw'): string
{
    $base = '/assets/img/clinic/' . e($name) . '-';
    $small = (int) ($width / 2);
    $srcset = function (string $ext) use ($base, $small, $width, $height): string {
        $h1 = (int) ($height / 2);
        return $base . $small . '.' . $ext . ' ' . $small . 'w, ' . $base . $width . '.' . $ext . ' ' . $width . 'w';
    };
    $loading = $eager ? 'eager' : 'lazy';
    $fetch = $eager ? ' fetchpriority="high"' : '';
    $cls = $class !== '' ? ' class="' . e($class) . '"' : '';
    return '<picture>'
        . '<source type="image/avif" srcset="' . $srcset('avif') . '" sizes="' . e($sizes) . '">'
        . '<source type="image/webp" srcset="' . $srcset('webp') . '" sizes="' . e($sizes) . '">'
        . '<img src="' . $base . $width . '.jpg" srcset="' . $srcset('jpg') . '" sizes="' . e($sizes) . '"'
        . ' width="' . $width . '" height="' . $height . '" alt="' . e($alt) . '"'
        . ' loading="' . $loading . '" decoding="async"' . $fetch . $cls . '>'
        . '</picture>';
}

/** Decorative full-bleed background photo layer with gradient overlay and multi-plane parallax. */
function bg_photo(string $name, string $tone = 'light', bool $eager = false, float $speed = 0.32): string
{
    $tone = in_array($tone, ['light', 'dark', 'soft'], true) ? $tone : 'light';
    $speed = max(0.08, min(0.50, $speed));
    $atmoSpeed = min(0.65, $speed * 1.7);
    return '<div class="bg-photo-layer bg-photo-' . $tone . '" aria-hidden="true"'
        . ' data-parallax="' . number_format($speed, 2, '.', '') . '">'
        . picture($name, '', 1600, 900, 'w-full h-full object-cover', $eager, '100vw')
        . '</div>'
        . '<div class="parallax-atmosphere atmo-' . $tone . '" aria-hidden="true"'
        . ' data-parallax="' . number_format($atmoSpeed, 2, '.', '') . '">'
        . '<span class="atmo-orb atmo-orb-a"></span>'
        . '<span class="atmo-orb atmo-orb-b"></span>'
        . '<span class="atmo-ray"></span>'
        . '</div>';
}

/** Map a treatment slug to its curated clinic photograph. */
function treatment_image(string $slug): array
{
    $map = [
        'dental-implants' => ['implants', 'Dental implants'],
        'porcelain-veneers' => ['veneers', 'Cosmetic dentist discussing veneer options'],
        'invisalign' => ['invisalign', 'Clear aligner assessment'],
        'emergency-dental' => ['emergency', 'Urgent dental care examination'],
        'teeth-whitening' => ['whitening', 'In-chair professional teeth whitening treatment'],
        'childrens-dentistry' => ['children', 'Child receiving gentle dental care'],
    ];
    return $map[$slug] ?? ['clinic', 'Modern dental treatment room'];
}

