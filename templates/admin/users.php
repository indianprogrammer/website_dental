<div class="flex flex-wrap items-end justify-between gap-4 mb-6">
  <div><p class="text-xs uppercase tracking-[0.18em] text-tide font-semibold">Access control</p><h1 class="font-serif text-3xl font-semibold mt-1">Users &amp; roles</h1></div>
  <a class="btn btn-primary btn-sm" href="#new-user">+ Add user</a>
</div>

<div class="space-y-4 max-w-5xl">
  <?php foreach ($users as $u): ?>
    <details class="bg-white rounded-2xl border border-line">
      <summary class="cursor-pointer px-6 py-4 flex flex-wrap items-center justify-between gap-3 list-none">
        <div>
          <span class="font-semibold"><?= e($u['name']) ?></span>
          <span class="text-xs text-muted ml-2"><?= e($u['email']) ?></span>
        </div>
        <div class="flex items-center gap-3 text-xs">
          <span class="px-2 py-1 rounded-full bg-mist text-tide font-semibold uppercase tracking-wider"><?= e($u['role']) ?></span>
          <span class="<?= $u['active'] ? 'text-tide' : 'text-coral' ?> font-semibold"><?= $u['active'] ? 'Active' : 'Disabled' ?></span>
          <span class="text-muted">Edit ▾</span>
        </div>
      </summary>
      <div class="px-6 pb-6 pt-4 border-t border-line">
        <form method="post" action="/admin/users" class="grid sm:grid-cols-2 gap-4">
          <?= Csrf::field() ?>
          <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
          <div><label class="form-label">Name</label><input class="form-input" name="name" required value="<?= e($u['name']) ?>"></div>
          <div><label class="form-label">Email</label><input class="form-input" type="email" name="email" required value="<?= e($u['email']) ?>"></div>
          <div><label class="form-label">Role</label><select class="form-input" name="role">
            <option value="owner" <?= $u['role'] === 'owner' ? 'selected' : '' ?>>Owner (full settings &amp; SEO)</option>
            <option value="reception" <?= $u['role'] === 'reception' ? 'selected' : '' ?>>Reception (leads, appointments, content)</option>
          </select></div>
          <div><label class="form-label">New password (leave blank to keep)</label><input class="form-input" type="password" name="password" autocomplete="new-password" minlength="8" placeholder="At least 8 characters"></div>
          <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="active" value="1" <?= $u['active'] ? 'checked' : '' ?>> Account active</label>
          <div class="flex items-center gap-3 sm:justify-end"><button class="btn btn-primary btn-sm" type="submit">Save user</button></div>
        </form>
        <form method="post" action="/admin/users/<?= (int)$u['id'] ?>/delete" class="mt-3 pt-3 border-t border-line flex items-center justify-between">
          <?= Csrf::field() ?>
          <span class="text-xs text-muted">Last login: <?= e(fmt_date($u['last_login_at'] ?: '')) ?></span>
          <button class="text-coral text-sm hover:underline" type="submit" onclick="return confirm('Delete this user?')">Delete user</button>
        </form>
      </div>
    </details>
  <?php endforeach; ?>
</div>

<section id="new-user" class="bg-white rounded-2xl border border-line p-6 max-w-5xl mt-8">
  <h2 class="font-serif text-xl font-semibold mb-4">Add a new user</h2>
  <form method="post" action="/admin/users" class="grid sm:grid-cols-2 gap-4">
    <?= Csrf::field() ?>
    <div><label class="form-label">Name *</label><input class="form-input" name="name" required></div>
    <div><label class="form-label">Email *</label><input class="form-input" type="email" name="email" required></div>
    <div><label class="form-label">Role</label><select class="form-input" name="role">
      <option value="reception">Reception (leads, appointments, content)</option>
      <option value="owner">Owner (full settings &amp; SEO)</option>
    </select></div>
    <div><label class="form-label">Password * (min 8 characters)</label><input class="form-input" type="password" name="password" required autocomplete="new-password" minlength="8"></div>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="active" value="1" checked> Account active</label>
    <div class="sm:col-span-2"><button class="btn btn-primary btn-sm" type="submit">Create user</button></div>
  </form>
</section>
