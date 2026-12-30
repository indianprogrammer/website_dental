<?php
declare(strict_types=1);

final class Database
{
    private static ?PDO $pdo = null;

    public static function init(string $path): void
    {
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $isNew = !file_exists($path);
        self::$pdo = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        self::$pdo->exec('PRAGMA journal_mode=WAL;');
        self::$pdo->exec('PRAGMA busy_timeout=5000;');
        self::$pdo->exec('PRAGMA foreign_keys=ON;');
        self::$pdo->exec('PRAGMA synchronous=NORMAL;');

        if ($isNew) {
            self::migrate();
            self::seed();
        } else {
            // Ensure schema exists (idempotent)
            self::migrate();
            self::upgradeSchema();
            self::seedIfEmpty();
            self::seedDefaults();
        }
    }

    /** Upgrade legacy schemas (INR pricing, Indian localisation, registration fields). */
    private static function upgradeSchema(): void
    {
        $changed = false;
        $renames = [
            'treatments' => ['price_from_aud' => 'price_from_inr'],
            'clinic_settings' => ['abn' => 'registration_no'],
            'practitioners' => ['ahpra_ref' => 'registration_ref'],
        ];
        foreach ($renames as $table => $pairs) {
            $cols = array_column(self::$pdo->query("PRAGMA table_info($table)")->fetchAll(), 'name');
            foreach ($pairs as $old => $new) {
                if (in_array($old, $cols, true) && !in_array($new, $cols, true)) {
                    self::$pdo->exec("ALTER TABLE $table RENAME COLUMN $old TO $new");
                    $changed = true;
                }
            }
        }

        // One-time conversion of legacy Australian seed content to Indian localisation.
        $marker = self::$pdo->query("SELECT value FROM site_settings WHERE key='_india_localisation_done'")->fetchColumn();
        if ($marker === '') {
            self::localiseIndia();
            self::$pdo->exec("UPDATE site_settings SET value='1' WHERE key='_india_localisation_done'");
            $changed = true;
        }
        if ($changed) Cache::flush();
    }

    private static function localiseIndia(): void
    {
        $map = [
            'Harbour Dental Geelong' => 'Harbour Dental Bengaluru',
            '120+Malop+Street' => '100+Feet+Road+Indiranagar',
            '120 Malop Street' => '100 Feet Road, Indiranagar',
            'Malop Street' => '100 Feet Road, Indiranagar',
            'Geelong+VIC+3220' => 'Bengaluru+Karnataka+560038',
            'Geelong VIC 3220' => 'Bengaluru, Karnataka 560038',
            'VIC 3220' => 'Karnataka 560038',
            'Child Dental Benefits Schedule (CDBS)' => 'cashless corporate dental plans',
            'Australian Dental Association' => 'Indian Dental Association',
            'Health Care Identifier' => 'Aadhaar',
            'health fund card (if applicable)' => 'insurance card (if applicable) and a government photo ID',
            'Health fund claiming & CDBS welcome' => 'Cashless insurance & corporate dental benefits',
            'We welcome eligible families under the cashless corporate dental plans, subject to eligibility and available benefits.' => 'We can assist with insurance reimbursement and cashless corporate dental plans, subject to your plan coverage.',
            'health fund' => 'insurance',
            'Health fund' => 'Insurance',
            'AHPRA' => 'Dental Council',
            'APP 5' => 'Privacy Collection Notice',
            'Privacy Act 1988 (Cth)' => 'Digital Personal Data Protection Act, 2023',
            'Australian Privacy Principles' => 'Digital Personal Data Protection Act',
            'Australia/Melbourne' => 'Asia/Kolkata',
            'Australian Eastern Time' => 'Indian Standard Time (IST)',
            'AEST/AEDT' => 'IST',
            'Melbourne time' => 'IST',
            'CDBS' => 'cashless insurance plans',
            'Australian' => 'Indian',
            'Australia' => 'India',
            'Geelong' => 'Bengaluru',
            'VIC' => 'Karnataka',
            '3220' => '560038',
            'en-AU' => 'en-US',
            'en_AU' => 'en_US',
        ];
        $tables = [
            'clinic_settings' => ['name', 'address_line', 'suburb', 'state', 'postcode', 'map_url', 'registration_no'],
            'treatments' => ['summary', 'body_md', 'seo_title', 'seo_desc'],
            'practitioners' => ['registration_ref', 'bio_md'],
            'faqs' => ['question', 'answer_md'],
        ];
        foreach ($tables as $table => $cols) {
            $rows = self::$pdo->query("SELECT * FROM $table")->fetchAll();
            $update = self::$pdo->prepare("UPDATE $table SET " . implode(',', array_map(static fn($c) => "$c=?", $cols)) . ' WHERE id=?');
            foreach ($rows as $row) {
                $vals = [];
                $dirty = false;
                foreach ($cols as $col) {
                    $v = (string)($row[$col] ?? '');
                    $new = strtr($v, $map);
                    if ($col === 'registration_no' && $v === '12 345 678 901') $new = '';
                    if ($col === 'map_url') {
                        $new = str_replace('120+Malop+Street+Geelong+VIC+3220', '100+Feet+Road+Indiranagar+Bengaluru+Karnataka+560038', $new);
                    }
                    if ($new !== $v) $dirty = true;
                    $vals[] = $new;
                }
                if ($dirty) {
                    $vals[] = $row['id'];
                    $update->execute($vals);
                }
            }
        }
    }

