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
        }
    }

    /** Upgrade databases created before the switch from AUD to INR pricing. */
    private static function upgradeSchema(): void
    {
        $columns = array_column(self::$pdo->query('PRAGMA table_info(treatments)')->fetchAll(), 'name');
        if (in_array('price_from_aud', $columns, true) && !in_array('price_from_inr', $columns, true)) {
            self::$pdo->exec('ALTER TABLE treatments RENAME COLUMN price_from_aud TO price_from_inr');
            Cache::flush();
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
            $stmt = self::$pdo->prepare('INSERT INTO clinic_settings (id,name,abn,phone,emergency_phone,email,address_line,suburb,state,postcode,hours_json,map_url,booking_url,socials_json) VALUES (1,?,?,?,?,?,?,?,?,?,?,?,?,?)');
            $stmt->execute([
                'Harbour Dental Geelong',
                '12 345 678 901',
                '+918770375201',
                '+918770375201',
                'indianprogrammer.in@gmail.com',
                '120 Malop Street',
                'Geelong',
                'VIC',
                '3220',
                $hours,
                'https://www.google.com/maps/search/?api=1&query=120+Malop+Street+Geelong+VIC+3220',
                'https://example.com/book',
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
                ['dental-implants', 'Dental Implants', 'Restorative', 'A long-lasting way to replace missing teeth with a natural look and feel.', "## Dental implants in Geelong\n\nDental implants are a modern option for replacing missing teeth. A small titanium post is placed in the jawbone to support a crown, bridge, or denture.\n\n### Why patients consider implants\n- Replace a missing tooth without affecting neighbouring teeth\n- Support comfortable chewing and speaking\n- A durable, natural-looking result\n\n### What to expect\nYour dentist will assess your mouth, gums, and bone health and discuss whether implants are suitable for you. Treatment plans are personalised and may involve several stages over time.\n\n*Individual outcomes vary. A consultation is required to confirm suitability and provide a personalised treatment plan.*", 4500, 'Restore confidence with a stable, natural-looking tooth replacement.', 'Dental Implants Geelong | Harbour Dental', 'Learn about dental implants at Harbour Dental Geelong. Personalised assessments and clear treatment plans. Book a consultation.', 1],
                ['porcelain-veneers', 'Porcelain Veneers', 'Cosmetic', 'Refine the shape, colour, and symmetry of your smile with custom veneers.', "## Porcelain veneers\n\nPorcelain veneers are thin, custom-made shells bonded to the front of teeth to improve their appearance.\n\n### Common concerns veneers may address\n- Discolouration that doesn't respond to whitening\n- Chips or worn edges\n- Minor gaps or uneven shapes\n\n### Your consultation\nWe'll discuss your goals, assess your oral health, and explain the options, benefits, and considerations so you can make an informed decision.\n\n*Results vary between individuals. Your dentist will advise whether veneers are appropriate for you.*", 1800, 'A considered approach to a brighter, more even smile.', 'Porcelain Veneers Geelong | Harbour Dental', 'Custom porcelain veneers in Geelong. A personalised, conservative approach to cosmetic dentistry.', 2],
                ['invisalign', 'Invisalign', 'Orthodontics', 'Clear aligners that fit your lifestyle, designed for comfort and discretion.', "## Invisalign clear aligners\n\nInvisalign uses a series of clear, removable aligners to gradually move teeth.\n\n### Benefits\n- Discreet appearance\n- Removable for eating and cleaning\n- Planned with digital scanning\n\n### Is it right for you?\nSuitability depends on your teeth, bite, and goals. We'll assess your smile and outline the expected timeline and costs before treatment begins.\n\n*Treatment outcomes and timeframes vary. A consultation is needed to confirm suitability.*", 3500, 'Straighten your teeth with clear, removable aligners.', 'Invisalign Geelong | Clear Aligners | Harbour Dental', 'Invisalign clear aligners in Geelong. Discreet teeth straightening with a personalised plan at Harbour Dental.', 3],
                ['emergency-dental', 'Emergency Dental', 'Emergency', 'Prompt care for toothache, chips, swelling, or dental injuries.', "## Emergency dental care\n\nIf you're in pain, have a broken tooth, swelling, or a dental injury, contact us as soon as possible.\n\n### We can help with\n- Toothache or sensitivity\n- Chipped, cracked, or knocked-out teeth\n- Lost fillings or crowns\n- Swelling or bleeding gums\n\n### What to do now\nCall the clinic for advice. If you're experiencing severe swelling, difficulty breathing, or trauma, seek urgent medical care.\n\n*Same-day appointments are offered subject to availability.*", 0, 'Fast, compassionate care when you need it most.', 'Emergency Dentist Geelong | Harbour Dental', 'Emergency dental care in Geelong. Call Harbour Dental for prompt advice and urgent appointments.', 4],
                ['teeth-whitening', 'Teeth Whitening', 'Cosmetic', 'Professional whitening options tailored to your smile and sensitivity.', "## Teeth whitening\n\nProfessional whitening can lighten the shade of your teeth under dental supervision.\n\n### Options\n- In-chair whitening\n- Take-home whitening kits\n\n### Before whitening\nWe'll check your teeth and gums to make sure whitening is suitable and discuss realistic expectations.\n\n*Results vary. Whitening may not be suitable for everyone.*", 450, 'A brighter smile with dentist-supervised whitening.', 'Teeth Whitening Geelong | Harbour Dental', 'Professional teeth whitening in Geelong. Safe, supervised options at Harbour Dental.', 5],
                ['childrens-dentistry', 'Children\'s Dentistry', 'General', 'Gentle, positive dental visits for children of all ages.', "## Children's dentistry\n\nWe aim to make dental visits comfortable and positive for kids and parents.\n\n### Our approach\n- Gentle check-ups and cleans\n- Education on brushing and healthy habits\n- Early assessment of tooth and jaw development\n\nWe welcome eligible families under the Child Dental Benefits Schedule (CDBS), subject to eligibility and available benefits.\n\n*Please contact us to confirm eligibility and appointment availability.*", 0, 'Building healthy habits for growing smiles.', 'Children\'s Dentist Geelong | Harbour Dental', 'Friendly children\'s dentistry in Geelong. Gentle care for growing smiles at Harbour Dental.', 6],
            ];
            $stmt = self::$pdo->prepare('INSERT INTO treatments (slug,title,category,summary,body_md,price_from_inr,hero_image,seo_title,seo_desc,sort_order) VALUES (?,?,?,?,?,?,?,?,?,?)');
            foreach ($treatments as $t) {
                $stmt->execute([$t[0], $t[1], $t[2], $t[3], $t[4], $t[5] ?: null, '', $t[7], $t[8], $t[9]]);
            }
        }

        $pCount = (int) self::$pdo->query('SELECT COUNT(*) FROM practitioners')->fetchColumn();
        if ($pCount === 0) {
            $stmt = self::$pdo->prepare('INSERT INTO practitioners (name,role,ahpra_ref,bio_md,sort_order,is_active) VALUES (?,?,?,?,?,1)');
            $stmt->execute(['Dr. Sarah Nguyen', 'Principal Dentist', 'DEN0001234567', "Dr. Sarah Nguyen leads Harbour Dental with a calm, patient-first approach. She enjoys restorative and cosmetic dentistry and takes time to explain options clearly.\n\n**Qualifications**\n- Bachelor of Dental Science\n- Member, Australian Dental Association", 1]);
            $stmt->execute(['Dr. James Patel', 'Associate Dentist', 'DEN0007654321', "Dr. James Patel has a gentle manner and a particular interest in family and preventative care.\n\n**Qualifications**\n- Doctor of Dental Medicine\n- Member, Australian Dental Association", 2]);
        }

        $faqCount = (int) self::$pdo->query('SELECT COUNT(*) FROM faqs')->fetchColumn();
        if ($faqCount === 0) {
            $stmt = self::$pdo->prepare('INSERT INTO faqs (treatment_id,question,answer_md,sort_order) VALUES (?,?,?,?)');
            $stmt->execute([null, 'Do you accept new patients?', 'Yes, we welcome new patients. You can request a callback or book online and our team will confirm your appointment.', 1]);
            $stmt->execute([null, 'What should I bring to my first visit?', 'Please bring your health fund card (if applicable), a list of medications, and any previous dental information you think may be helpful.', 2]);
            $stmt->execute([null, 'Do you offer payment plans?', 'We can discuss available payment options during your visit. Please ask our reception team for details.', 3]);
        }
    }
}
