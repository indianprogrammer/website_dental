<?php
declare(strict_types=1);

final class AdminSiteController
{
    /* ------------------------------------------------------------------ Site content */

    public static function content(): void
    {
        Auth::requireLogin();
        $values = site_content();
        $groups = content_groups();
        echo View::render('admin/content.php', compact('values', 'groups') + ['pageTitle' => 'Site content']);
    }

    public static function saveContent(): void
    {
        Auth::requireLogin();
        Csrf::requireValid();
        $defs = content_defaults();
        $input = is_array($_POST['content'] ?? null) ? $_POST['content'] : [];
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('INSERT INTO site_content (key, value, updated_at) VALUES (?, ?, datetime(\'now\')) ON CONFLICT(key) DO UPDATE SET value=excluded.value, updated_at=excluded.updated_at');
        $saved = 0;
        foreach ($input as $key => $raw) {
            if (!isset($defs[$key])) continue;
            $type = $defs[$key][1];
            $max = in_array($type, ['markdown','textarea','lines'], true) ? 12000 : ($type === 'html' ? 500 : 400);
            $val = $type === 'html' ? self::cleanHtml((string)$raw, $max) : sanitize_text((string)$raw, $max);
            if ($type === 'text') $val = preg_replace('/\s+/u', ' ', $val) ?? $val;
            $stmt->execute([(string)$key, $val]);
            $saved++;
        }
        Cache::flush();
        audit('content_updated', 'site_content', null, ['fields' => $saved]);
        flash('success', 'Site content saved.');
        redirect('/admin/content');
    }

    public static function resetContent(): void
    {
        Auth::requireRole('owner');
        Csrf::requireValid();
        $group = sanitize_text((string)($_POST['group'] ?? ''), 80);
        $groups = content_groups();
        $keys = isset($groups[$group]) ? $groups[$group] : array_keys(content_defaults());
        $stmt = Database::pdo()->prepare('INSERT INTO site_content (key, value, updated_at) VALUES (?, ?, datetime(\'now\')) ON CONFLICT(key) DO UPDATE SET value=excluded.value, updated_at=excluded.updated_at');
        foreach ($keys as $key) {
            $stmt->execute([$key, content_defaults()[$key][2]]);
        }
        Cache::flush();
        audit('content_reset', 'site_content', null, ['group' => $group ?: 'all']);
        flash('success', 'Content reset to defaults.');
        redirect('/admin/content');
    }

    private static function cleanHtml(string $raw, int $max): string
    {
        $raw = mb_substr(trim($raw), 0, $max);
        $raw = strip_tags($raw, '<br><em><strong><a>');
        $openStack = [];
        $raw = preg_replace_callback('/<a\b[^>]*>|<\/a>/i', function (array $m) use (&$openStack): string {
            if (str_starts_with(strtolower($m[0]), '</')) {
                return array_pop($openStack) ? '</a>' : '';
            }
            $href = '';
            if (preg_match('/href\s*=\s*["\']([^"\']+)["\']/i', $m[0], $h)) $href = trim($h[1]);
            $ok = (bool)preg_match('#^(/|https?://|mailto:|tel:)#i', $href);
            $openStack[] = $ok;
            return $ok ? '<a href="' . e($href) . '">' : '';
        }, $raw) ?? $raw;
        while ($openStack) {
            if (array_pop($openStack)) $raw .= '</a>';
        }
        return $raw;
    }

    /* ------------------------------------------------------------------ SEO settings */

    public static function seo(): void
    {
        Auth::requireRole('owner');
        $settings = site_settings();
        $pages = all_page_seo();
        $checks = seo_checks();
        echo View::render('admin/seo.php', compact('settings', 'pages', 'checks') + ['pageTitle' => 'SEO & metadata']);
    }