    public static function pdo(): PDO
    {
        if (!self::$pdo) {
            throw new RuntimeException('Database not initialized');
        }
        return self::$pdo;
    }

    public static function migrate(): void
    {
        foreach (glob(BASE_PATH . '/migrations/*.sql') ?: [] as $file) {
            self::$pdo->exec(file_get_contents($file));
        }
    }

    private static function seed(): void
    {
        self::seedIfEmpty();
        self::seedDefaults();
    }

    /** Seed configurable site settings, editable copy and per-page SEO (idempotent). */
    public static function seedDefaults(): void
    {
        $s = self::$pdo->prepare('INSERT OR IGNORE INTO site_settings (key, value) VALUES (?, ?)');
        foreach (site_setting_defaults() as $k => $v) $s->execute([$k, $v]);
        // Fresh databases are seeded directly in Indian localisation; legacy databases
        // keep the empty marker so upgradeSchema() converts their old content once.
        $s->execute(['_india_localisation_done', '1']);

        $c = self::$pdo->prepare('INSERT OR IGNORE INTO site_content (key, value) VALUES (?, ?)');
        foreach (content_defaults() as $k => $def) $c->execute([$k, $def[2]]);

        $p = self::$pdo->prepare('INSERT OR IGNORE INTO page_seo (route, meta_title, meta_desc, robots, canonical) VALUES (?,?,?,?,?)');
        foreach (page_seo_defaults() as $route => [$title, $desc, $og, $robots, $canonical]) {
            $p->execute([$route, $title, $desc, $robots, $canonical]);
        }
    }

