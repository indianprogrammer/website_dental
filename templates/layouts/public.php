<?php
$settings = $settings ?? clinic();
$seoContext = [
    'pageTitle'   => $pageTitle ?? '',
    'metaDesc'    => $metaDesc ?? '',
    'canonical'   => $canonical ?? request_path(),
    'robots'      => $robots ?? '',
    'og_type'     => $ogType ?? '',
    'breadcrumbs' => $breadcrumbs ?? [],
    'faqs'        => $faqs ?? [],
    'treatment'   => $treatment ?? null,
    'route'       => request_path(),
];
$seo = $seo ?? seo_meta($seoContext);
$schema = $schema ?? structured_data($seoContext);
?>
<!doctype html>
<html lang="<?= e(site_setting('site_lang', 'en-US')) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($seo['title']) ?></title>
  <meta name="description" content="<?= e($seo['desc']) ?>">
  <link rel="icon" href="/favicon.svg" type="image/svg+xml">
  <?php include BASE_PATH . '/templates/public/partials/seo_head.php'; ?>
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
</head>
<body class="bg-paper text-ink font-sans antialiased">
  <?php if (site_setting('gtm_id') !== ''): ?><noscript><iframe src="https://www.googletagmanager.com/ns.html?id=<?= e(site_setting('gtm_id')) ?>" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript><?php endif; ?>
  <a class="skip-link" href="#main"><?= e(content('skip_link', 'Skip to content')) ?></a>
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
  <?php if (site_flag('show_callback_drawer')) include BASE_PATH . '/templates/public/partials/callback_drawer.php'; ?>
  <?php if (site_flag('show_mobile_bar')) include BASE_PATH . '/templates/public/partials/mobile_bar.php'; ?>

  <script src="/assets/js/app.js" defer></script>
  <?= site_setting('body_scripts') ?>
</body>
</html>
