<!doctype html>
<html lang="en-AU">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>Staff Login · <?= e(clinic()['name'] ?? '') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Source+Serif+4:opsz,wght@8..60,400;8..60,600&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = { theme: { extend: { colors: { ink:'#13212a', tide:'#0f4c5c', muted:'#5a6a72', line:'#e5ddd3', paper:'#faf8f5', sand:'#f1ece6' },
      fontFamily: { serif:['"Source Serif 4"','Georgia','serif'], sans:['"DM Sans"','system-ui','sans-serif'] } } } }
  </script>
  <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="bg-sand font-sans text-ink antialiased min-h-screen flex items-center justify-center p-5">
  <div class="w-full max-w-md bg-white rounded-2xl border border-line shadow-sm p-8 anim-rise">
    <div class="flex items-center gap-3 mb-6">
      <span class="brand-mark" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5.5c-2.1-1.4-5.2-1.7-6.7.5-1.5 2.2-.6 5.4.4 8.2.7 2 .9 4.3 2.1 4.8 1.3.5 2-1.5 2.5-3.3.4-1.4 1.1-2 1.7-2s1.3.6 1.7 2c.5 1.8 1.2 3.8 2.5 3.3 1.2-.5 1.4-2.8 2.1-4.8 1-2.8 1.9-6 .4-8.2-1.5-2.2-4.6-1.9-6.7-.5Z"/></svg></span>
      <div>
        <p class="font-serif text-xl font-semibold leading-tight"><?= e(clinic()['name'] ?? '') ?></p>
        <p class="text-xs uppercase tracking-[0.16em] text-muted">Staff portal</p>
      </div>
    </div>
    <?php foreach (flashes() as $f): ?><div class="flash flash-<?= e($f['type']) ?>"><?= e($f['message']) ?></div><?php endforeach; ?>
    <form method="post" action="/admin/login" class="space-y-4">
      <?= Csrf::field() ?>
      <div><label class="form-label" for="email">Email</label><input class="form-input" id="email" name="email" type="email" required autocomplete="username" autofocus></div>
      <div><label class="form-label" for="password">Password</label><input class="form-input" id="password" name="password" type="password" required autocomplete="current-password"></div>
      <button class="btn btn-primary w-full" type="submit">Sign in</button>
    </form>
    <p class="text-xs text-muted mt-6 text-center"><a class="underline" href="/">← Back to public website</a></p>
  </div>
</body>
</html>
