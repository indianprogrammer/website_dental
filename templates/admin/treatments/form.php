<?php $t = $treatment ?? []; $isEdit = !empty($t['id']); ?>
<div class="mb-5"><a class="text-sm text-tide hover:underline" href="/admin/treatments">← Back to treatments</a></div>
<h1 class="font-serif text-3xl font-semibold mb-6"><?= $isEdit ? 'Edit treatment' : 'New treatment' ?></h1>
<form method="post" action="<?= $isEdit ? '/admin/treatments/'.(int)$t['id'].'/edit' : '/admin/treatments/new' ?>" enctype="multipart/form-data" class="bg-white rounded-2xl border border-line p-6 space-y-4 max-w-4xl">
  <?= Csrf::field() ?>
  <div class="grid sm:grid-cols-2 gap-4">
    <div><label class="form-label">Title *</label><input class="form-input" name="title" required value="<?= e((string)($t['title'] ?? '')) ?>"></div>
    <div><label class="form-label">Slug</label><input class="form-input" name="slug" value="<?= e((string)($t['slug'] ?? '')) ?>" placeholder="auto-generated from title"></div>
    <div><label class="form-label">Category</label><input class="form-input" name="category" value="<?= e((string)($t['category'] ?? 'General')) ?>"></div>
    <div><label class="form-label">Price from (AUD)</label><input class="form-input" name="price_from_aud" type="number" min="0" value="<?= e((string)($t['price_from_aud'] ?? '')) ?>"></div>
  </div>
  <div><label class="form-label">Summary</label><textarea class="form-input" name="summary" rows="2"><?= e((string)($t['summary'] ?? '')) ?></textarea></div>
  <div><label class="form-label">Body (Markdown)</label><textarea class="form-input font-mono text-sm" name="body_md" rows="12"><?= e((string)($t['body_md'] ?? '')) ?></textarea></div>
  <div class="grid sm:grid-cols-2 gap-4">
    <div><label class="form-label">SEO title</label><input class="form-input" name="seo_title" value="<?= e((string)($t['seo_title'] ?? '')) ?>"></div>
    <div><label class="form-label">SEO description</label><input class="form-input" name="seo_desc" value="<?= e((string)($t['seo_desc'] ?? '')) ?>"></div>
  </div>
  <div class="grid sm:grid-cols-3 gap-4 items-end">
    <div><label class="form-label">Hero image (WebP/AVIF/JPG/PNG, max 5 MB)</label><input class="form-input" type="file" name="hero_image" accept="image/*"><?php if (!empty($t['hero_image'])): ?><input type="hidden" name="existing_hero_image" value="<?= e($t['hero_image']) ?>"><img src="<?= e($t['hero_image']) ?>" class="h-16 mt-2 rounded" alt="Current image"><?php endif; ?></div>
    <div><label class="form-label">Sort order</label><input class="form-input" name="sort_order" type="number" value="<?= e((string)($t['sort_order'] ?? 0)) ?>"></div>
    <div class="flex items-center gap-2 pb-2"><input id="pub" type="checkbox" name="is_published" <?= ($t['is_published'] ?? 1) ? 'checked' : '' ?>><label for="pub" class="text-sm font-medium">Published</label></div>
  </div>
  <button class="btn btn-primary" type="submit">Save treatment</button>
</form>
