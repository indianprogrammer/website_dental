<?php
$settings = $settings ?? clinic();
$pageTitle = $pageTitle ?? ($settings['name'] ?? 'Dental Clinic');
$metaDesc = $metaDesc ?? 'Gentle, modern dental care.';
$canonical = $canonical ?? request_path();
$base = rtrim($GLOBALS['config']['app_url'] ?? '', '/');
$canonUrl = $base . $canonical;
$heroImage = $heroImage ?? '';
?>
<!doctype html>
<html lang="en-AU">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?></title>
  <meta name="description" content="<?= e($metaDesc) ?>">
  <link rel="canonical" href="<?= e($canonUrl) ?>">
  <meta property="og:title" content="<?= e($pageTitle) ?>">
  <meta property="og:description" content="<?= e($metaDesc) ?>">
  <meta property="og:type" content="website">
  <meta property="og:url" content="<?= e($canonUrl) ?>">
  <meta name="theme-color" content="#0f4c5c">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Source+Serif+4:opsz,wght@8..60,400;8..60,600;8..60,700&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            ink: '#13212a',
            muted: '#5a6a72',
            paper: '#faf8f5',
            sand: '#f1ece6',
            tide: '#0f4c5c',
            tide2: '#1a6a7a',
            mist: '#dbe8ea',
            line: '#e5ddd3',
            coral: '#c96b4f'
          },
          fontFamily: {
            serif: ['"Source Serif 4"', 'Georgia', 'serif'],
            sans: ['"DM Sans"', 'system-ui', 'sans-serif']
          }
        }
      }
    }
  </script>
  <script>document.documentElement.classList.add('js-motion');</script>
  <link rel="stylesheet" href="/assets/css/app.css">
  <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
  <script src="https://unpkg.com/htmx.org@1.9.12" defer></script>
  <script type="application/ld+json">
  <?= json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'Dentist',
    'name' => $settings['name'] ?? '',
    'telephone' => $settings['phone'] ?? '',
    'email' => $settings['email'] ?? '',
    'url' => $base ?: $canonUrl,
    'address' => [
      '@type' => 'PostalAddress',
      'streetAddress' => $settings['address_line'] ?? '',
      'addressLocality' => $settings['suburb'] ?? '',
      'addressRegion' => $settings['state'] ?? 'VIC',
      'postalCode' => $settings['postcode'] ?? '',
      'addressCountry' => 'AU',
    ],
  ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) ?>
  </script>
</head>
<body class="bg-paper text-ink font-sans antialiased">
  <a class="skip-link" href="#main">Skip to content</a>
  <?php include BASE_PATH . '/templates/public/partials/header.php'; ?>

  <main id="main">
    <?php foreach (flashes() as $f): ?>
      <div class="max-w-6xl mx-auto px-5 mt-4">
        <div class="flash flash-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
      </div>
    <?php endforeach; ?>
    <?= $content ?? '' ?>
  </main>

  <?php include BASE_PATH . '/templates/public/partials/footer.php'; ?>
  <?php include BASE_PATH . '/templates/public/partials/callback_drawer.php'; ?>
  <?php include BASE_PATH . '/templates/public/partials/mobile_bar.php'; ?>

  <script src="/assets/js/app.js" defer></script>
</body>
</html>
