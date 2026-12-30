<?php
declare(strict_types=1);

final class AdminContentController
{
    public static function settings(): void
    {
        Auth::requireLogin();
        $settings = clinic();
        echo View::render('admin/settings.php', compact('settings') + ['pageTitle' => 'Clinic Settings']);
    }

    public static function saveSettings(): void
    {
        Auth::requireRole('owner');
        Csrf::requireValid();
        $name = sanitize_text($_POST['name'] ?? '', 120);
        if ($name === '') { flash('error', 'Clinic name is required.'); redirect('/admin/settings'); }
        $cur = clinic();
        $existingHours = json_decode((string)($cur['hours_json'] ?? '{}'), true) ?: [];
        $hours = [];
        foreach (['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'] as $day) {
            $hours[$day] = array_key_exists($day, $_POST['hours'] ?? [])
                ? sanitize_text($_POST['hours'][$day], 60)
                : (string)($existingHours[$day] ?? '');
        }
        $existingSocials = json_decode((string)($cur['socials_json'] ?? '{}'), true) ?: [];
        $socials = $existingSocials;
        foreach (['instagram','facebook','linkedin','youtube','google_business'] as $network) {
            if (array_key_exists($network, $_POST)) {
                $socials[$network] = sanitize_text($_POST[$network], 250);
            }
        }
        $postVal = function (string $key, int $max = 200) use ($cur): string {
            return array_key_exists($key, $_POST)
                ? sanitize_text($_POST[$key], $max)
                : (string)($cur[$key] ?? '');
        };
        $stmt = Database::pdo()->prepare("UPDATE clinic_settings SET name=?, registration_no=?, phone=?, emergency_phone=?, email=?, address_line=?, suburb=?, state=?, postcode=?, hours_json=?, map_url=?, booking_url=?, socials_json=?, updated_at=datetime('now') WHERE id=1");
        $stmt->execute([
            $name,
            $postVal('registration_no', 40),
            $postVal('phone', 40),
            $postVal('emergency_phone', 40),
            $postVal('email', 120),
            $postVal('address_line', 120),
            $postVal('suburb', 80),
            $postVal('state', 10),
            $postVal('postcode', 10),
            json_encode($hours, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $postVal('map_url', 300),
            $postVal('booking_url', 300),
            json_encode($socials, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);

        // Save site configuration fields posted under site[key]
        $siteInput = is_array($_POST['site'] ?? null) ? $_POST['site'] : [];
        $checkboxes = ['map_enabled','show_mobile_bar','show_callback_drawer','show_booking','show_staff_login','booking_closed_sunday'];
        $stmtSite = Database::pdo()->prepare('INSERT INTO site_settings (key, value, updated_at) VALUES (?,?,datetime(\'now\')) ON CONFLICT(key) DO UPDATE SET value=excluded.value, updated_at=excluded.updated_at');
        foreach ($checkboxes as $cbKey) {
            if (!array_key_exists($cbKey, $siteInput)) $siteInput[$cbKey] = '0';
        }
        foreach (site_setting_defaults() as $key => $default) {
            if (!array_key_exists($key, $siteInput)) continue;
            $val = in_array($key, $checkboxes, true)
                ? (!empty($siteInput[$key]) ? '1' : '0')
                : sanitize_text((string)$siteInput[$key], $key === 'booking_time_label' ? 80 : 300);
            if ($key === 'site_url') {
                $val = rtrim($val, '/');
                if ($val !== '' && !preg_match('#^https?://#i', $val)) $val = 'https://' . $val;
            }
            if ($key === 'booking_slot_minutes') $val = (string)max(10, min(120, (int)$val ?: 30));
            if ($key === 'booking_days_ahead') $val = (string)max(1, min(365, (int)$val ?: 60));
            $stmtSite->execute([$key, $val]);
        }

        Cache::flush();
        audit('settings_updated', 'clinic_settings', 1);
        flash('success', 'Settings saved.');
        redirect('/admin/settings');
    }

    public static function treatments(): void
    {
        Auth::requireLogin();
        $treatments = Database::pdo()->query("SELECT * FROM treatments ORDER BY sort_order, title")->fetchAll();
        echo View::render('admin/treatments/index.php', compact('treatments') + ['pageTitle' => 'Treatments']);
    }

    public static function treatmentForm(?int $id = null): void
    {
        Auth::requireLogin();
        $treatment = null;
        if ($id) {
            $stmt = Database::pdo()->prepare('SELECT * FROM treatments WHERE id=?');
            $stmt->execute([$id]);
            $treatment = $stmt->fetch();
            if (!$treatment) { http_response_code(404); echo 'Not found'; return; }
        }
        echo View::render('admin/treatments/form.php', compact('treatment') + ['pageTitle' => $id ? 'Edit Treatment' : 'New Treatment']);
    }

    public static function saveTreatment(?int $id = null): void
    {
        Auth::requireLogin();
        Csrf::requireValid();
        $title = sanitize_text($_POST['title'] ?? '', 140);
        $slug = slugify((string)($_POST['slug'] ?? $title));
        $category = sanitize_text($_POST['category'] ?? 'General', 60);
        $summary = sanitize_text($_POST['summary'] ?? '', 300);
        $body = trim((string)($_POST['body_md'] ?? ''));
        $price = trim((string)($_POST['price_from_inr'] ?? ''));
        $priceVal = $price === '' ? null : max(0, (int)$price);
        $seoTitle = sanitize_text($_POST['seo_title'] ?? '', 160);
        $seoDesc = sanitize_text($_POST['seo_desc'] ?? '', 300);
        $sort = (int)($_POST['sort_order'] ?? 0);
        $published = isset($_POST['is_published']) ? 1 : 0;
        $hero = sanitize_text($_POST['existing_hero_image'] ?? '', 300);

        if ($title === '') { flash('error', 'Title is required.'); redirect($id ? "/admin/treatments/$id/edit" : '/admin/treatments/new'); }

        $upload = self::handleUpload('hero_image');
        if ($upload) $hero = $upload;

        $pdo = Database::pdo();
        if ($id) {
            $stmt = $pdo->prepare("UPDATE treatments SET slug=?, title=?, category=?, summary=?, body_md=?, price_from_inr=?, hero_image=?, seo_title=?, seo_desc=?, is_published=?, sort_order=?, updated_at=datetime('now') WHERE id=?");
            $stmt->execute([$slug,$title,$category,$summary,$body,$priceVal,$hero,$seoTitle,$seoDesc,$published,$sort,$id]);
            audit('treatment_updated', 'treatment', $id);
            flash('success', 'Treatment updated.');
        } else {
            $stmt = $pdo->prepare("INSERT INTO treatments (slug,title,category,summary,body_md,price_from_inr,hero_image,seo_title,seo_desc,is_published,sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute([$slug,$title,$category,$summary,$body,$priceVal,$hero,$seoTitle,$seoDesc,$published,$sort]);
            $id = (int)$pdo->lastInsertId();
            audit('treatment_created', 'treatment', $id);
            flash('success', 'Treatment created.');
        }
        Cache::flush();
        redirect('/admin/treatments');
    }

    public static function deleteTreatment(int $id): void
    {
        Auth::requireLogin();
        Csrf::requireValid();
        $stmt = Database::pdo()->prepare('DELETE FROM treatments WHERE id=?');
        $stmt->execute([$id]);
        Cache::flush();
        audit('treatment_deleted', 'treatment', $id);
        flash('success', 'Treatment deleted.');
        redirect('/admin/treatments');
    }

    public static function practitioners(): void
    {
        Auth::requireLogin();
        $practitioners = Database::pdo()->query("SELECT * FROM practitioners ORDER BY sort_order, name")->fetchAll();
        echo View::render('admin/practitioners/index.php', compact('practitioners') + ['pageTitle' => 'Practitioners']);
    }

    public static function practitionerForm(?int $id = null): void
    {
        Auth::requireLogin();
        $practitioner = null;
        if ($id) {
            $stmt = Database::pdo()->prepare('SELECT * FROM practitioners WHERE id=?');
            $stmt->execute([$id]);
            $practitioner = $stmt->fetch();
            if (!$practitioner) { http_response_code(404); echo 'Not found'; return; }
        }
        echo View::render('admin/practitioners/form.php', compact('practitioner') + ['pageTitle' => $id ? 'Edit Practitioner' : 'New Practitioner']);
    }

    public static function savePractitioner(?int $id = null): void
    {
        Auth::requireLogin();
        Csrf::requireValid();
        $name = sanitize_text($_POST['name'] ?? '', 120);
        if ($name === '') { flash('error', 'Name is required.'); redirect($id ? "/admin/practitioners/$id/edit" : '/admin/practitioners/new'); }
        $role = sanitize_text($_POST['role'] ?? '', 80);
        $registrationRef = sanitize_text($_POST['registration_ref'] ?? '', 60);
        $bio = trim((string)($_POST['bio_md'] ?? ''));
        $sort = (int)($_POST['sort_order'] ?? 0);
        $active = isset($_POST['is_active']) ? 1 : 0;
        $photo = sanitize_text($_POST['existing_photo_path'] ?? '', 300);
        $upload = self::handleUpload('photo');
        if ($upload) $photo = $upload;
        $pdo = Database::pdo();
        if ($id) {
            $stmt = $pdo->prepare("UPDATE practitioners SET name=?, role=?, registration_ref=?, bio_md=?, photo_path=?, sort_order=?, is_active=? WHERE id=?");
            $stmt->execute([$name,$role,$registrationRef,$bio,$photo,$sort,$active,$id]);
            audit('practitioner_updated', 'practitioner', $id);
            flash('success', 'Practitioner updated.');
        } else {
            $stmt = $pdo->prepare("INSERT INTO practitioners (name,role,registration_ref,bio_md,photo_path,sort_order,is_active) VALUES (?,?,?,?,?,?,?)");
            $stmt->execute([$name,$role,$registrationRef,$bio,$photo,$sort,$active]);
            $id = (int)$pdo->lastInsertId();
            audit('practitioner_created', 'practitioner', $id);
            flash('success', 'Practitioner created.');
        }
        Cache::flush();
        redirect('/admin/practitioners');
    }

    public static function deletePractitioner(int $id): void
    {
        Auth::requireLogin();
        Csrf::requireValid();
        $stmt = Database::pdo()->prepare('DELETE FROM practitioners WHERE id=?');
        $stmt->execute([$id]);
        Cache::flush();
        audit('practitioner_deleted', 'practitioner', $id);
        flash('success', 'Practitioner deleted.');
        redirect('/admin/practitioners');
    }

    public static function faqs(): void
    {
        Auth::requireLogin();
        $faqs = Database::pdo()->query("SELECT f.*, t.title AS treatment_title FROM faqs f LEFT JOIN treatments t ON t.id=f.treatment_id ORDER BY f.sort_order, f.id")->fetchAll();
        $treatments = Database::pdo()->query("SELECT id,title FROM treatments ORDER BY sort_order,title")->fetchAll();
        echo View::render('admin/faqs.php', compact('faqs', 'treatments') + ['pageTitle' => 'FAQs']);
    }

    public static function saveFaq(): void
    {
        Auth::requireLogin();
        Csrf::requireValid();
        $id = (int)($_POST['id'] ?? 0);
        $question = sanitize_text($_POST['question'] ?? '', 300);
        $answer = trim((string)($_POST['answer_md'] ?? ''));
        $sort = (int)($_POST['sort_order'] ?? 0);
        $treatmentId = ($_POST['treatment_id'] ?? '') !== '' ? (int)$_POST['treatment_id'] : null;
        if ($question === '') { flash('error', 'Question is required.'); redirect('/admin/faqs'); }
        $pdo = Database::pdo();
        if ($id > 0) {
            $stmt = $pdo->prepare('UPDATE faqs SET treatment_id=?, question=?, answer_md=?, sort_order=? WHERE id=?');
            $stmt->execute([$treatmentId, $question, $answer, $sort, $id]);
            audit('faq_updated', 'faq', $id);
            flash('success', 'FAQ updated.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO faqs (treatment_id, question, answer_md, sort_order) VALUES (?,?,?,?)');
            $stmt->execute([$treatmentId, $question, $answer, $sort]);
            audit('faq_created', 'faq', (int)$pdo->lastInsertId());
            flash('success', 'FAQ added.');
        }
        Cache::flush();
        redirect('/admin/faqs');
    }

    public static function deleteFaq(int $id): void
    {
        Auth::requireLogin();
        Csrf::requireValid();
        $stmt = Database::pdo()->prepare('DELETE FROM faqs WHERE id=?');
        $stmt->execute([$id]);
        Cache::flush();
        audit('faq_deleted', 'faq', $id);
        flash('success', 'FAQ deleted.');
        redirect('/admin/faqs');
    }

    private static function handleUpload(string $field): ?string
    {
        if (empty($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
        $file = $_FILES[$field];
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) return null;
        if (($file['size'] ?? 0) > 5 * 1024 * 1024) return null;
        $tmp = $file['tmp_name'];
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmp) ?: '';
        $extMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/avif' => 'avif'];
        if (!isset($extMap[$mime])) return null;
        $name = bin2hex(random_bytes(8)) . '.' . $extMap[$mime];
        $destDir = UPLOAD_PATH;
        if (!is_dir($destDir)) mkdir($destDir, 0775, true);
        $dest = $destDir . '/' . $name;
        if (!move_uploaded_file($tmp, $dest)) return null;
        return '/uploads/' . $name;
    }
}