    public static function saveSeo(): void
    {
        Auth::requireRole('owner');
        Csrf::requireValid();
        $input = is_array($_POST['site'] ?? null) ? $_POST['site'] : [];
        $defaults = site_setting_defaults();
        $stmt = Database::pdo()->prepare('INSERT INTO site_settings (key, value, updated_at) VALUES (?, ?, datetime(\'now\')) ON CONFLICT(key) DO UPDATE SET value=excluded.value, updated_at=excluded.updated_at');
        $saved = 0;
        $checkboxKeys = ['robots_index','robots_sitemap','sitemap_enabled','canonical_enabled','schema_enabled','map_enabled','show_mobile_bar','show_callback_drawer','show_booking','show_staff_login','booking_closed_sunday'];
        foreach ($defaults as $key => $default) {
            // Unchecked checkboxes are omitted by browsers; treat absence as 0.
            if (!array_key_exists($key, $input)) {
                if (!in_array($key, $checkboxKeys, true)) continue;
                $input[$key] = '0';
            }
            $raw = $input[$key];
            if (in_array($key, ['robots_index','robots_sitemap','sitemap_enabled','canonical_enabled','schema_enabled','map_enabled','show_mobile_bar','show_callback_drawer','show_booking','show_staff_login','booking_closed_sunday'], true)) {
                $val = !empty($raw) ? '1' : '0';
            } elseif ($key === 'head_scripts' || $key === 'body_scripts') {
                $val = mb_substr(trim((string)$raw), 0, 20000); // owner-trusted raw HTML
            } elseif ($key === 'robots_extra') {
                $val = sanitize_text((string)$raw, 4000);
            } elseif ($key === 'sitemap_changefreq') {
                $val = in_array((string)$raw, ['always','hourly','daily','weekly','monthly','yearly','never'], true) ? (string)$raw : 'weekly';
            } elseif ($key === 'schema_type') {
                $val = in_array((string)$raw, ['Dentist','MedicalBusiness','LocalBusiness'], true) ? (string)$raw : 'Dentist';
            } elseif ($key === 'twitter_card') {
                $val = in_array((string)$raw, ['summary_large_image','summary'], true) ? (string)$raw : 'summary_large_image';
            } elseif ($key === 'site_url') {
                $val = rtrim(sanitize_text((string)$raw, 200), '/');
                if ($val !== '' && !preg_match('#^https?://#i', $val)) $val = 'https://' . $val;
            } else {
                $val = sanitize_text((string)$raw, 500);
            }
            $stmt->execute([$key, $val]);
            $saved++;
        }
        Cache::flush();
        audit('seo_settings_updated', 'site_settings', null, ['fields' => $saved]);
        flash('success', 'SEO settings saved.');
        redirect('/admin/seo');
    }

    public static function savePageSeo(): void
    {
        Auth::requireRole('owner');
        Csrf::requireValid();
        $stmt = Database::pdo()->prepare('INSERT INTO page_seo (route, meta_title, meta_desc, og_image, robots, canonical, updated_at) VALUES (?,?,?,?,?,?,datetime(\'now\')) ON CONFLICT(route) DO UPDATE SET meta_title=excluded.meta_title, meta_desc=excluded.meta_desc, og_image=excluded.og_image, robots=excluded.robots, canonical=excluded.canonical, updated_at=excluded.updated_at');
        $saveRow = function (string $route, array $row) use ($stmt): void {
            $robots = sanitize_text((string)($row['robots'] ?? ''), 60);
            if (!in_array($robots, ['', 'index,follow', 'index,nofollow', 'noindex,follow', 'noindex,nofollow'], true)) $robots = '';
            $stmt->execute([
                $route,
                sanitize_text((string)($row['meta_title'] ?? ''), 160),
                sanitize_text((string)($row['meta_desc'] ?? ''), 320),
                sanitize_text((string)($row['og_image'] ?? ''), 300),
                $robots,
                sanitize_text((string)($row['canonical'] ?? ''), 300),
            ]);
        };

        if (is_array($_POST['pages'] ?? null)) {
            foreach ($_POST['pages'] as $row) {
                if (!is_array($row)) continue;
                $route = sanitize_text((string)($row['route'] ?? ''), 180);
                if ($route !== '' && str_starts_with($route, '/')) $saveRow($route, $row);
            }
            Cache::flush();
            audit('page_seo_updated', 'page_seo', null, ['bulk' => true]);
            flash('success', 'Per-page metadata saved.');
            redirect('/admin/seo');
        }

        $route = sanitize_text((string)($_POST['route'] ?? ''), 180);
        if ($route === '' || !str_starts_with($route, '/')) {
            flash('error', 'A valid page path starting with / is required.');
            redirect('/admin/seo');
        }
        $saveRow($route, $_POST);
        Cache::flush();
        audit('page_seo_updated', 'page_seo', null, ['route' => $route]);
        flash('success', 'Page SEO saved for ' . $route . '.');
        redirect('/admin/seo');
    }

