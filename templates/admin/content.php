<?php
$defs = content_defaults();
$first = true;
?>
<div class="flex flex-wrap items-end justify-between gap-4 mb-6">
  <div>
    <p class="text-xs uppercase tracking-[0.18em] text-tide font-semibold">CMS</p>
    <h1 class="font-serif text-3xl font-semibold mt-1">Site content</h1>
    <p class="text-sm text-muted mt-1">Edit every heading, paragraph, button and notice on the public site. Tokens like <code>{clinic}</code>, <code>{suburb}</code>, <code>{phone}</code>, <code>{email}</code> and <code>{currency}</code> auto-fill from Clinic settings.</p>
  </div>
  <button class="btn btn-primary btn-sm" type="submit" form="content-form">Save all content</button>
</div>

<form id="content-form" method="post" action="/admin/content" class="space-y-4 max-w-5xl">
  <?= Csrf::field() ?>
  <?php foreach ($groups as $groupName => $keys): ?>
    <details class="bg-white rounded-2xl border border-line" <?= $first ? 'open' : '' ?>>
      <summary class="cursor-pointer px-6 py-4 font-serif text-xl font-semibold list-none flex items-center justify-between">
        <span><?= e($groupName) ?></span><span class="text-tide text-sm font-sans font-medium">Toggle ▾</span>
      </summary>
      <div class="px-6 pb-6 pt-2 border-t border-line space-y-4">
        <?php foreach ($keys as $key):
          [$label, $type] = $defs[$key];
          $val = (string)($values[$key] ?? '');
        ?>
          <div>
            <label class="form-label" for="c-<?= e($key) ?>"><?= e($label) ?></label>
            <?php if (in_array($type, ['textarea','lines','markdown'], true)): ?>
              <textarea class="form-input font-mono text-xs" id="c-<?= e($key) ?>" name="content[<?= e($key) ?>]" rows="<?= $type === 'markdown' ? 10 : ($type === 'lines' ? 4 : 3) ?>"><?= e($val) ?></textarea>
            <?php else: ?>
              <input class="form-input" id="c-<?= e($key) ?>" name="content[<?= e($key) ?>]" value="<?= e($val) ?>">
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </details>
    <?php $first = false; ?>
  <?php endforeach; ?>
  <div><button class="btn btn-primary" type="submit">Save all content</button></div>
</form>

<?php if (Auth::role() === 'owner'): ?>
  <form method="post" action="/admin/content/reset" class="max-w-5xl mt-8 pt-6 border-t border-line flex flex-wrap items-center justify-between gap-4">
    <?= Csrf::field() ?>
    <p class="text-xs text-muted">Need to undo edits? Restore all public copy to its factory defaults.</p>
    <button class="btn btn-outline btn-sm" type="submit" onclick="return confirm('Reset all site content to defaults?')">Reset all content</button>
  </form>
<?php endif; ?>
