<?php $p = $practitioner ?? []; $isEdit = !empty($p['id']); ?>
<div class="mb-5"><a class="text-sm text-tide hover:underline" href="/admin/practitioners">← Back to practitioners</a></div>
<h1 class="font-serif text-3xl font-semibold mb-6"><?= $isEdit ? 'Edit practitioner' : 'New practitioner' ?></h1>
<form method="post" action="<?= $isEdit ? '/admin/practitioners/'.(int)$p['id'].'/edit' : '/admin/practitioners/new' ?>" enctype="multipart/form-data" class="bg-white rounded-2xl border border-line p-6 space-y-4 max-w-4xl">
  <?= Csrf::field() ?>
  <div class="grid sm:grid-cols-2 gap-4">
    <div><label class="form-label">Name *</label><input class="form-input" name="name" required value="<?= e((string)($p['name'] ?? '')) ?>"></div>
    <div><label class="form-label">Role</label><input class="form-input" name="role" value="<?= e((string)($p['role'] ?? '')) ?>"></div>
    <div><label class="form-label">Dental Council / State registration number</label><input class="form-input" name="registration_ref" value="<?= e((string)($p['registration_ref'] ?? '')) ?>"></div>
    <div><label class="form-label">Sort order</label><input class="form-input" name="sort_order" type="number" value="<?= e((string)($p['sort_order'] ?? 0)) ?>"></div>
  </div>
  <div><label class="form-label">Bio (Markdown)</label><textarea class="form-input font-mono text-sm" name="bio_md" rows="8"><?= e((string)($p['bio_md'] ?? '')) ?></textarea></div>
  <div class="grid sm:grid-cols-2 gap-4 items-end">
    <div><label class="form-label">Photo (WebP/AVIF/JPG/PNG, max 5 MB)</label><input class="form-input" type="file" name="photo" accept="image/*"><?php if (!empty($p['photo_path'])): ?><input type="hidden" name="existing_photo_path" value="<?= e($p['photo_path']) ?>"><img src="<?= e($p['photo_path']) ?>" class="h-16 mt-2 rounded" alt="Current photo"><?php endif; ?></div>
    <div class="flex items-center gap-2 pb-2"><input id="active" type="checkbox" name="is_active" <?= ($p['is_active'] ?? 1) ? 'checked' : '' ?>><label for="active" class="text-sm font-medium">Active</label></div>
  </div>
  <button class="btn btn-primary" type="submit">Save practitioner</button>
</form>
