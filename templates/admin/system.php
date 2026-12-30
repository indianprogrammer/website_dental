<div class="mb-6">
  <p class="text-xs uppercase tracking-[0.18em] text-tide font-semibold">Maintenance</p>
  <h1 class="font-serif text-3xl font-semibold mt-1">System tools</h1>
</div>

<div class="grid lg:grid-cols-2 gap-6 max-w-6xl">
  <section class="bg-white rounded-2xl border border-line p-6">
    <h2 class="font-serif text-xl font-semibold mb-3">SEO health check</h2>
    <div class="space-y-3">
      <?php foreach ($checks as $c): ?>
        <div class="flex items-start gap-3 text-sm">
          <span class="<?= $c['ok'] ? 'text-tide' : 'text-coral' ?> font-bold"><?= $c['ok'] ? '✓' : '!' ?></span>
          <div><p class="font-semibold"><?= e($c['label']) ?></p><p class="text-xs text-muted"><?= e($c['detail']) ?></p></div>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="flex flex-wrap gap-3 mt-5 text-sm">
      <a class="text-tide underline" href="/robots.txt" target="_blank">robots.txt ↗</a>
      <a class="text-tide underline" href="/sitemap.xml" target="_blank">sitemap.xml ↗</a>
    </div>
  </section>

  <section class="bg-white rounded-2xl border border-line p-6 space-y-5">
    <div>
      <h2 class="font-serif text-xl font-semibold mb-1">Cache</h2>
      <p class="text-xs text-muted mb-3">Settings, content and public query fragments are cached. Saving any admin form purges the cache automatically.</p>
      <form method="post" action="/admin/system/cache"><?= Csrf::field() ?><button class="btn btn-outline btn-sm" type="submit">Purge cache now</button></form>
    </div>
    <div class="border-t border-line pt-5">
      <h2 class="font-serif text-xl font-semibold mb-1">Database backup</h2>
      <p class="text-xs text-muted mb-3">Create a WAL-safe SQLite snapshot in <code>data/backups/</code>.</p>
      <div class="flex flex-wrap gap-3">
        <form method="post" action="/admin/system/backup"><?= Csrf::field() ?><button class="btn btn-primary btn-sm" type="submit">Create backup</button></form>
        <?php if ($backups): ?><a class="btn btn-outline btn-sm" href="/admin/system/backup/latest">Download latest backup</a><?php endif; ?>
      </div>
      <?php if ($backups): ?>
        <ul class="mt-3 text-xs text-muted space-y-1">
          <?php foreach (array_slice($backups, 0, 5) as $b): ?><li><?= e($b['name']) ?> · <?= number_format((int)$b['size'] / 1024) ?> KB · <?= e(gmdate('Y-m-d H:i', $b['time'])) ?> UTC</li><?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
    <div class="border-t border-line pt-5">
      <h2 class="font-serif text-xl font-semibold mb-3">Change your password</h2>
      <form method="post" action="/admin/system/password" class="space-y-3">
        <?= Csrf::field() ?>
        <input class="form-input" type="password" name="new_password" placeholder="New password (min 8 characters)" required minlength="8" autocomplete="new-password">
        <input class="form-input" type="password" name="confirm_password" placeholder="Confirm new password" required minlength="8" autocomplete="new-password">
        <button class="btn btn-outline btn-sm" type="submit">Update password</button>
      </form>
    </div>
  </section>
</div>

<section class="bg-white rounded-2xl border border-line p-6 max-w-6xl mt-6">
  <h2 class="font-serif text-xl font-semibold mb-4">Recent audit log</h2>
  <div class="overflow-x-auto">
    <table class="admin-table">
      <thead><tr><th>Time (UTC)</th><th>User</th><th>Action</th><th>Entity</th><th>Details</th></tr></thead>
      <tbody>
        <?php foreach ($auditLogs as $a): ?>
          <tr>
            <td class="whitespace-nowrap text-xs text-muted"><?= e($a['created_at']) ?></td>
            <td><?= e($a['user_name'] ?: 'System') ?></td>
            <td class="font-semibold"><?= e($a['action']) ?></td>
            <td class="text-xs text-muted"><?= e($a['entity_type']) ?><?= $a['entity_id'] ? ' #' . (int)$a['entity_id'] : '' ?></td>
            <td class="text-xs text-muted font-mono max-w-sm truncate"><?= e($a['meta_json']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