    private static function seedIfEmpty(): void
    {
        $count = (int) self::$pdo->query('SELECT COUNT(*) FROM clinic_settings')->fetchColumn();
        if ($count === 0) {
            $hours = json_encode([
                'Monday' => '8:00 am – 6:00 pm',
                'Tuesday' => '8:00 am – 6:00 pm',
                'Wednesday' => '8:00 am – 6:00 pm',
                'Thursday' => '8:00 am – 7:00 pm',
                'Friday' => '8:00 am – 5:00 pm',
                'Saturday' => '8:30 am – 1:00 pm',
                'Sunday' => 'Closed',
            ], JSON_UNESCAPED_SLASHES);
            $socials = json_encode(['instagram' => '', 'facebook' => ''], JSON_UNESCAPED_SLASHES);
            $stmt = self::$pdo->prepare('INSERT INTO clinic_settings (id,name,registration_no,phone,emergency_phone,email,address_line,suburb,state,postcode,hours_json,map_url,booking_url,socials_json) VALUES (1,?,?,?,?,?,?,?,?,?,?,?,?,?)');
            $stmt->execute([
                'Harbour Dental Bengaluru',
                '',
                '+918770375201',
                '+918770375201',
                'indianprogrammer.in@gmail.com',
                '100 Feet Road, Indiranagar',
                'Bengaluru',
                'Karnataka',
                '560038',
                $hours,
                'https://www.google.com/maps/search/?api=1&query=100+Feet+Road+Indiranagar+Bengaluru+Karnataka+560038',
                '',
                $socials,
            ]);
        }

        $userCount = (int) self::$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        if ($userCount === 0) {
            $stmt = self::$pdo->prepare('INSERT INTO users (name,email,password_hash,role,active) VALUES (?,?,?,?,1)');
            $stmt->execute([
                'Clinic Owner',
                'admin@x3m.in',
                password_hash('admin', PASSWORD_ARGON2ID),
                'owner',
            ]);
        }

        $tCount = (int) self::$pdo->query('SELECT COUNT(*) FROM treatments')->fetchColumn();
        if ($tCount === 0) {
            $treatments = [
                ['dental-implants', 'Dental Implants', 'Restorative', 'A long-lasting way to replace missing teeth with a natural look and feel.', "## Dental implants in Bengaluru\n\nDental implants are a modern option for replacing missing teeth. A small titanium post is placed in the jawbone to support a crown, bridge, or denture.\n\n### Why patients consider implants\n- Replace a missing tooth without affecting neighbouring teeth\n- Support comfortable chewing and speaking\n- A durable, natural-looking result\n\n### What to expect\nYour dentist will assess your mouth, gums, and bone health and discuss whether implants are suitable for you. Treatment plans are personalised and may involve several stages over time.\n\n*Individual outcomes vary. A consultation is required to confirm suitability and provide a personalised treatment plan.*", 4500, 'Restore confidence with a stable, natural-looking tooth replacement.', 'Dental Implants Bengaluru | Harbour Dental', 'Learn about dental implants at Harbour Dental Bengaluru. Personalised assessments and clear treatment plans. Book a consultation.', 1],
                ['porcelain-veneers', 'Porcelain Veneers', 'Cosmetic', 'Refine the shape, colour, and symmetry of your smile with custom veneers.', "## Porcelain veneers\n\nPorcelain veneers are thin, custom-made shells bonded to the front of teeth to improve their appearance.\n\n### Common concerns veneers may address\n- Discolouration that doesn't respond to whitening\n- Chips or worn edges\n- Minor gaps or uneven shapes\n\n### Your consultation\nWe'll discuss your goals, assess your oral health, and explain the options, benefits, and considerations so you can make an informed decision.\n\n*Results vary between individuals. Your dentist will advise whether veneers are appropriate for you.*", 1800, 'A considered approach to a brighter, more even smile.', 'Porcelain Veneers Bengaluru | Harbour Dental', 'Custom porcelain veneers in Bengaluru. A personalised, conservative approach to cosmetic dentistry.', 2],
                ['invisalign', 'Invisalign', 'Orthodontics', 'Clear aligners that fit your lifestyle, designed for comfort and discretion.', "## Invisalign clear aligners\n\nInvisalign uses a series of clear, removable aligners to gradually move teeth.\n\n### Benefits\n- Discreet appearance\n- Removable for eating and cleaning\n- Planned with digital scanning\n\n### Is it right for you?\nSuitability depends on your teeth, bite, and goals. We'll assess your smile and outline the expected timeline and costs before treatment begins.\n\n*Treatment outcomes and timeframes vary. A consultation is needed to confirm suitability.*", 3500, 'Straighten your teeth with clear, removable aligners.', 'Invisalign Bengaluru | Clear Aligners | Harbour Dental', 'Invisalign clear aligners in Bengaluru. Discreet teeth straightening with a personalised plan at Harbour Dental.', 3],
                ['emergency-dental', 'Emergency Dental', 'Emergency', 'Prompt care for toothache, chips, swelling, or dental injuries.', "## Emergency dental care\n\nIf you're in pain, have a broken tooth, swelling, or a dental injury, contact us as soon as possible.\n\n### We can help with\n- Toothache or sensitivity\n- Chipped, cracked, or knocked-out teeth\n- Lost fillings or crowns\n- Swelling or bleeding gums\n\n### What to do now\nCall the clinic for advice. If you're experiencing severe swelling, difficulty breathing, or trauma, seek urgent medical care.\n\n*Same-day appointments are offered subject to availability.*", 0, 'Fast, compassionate care when you need it most.', 'Emergency Dentist Bengaluru | Harbour Dental', 'Emergency dental care in Bengaluru. Call Harbour Dental for prompt advice and urgent appointments.', 4],
                ['teeth-whitening', 'Teeth Whitening', 'Cosmetic', 'Professional whitening options tailored to your smile and sensitivity.', "## Teeth whitening\n\nProfessional whitening can lighten the shade of your teeth under dental supervision.\n\n### Options\n- In-chair whitening\n- Take-home whitening kits\n\n### Before whitening\nWe'll check your teeth and gums to make sure whitening is suitable and discuss realistic expectations.\n\n*Results vary. Whitening may not be suitable for everyone.*", 450, 'A brighter smile with dentist-supervised whitening.', 'Teeth Whitening Bengaluru | Harbour Dental', 'Professional teeth whitening in Bengaluru. Safe, supervised options at Harbour Dental.', 5],
                ['childrens-dentistry', 'Children\'s Dentistry', 'General', 'Gentle, positive dental visits for children of all ages.', "## Children's dentistry\n\nWe aim to make dental visits comfortable and positive for kids and parents.\n\n### Our approach\n- Gentle check-ups and cleans\n- Education on brushing and healthy habits\n- Early assessment of tooth and jaw development\n\nWe can assist with insurance reimbursement and cashless corporate dental plans, subject to your plan coverage.\n\n*Please contact us to confirm eligibility and appointment availability.*", 0, 'Building healthy habits for growing smiles.', 'Children\'s Dentist Bengaluru | Harbour Dental', 'Friendly children\'s dentistry in Bengaluru. Gentle care for growing smiles at Harbour Dental.', 6],
            ];
            $stmt = self::$pdo->prepare('INSERT INTO treatments (slug,title,category,summary,body_md,price_from_inr,hero_image,seo_title,seo_desc,sort_order) VALUES (?,?,?,?,?,?,?,?,?,?)');
            foreach ($treatments as $t) {
                $stmt->execute([$t[0], $t[1], $t[2], $t[3], $t[4], $t[5] ?: null, '', $t[7], $t[8], $t[9]]);
            }
        }

        $pCount = (int) self::$pdo->query('SELECT COUNT(*) FROM practitioners')->fetchColumn();
        if ($pCount === 0) {
            $stmt = self::$pdo->prepare('INSERT INTO practitioners (name,role,registration_ref,bio_md,sort_order,is_active) VALUES (?,?,?,?,?,1)');
            $stmt->execute(['Dr. Ananya Sharma', 'Principal Dentist', 'DCI-12345', "Dr. Ananya Sharma leads Harbour Dental with a calm, patient-first approach. She enjoys restorative and cosmetic dentistry and takes time to explain options clearly.\n\n**Qualifications**\n- Bachelor of Dental Surgery (BDS)\n- Member, Indian Dental Association", 1]);
            $stmt->execute(['Dr. Rohan Mehta', 'Associate Dentist', 'DCI-67890', "Dr. Rohan Mehta has a gentle manner and a particular interest in family and preventative care.\n\n**Qualifications**\n- Master of Dental Surgery (MDS)\n- Member, Indian Dental Association", 2]);
        }

        $faqCount = (int) self::$pdo->query('SELECT COUNT(*) FROM faqs')->fetchColumn();
        if ($faqCount === 0) {
            $stmt = self::$pdo->prepare('INSERT INTO faqs (treatment_id,question,answer_md,sort_order) VALUES (?,?,?,?)');
            $stmt->execute([null, 'Do you accept new patients?', 'Yes, we welcome new patients. You can request a callback or book online and our team will confirm your appointment.', 1]);
            $stmt->execute([null, 'What should I bring to my first visit?', 'Please bring your insurance card (if applicable), a government photo ID, a list of medications, and any previous dental information you think may be helpful.', 2]);
            $stmt->execute([null, 'Do you offer payment plans?', 'We can discuss available payment options during your visit. Please ask our reception team for details.', 3]);
        }
    }
}
