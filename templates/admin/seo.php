<?php
$groups = site_setting_groups();
function seo_field(string $key, array $spec, array $cfg): void
{
    [$label, $type, $hint] = $spec;
    $val = (string)($cfg[$key] ?? '');
    echo '<div>';
    if ($type === 'checkbox') {
        echo '<input type="hidden" name="site[' . e($key) . ']" value="0">';
        echo '<label class="flex items-center gap-2 text-sm font-medium"><input type="checkbox" name="site[' . e($key) . ']" value="1" ' . (!empty($val) ? 'checked' : '') . '>' . e($label) . '</label>';
    } else {
        echo '<label class="form-label">' . e($label) . '</label>';
        if ($type === 'textarea') {
            echo '<textarea class="form-input font-mono text-xs" name="site[' . e($key) . ']" rows="3">' . e($val) . '</textarea>';
        } elseif (str_starts_with($type, 'select:')) {
            $opts = explode(',', substr($type, 7));
            echo '<select class="form-input" name="site[' . e($key) . ']">';
            foreach ($opts as $opt) echo '<option value="' . e($opt) . '" ' . ($val === $opt ? 'selected' : '') . '>' . e($opt) . '</option>';
            echo '</select>';
        } else {
            $inputType = $type === 'number' ? 'number' : ($type === 'email' ? 'email' : 'text');
            echo '<input class="form-input" type="' . $inputType . '" name="site[' . e($key) . ']" value="' . e($val) . '">';
        }
    }
    if ($hint !== '') echo '<p class="text-xs text-muted mt-1">' . e($hint) . '</p>';
    echo '</div>';
}
?>
<div class="flex flex-wrap items-end justify-between gap-4 mb-6">
  <div><p class="text-xs uppercase tracking-[0.18em] text-tide font-semibold">Search optimisation</p><h1 class="font-serif text-3xl font-semibold mt-1">SEO &amp; metadata</h1></div>
  <button class="btn btn-primary btn-sm" type="submit" form="seo-form">Save SEO settings</button>
</div>

<section class="bg-white rounded-2xl border border-line p-6 mb-8 max-w-5xl">
  <h2 class="font-serif text-xl font-semibold mb-4">SEO health check</h2>
  <div class="grid sm:grid-cols-2 gap-3">
    <?php foreach ($checks as $c): ?>
      <div class="flex items-start gap-3 rounded-xl border border-line p-3 text-sm">
        <span class="<?= $c['ok'] ? 'text-tide' : 'text-coral' ?> font-bold"><?= $c['ok'] ? '✓' : '!' ?></span>
        <div><p class="font-semibold"><?= e($c['label']) ?></p><p class="text-xs text-muted mt-0.5"><?= e($c['detail']) ?></p></div>
      </div>
    <?php endforeach; ?>
  </div>
  <p class="text-xs text-muted mt-4">Live endpoints: <a class="text-tide underline" href="/robots.txt" target="_blank">/robots.txt</a> · <a class="text-tide underline" href="/sitemap.xml" target="_blank">/sitemap.xml</a> · structured data <a class="text-tide underline" href="https://search.google.com/test/rich-results" target="_blank" rel="noopener">Rich Results Test ↗</a></p>
</section>

<form id="seo-form" method="post" action="/admin/seo" class="space-y-6 max-w-5xl">
  <?= Csrf::field() ?>
  <?php foreach ($groups as $groupName => $fields): ?>
    <section class="bg-white rounded-2xl border border-line p-6">
      <h2 class="font-serif text-xl font-semibold mb-4"><?= e($groupName) ?></h2>
      <div class="grid sm:grid-cols-2 gap-4">
        <?php foreach ($fields as $key => $spec) seo_field($key, $spec, $settings); ?>
      </div>
    </section>
  <?php endforeach; ?>
  <div><button class="btn btn-primary" type="submit">Save SEO settings</button></div>
</form>

