<?php
$hours = json_decode((string)($settings['hours_json'] ?? '{}'), true) ?: [];
$socials = json_decode((string)($settings['socials_json'] ?? '{}'), true) ?: [];
?>
<div class="flex flex-wrap items-end justify-between gap-4 mb-6">
  <div><p class="text-xs uppercase tracking-[0.18em] text-tide font-semibold">Owner settings</p><h1 class="font-serif text-3xl font-semibold mt-1">Clinic profile</h1></div>
  <?php if (Auth::role() !== 'owner'): ?><span class="text-sm text-muted">Read-only — owner access required to save.</span><?php endif; ?>
</div>
<form method="post" action="/admin/settings" class="bg-white rounded-2xl border border-line p-6 space-y-6 max-w-4xl">
  <?= Csrf::field() ?>
  <div class="grid sm:grid-cols-2 gap-4">
    <?php
    $fields = [
      ['name','Clinic name'], ['abn','ABN'], ['phone','Phone'], ['emergency_phone','Emergency phone'],
      ['email','Email'], ['address_line','Street address'], ['suburb','Suburb'], ['state','State'],
      ['postcode','Postcode'], ['booking_url','Booking URL (PMS deep-link)'], ['map_url','Google Maps URL'],
    ];
    foreach ($fields as [$key, $label]): ?>
      <div><label class="form-label"><?= e($label) ?></label><input class="form-input" name="<?= e($key) ?>" value="<?= e((string)($settings[$key] ?? '')) ?>"></div>
    <?php endforeach; ?>
  </div>
  <div>
    <h2 class="font-serif text-lg font-semibold mb-3">Opening hours</h2>
    <div class="grid sm:grid-cols-2 gap-3">
      <?php foreach (['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'] as $day): ?>
        <div><label class="form-label"><?= e($day) ?></label><input class="form-input" name="hours[<?= e($day) ?>]" value="<?= e((string)($hours[$day] ?? '')) ?>" placeholder="8:00 am – 6:00 pm"></div>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="grid sm:grid-cols-2 gap-4">
    <div><label class="form-label">Instagram URL</label><input class="form-input" name="instagram" value="<?= e((string)($socials['instagram'] ?? '')) ?>"></div>
    <div><label class="form-label">Facebook URL</label><input class="form-input" name="facebook" value="<?= e((string)($socials['facebook'] ?? '')) ?>"></div>
  </div>
  <?php if (Auth::role() === 'owner'): ?><button class="btn btn-primary" type="submit">Save settings &amp; purge cache</button><?php endif; ?>
</form>