    public static function deletePageSeo(): void
    {
        Auth::requireRole('owner');
        Csrf::requireValid();
        $routes = is_array($_POST['delete_routes'] ?? null) ? $_POST['delete_routes'] : [$_POST['route'] ?? ''];
        $defaults = page_seo_defaults();
        $stmt = Database::pdo()->prepare('DELETE FROM page_seo WHERE route=?');
        $count = 0;
        foreach ($routes as $raw) {
            $route = sanitize_text((string)$raw, 180);
            if ($route === '' || isset($defaults[$route])) continue;
            $stmt->execute([$route]);
            $count++;
        }
        Cache::flush();
        audit('page_seo_deleted', 'page_seo', null, ['count' => $count]);
        flash('success', 'Removed ' . $count . ' custom SEO override(s).');
        redirect('/admin/seo');
    }

    /* ------------------------------------------------------------------ Users & access */

    public static function users(): void
    {
        Auth::requireRole('owner');
        $users = Database::pdo()->query('SELECT id, name, email, role, active, last_login_at, created_at FROM users ORDER BY id')->fetchAll();
        echo View::render('admin/users.php', compact('users') + ['pageTitle' => 'Users & access']);
    }

    public static function saveUser(): void
    {
        Auth::requireRole('owner');
        Csrf::requireValid();
        $pdo = Database::pdo();
        $id = (int)($_POST['id'] ?? 0);
        $name = sanitize_text((string)($_POST['name'] ?? ''), 120);
        $email = strtolower(sanitize_text((string)($_POST['email'] ?? ''), 160));
        $role = ($_POST['role'] ?? '') === 'owner' ? 'owner' : 'reception';
        $active = !empty($_POST['active']) ? 1 : 0;
        $password = (string)($_POST['password'] ?? '');
        $back = '/admin/users';

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'A name and valid email address are required.');
            redirect($back);
        }
        $dup = $pdo->prepare('SELECT id FROM users WHERE email=? AND id != ?');
        $dup->execute([$email, $id]);
        if ($dup->fetch()) {
            flash('error', 'That email address is already in use.');
            redirect($back);
        }

        if ($id > 0) {
            $stmt = $pdo->prepare('SELECT * FROM users WHERE id=?');
            $stmt->execute([$id]);
            $current = $stmt->fetch();
            if (!$current) { flash('error', 'User not found.'); redirect($back); }
            if ((int)$current['id'] === Auth::id() && ($role !== 'owner' || !$active)) {
                flash('error', 'You cannot remove your own owner access.');
                redirect($back);
            }
            if ($current['role'] === 'owner' && ($role !== 'owner' || !$active)) {
                $owners = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='owner' AND active=1")->fetchColumn();
                if ($owners <= 1) {
                    flash('error', 'At least one active owner account must remain.');
                    redirect($back);
                }
            }
            if ($password !== '') {
                if (strlen($password) < 8) { flash('error', 'New password must be at least 8 characters.'); redirect($back); }
                $pdo->prepare('UPDATE users SET name=?, email=?, role=?, active=?, password_hash=? WHERE id=?')
                    ->execute([$name, $email, $role, $active, password_hash($password, PASSWORD_ARGON2ID), $id]);
            } else {
                $pdo->prepare('UPDATE users SET name=?, email=?, role=?, active=? WHERE id=?')
                    ->execute([$name, $email, $role, $active, $id]);
            }
            audit('user_updated', 'user', $id, ['role' => $role, 'active' => $active]);
            flash('success', 'User updated.');
        } else {
            if (strlen($password) < 8) { flash('error', 'Password must be at least 8 characters.'); redirect($back); }
            $pdo->prepare('INSERT INTO users (name, email, password_hash, role, active) VALUES (?,?,?,?,?)')
                ->execute([$name, $email, password_hash($password, PASSWORD_ARGON2ID), $role, $active]);
            audit('user_created', 'user', (int)$pdo->lastInsertId(), ['role' => $role]);
            flash('success', 'User created.');
        }
        redirect($back);
    }

    public static function deleteUser(int $id): void
    {
        Auth::requireRole('owner');
        Csrf::requireValid();
        if ($id === Auth::id()) {
            flash('error', 'You cannot delete your own account.');
            redirect('/admin/users');
        }
        $stmt = Database::pdo()->prepare('SELECT * FROM users WHERE id=?');
        $stmt->execute([$id]);
        $u = $stmt->fetch();
        if (!$u) { flash('error', 'User not found.'); redirect('/admin/users'); }
        if ($u['role'] === 'owner' && (int)$u['active'] === 1) {
            $owners = (int)Database::pdo()->query("SELECT COUNT(*) FROM users WHERE role='owner' AND active=1")->fetchColumn();
            if ($owners <= 1) { flash('error', 'At least one active owner must remain.'); redirect('/admin/users'); }
        }
        Database::pdo()->prepare('DELETE FROM users WHERE id=?')->execute([$id]);
        audit('user_deleted', 'user', $id);
        flash('success', 'User deleted.');
        redirect('/admin/users');
    }

    public static function changePassword(): void
    {
        Auth::requireLogin();
        Csrf::requireValid();
        $new = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');
        if (strlen($new) < 8 || $new !== $confirm) {
            flash('error', 'Password must be at least 8 characters and match the confirmation.');
            redirect('/admin/system');
        }
        Database::pdo()->prepare('UPDATE users SET password_hash=? WHERE id=?')
            ->execute([password_hash($new, PASSWORD_ARGON2ID), Auth::id()]);
        audit('password_changed', 'user', Auth::id());
        flash('success', 'Your password has been changed.');
        redirect('/admin/system');
    }

    /* ------------------------------------------------------------------ System tools */

    public static function system(): void
    {
        Auth::requireRole('owner');
        $checks = seo_checks();
        $auditLogs = Database::pdo()->query('SELECT a.*, u.name AS user_name FROM audit_logs a LEFT JOIN users u ON u.id=a.user_id ORDER BY a.id DESC LIMIT 60')->fetchAll();
        $backups = [];
        foreach (glob(DATA_PATH . '/backups/*') ?: [] as $f) {
            if (is_file($f)) $backups[] = ['name' => basename($f), 'size' => filesize($f), 'time' => filemtime($f)];
        }
        usort($backups, static fn($a, $b): int => $b['time'] <=> $a['time']);
        echo View::render('admin/system.php', compact('checks', 'auditLogs', 'backups') + ['pageTitle' => 'System tools']);
    }

    public static function flushCache(): void
    {
        Auth::requireRole('owner');
        Csrf::requireValid();
        Cache::flush();
        audit('cache_flushed');
        flash('success', 'Cache cleared.');
        redirect('/admin/system');
    }

    public static function createBackup(): void
    {
        Auth::requireRole('owner');
        Csrf::requireValid();
        $dir = DATA_PATH . '/backups';
        if (!is_dir($dir)) mkdir($dir, 0770, true);
        $file = $dir . '/manual-' . gmdate('Ymd-His') . '.sqlite';
        $safe = str_replace("'", "''", $file);
        Database::pdo()->exec("VACUUM INTO '" . $safe . "'");
        audit('backup_created', 'database', null, ['file' => basename($file)]);
        flash('success', 'Database backup created: ' . basename($file) . '.');
        redirect('/admin/system');
    }

    public static function downloadBackup(): void
    {
        Auth::requireRole('owner');
        $files = glob(DATA_PATH . '/backups/manual-*.sqlite') ?: [];
        if (!$files) { flash('error', 'No manual backup available.'); redirect('/admin/system'); }
        usort($files, static fn($a, $b): int => filemtime($b) <=> filemtime($a));
        $latest = $files[0];
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($latest) . '"');
        header('Content-Length: ' . filesize($latest));
        readfile($latest);
        exit;
    }
}