<section class="max-w-5xl mt-10">
  <h2 class="font-serif text-2xl font-semibold mb-1">Per-page metadata</h2>
  <p class="text-sm text-muted mb-5">Override page titles, descriptions, Open Graph images, canonical URLs and robots directives for any route. Blank fields inherit the site defaults or the page's built-in metadata. Treatment detail pages have their own SEO fields under Treatments.</p>
  <form method="post" action="/admin/seo/page" class="bg-white rounded-2xl border border-line overflow-x-auto">
    <?= Csrf::field() ?>
    <table class="admin-table">
      <thead><tr><th>Route</th><th>Meta title</th><th>Meta description</th><th>OG image</th><th>Robots</th><th>Canonical path</th><th>Remove</th></tr></thead>
      <tbody>
        <?php $i = 0; foreach ($pages as $route => $p): ?>
          <tr>
            <input type="hidden" name="pages[<?= $i ?>][route]" value="<?= e($route) ?>">
            <td class="font-mono text-xs whitespace-nowrap"><?= e($route) ?></td>
            <td><input class="form-input text-xs" name="pages[<?= $i ?>][meta_title]" value="<?= e((string)$p['meta_title']) ?>" placeholder="Default"></td>
            <td><input class="form-input text-xs" name="pages[<?= $i ?>][meta_desc]" value="<?= e((string)$p['meta_desc']) ?>" placeholder="Default"></td>
            <td><input class="form-input text-xs" name="pages[<?= $i ?>][og_image]" value="<?= e((string)$p['og_image']) ?>" placeholder="Site default"></td>
            <td><select class="form-input text-xs" name="pages[<?= $i ?>][robots]">
              <?php foreach ([''=>'Default','index,follow'=>'index,follow','noindex,follow'=>'noindex,follow','noindex,nofollow'=>'noindex,nofollow','index,nofollow'=>'index,nofollow'] as $v => $l): ?>
                <option value="<?= e($v) ?>" <?= (string)$p['robots'] === $v ? 'selected' : '' ?>><?= e($l) ?></option>
              <?php endforeach; ?>
            </select></td>
            <td><input class="form-input text-xs" name="pages[<?= $i ?>][canonical]" value="<?= e((string)$p['canonical']) ?>" placeholder="<?= e($route) ?>"></td>
            <td><?php if (!isset(page_seo_defaults()[$route])): ?><label class="flex items-center gap-1 text-xs"><input type="checkbox" name="delete_routes[]" value="<?= e($route) ?>"> Delete</label><?php endif; ?></td>
          </tr>
        <?php $i++; endforeach; ?>
      </tbody>
    </table>
    <div class="p-4 flex flex-wrap gap-3 border-t border-line"><button class="btn btn-primary btn-sm" type="submit" name="action" value="save">Save all pages</button><button class="btn btn-outline btn-sm" type="submit" formaction="/admin/seo/page/delete">Delete checked overrides</button></div>
  </form>

  <form method="post" action="/admin/seo/page" class="bg-white rounded-2xl border border-line p-6 mt-5 grid sm:grid-cols-2 gap-4 max-w-5xl">
    <?= Csrf::field() ?>
    <div class="sm:col-span-2"><h3 class="font-serif text-lg font-semibold">Add / override another route</h3></div>
    <div><label class="form-label">Route</label><input class="form-input" name="route" placeholder="/treatments/dental-implants" required></div>
    <div><label class="form-label">Meta title</label><input class="form-input" name="meta_title" placeholder="Page title | Clinic"></div>
    <div><label class="form-label">Meta description</label><input class="form-input" name="meta_desc" placeholder="150–160 characters"></div>
    <div><label class="form-label">OG image path / URL</label><input class="form-input" name="og_image" placeholder="Optional"></div>
    <div><label class="form-label">Robots</label><select class="form-input" name="robots">
      <option value="">Default</option><option value="index,follow">index,follow</option><option value="noindex,follow">noindex,follow</option><option value="noindex,nofollow">noindex,nofollow</option>
    </select></div>
    <div><label class="form-label">Canonical path</label><input class="form-input" name="canonical" placeholder="Optional"></div>
    <div class="sm:col-span-2"><button class="btn btn-primary btn-sm" type="submit">Save page metadata</button></div>
  </form>
</section>
