<?php $user = Auth::user(); ?>
<!doctype html>
<html lang="<?= e(site_setting('site_lang', 'en-US')) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <link rel="icon" href="/favicon.svg" type="image/svg+xml">
  <title><?= e($pageTitle ?? 'Admin') ?> · <?= e(clinic()['name'] ?? '') ?></title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = { theme: { extend: { colors: { ink:'#13212a', tide:'#0f4c5c', muted:'#5a6a72', line:'#e5ddd3', paper:'#faf8f5' },
      fontFamily: { serif:['"Source Serif 4"','Georgia','serif'], sans:['"DM Sans"','system-ui','sans-serif'] } } } }
  </script>
  <link rel="stylesheet" href="/assets/css/app.css">
  <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="font-sans text-ink antialiased">
<div class="admin-shell" x-data="{ navOpen: false }">
  <aside class="admin-side" :class="{ 'open': navOpen }">
    <div class="px-5 py-6 border-b border-white/10 flex items-center justify-between">
      <a href="/admin" class="text-white font-serif text-lg leading-tight">
        <span class="block">✳ <?= e(clinic()['name'] ?? 'Clinic') ?></span>
        <span class="block text-[10px] uppercase tracking-[0.2em] text-white/50 font-sans mt-1">Admin panel</span>
      </a>
      <button class="lg:hidden text-white text-xl" @click="navOpen=false" aria-label="Close menu">×</button>
    </div>
    <?php
    $uri = request_path();
    $nav = [
      ['/admin', 'Dashboard'],
      ['/admin/leads', 'Leads'],
      ['/admin/appointments', 'Appointments'],
      ['/admin/treatments', 'Treatments'],
      ['/admin/practitioners', 'Practitioners'],
      ['/admin/faqs', 'FAQs'],
      ['/admin/content', 'Site content'],
    ];
    if ($user && $user['role'] === 'owner') {
      $nav[] = ['/admin/seo', 'SEO & metadata'];
      $nav[] = ['/admin/settings', 'Clinic settings'];
      $nav[] = ['/admin/users', 'Users & roles'];
      $nav[] = ['/admin/system', 'System tools'];
    }
    ?>
    <nav class="py-4 flex-1">
      <?php foreach ($nav as [$href, $label]): ?>
        <a href="<?= e($href) ?>" class="<?= $uri === $href || str_starts_with($uri, $href . '/') ? 'active' : '' ?>"><?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="p-4 border-t border-white/10 text-xs space-y-2">
      <p class="text-white/80 font-semibold"><?= e($user['name'] ?? '') ?></p>
      <p class="text-white/45 uppercase tracking-wider"><?= e($user['role'] ?? '') ?></p>
      <div class="flex gap-3 pt-2">
        <a class="text-white/70 hover:text-white" href="/" target="_blank">View site ↗</a>
        <form method="post" action="/admin/logout"><?= Csrf::field() ?><button class="text-white/70 hover:text-white" type="submit">Log out</button></form>
      </div>
    </div>
  </aside>

  <main class="admin-main" @click.outside="navOpen=false">
    <div class="lg:hidden flex items-center justify-between bg-white border-b border-line px-5 py-3">
      <button class="text-xl" @click="navOpen=true" aria-label="Open menu">☰</button>
      <span class="font-semibold"><?= e($pageTitle ?? 'Admin') ?></span>
    </div>
    <div class="max-w-7xl mx-auto px-5 lg:px-8 py-8">
      <?php foreach (flashes() as $f): ?>
        <div class="flash flash-<?= e($f['type']) ?> mb-5"><?= e($f['message']) ?></div>
      <?php endforeach; ?>
      <?= $content ?? '' ?>
    </div>
  </main>
</div>
</body>
</html>
