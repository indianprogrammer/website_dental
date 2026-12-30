<?php
$hours = json_decode((string)($settings['hours_json'] ?? '{}'), true) ?: [];
$socials = json_decode((string)($settings['socials_json'] ?? '{}'), true) ?: [];
$cfg = site_settings();
$owner = Auth::role() === 'owner';
?>
<div class="flex flex-wrap items-end justify-between gap-4 mb-6">
  <div><p class="text-xs uppercase tracking-[0.18em] text-tide font-semibold">Owner settings</p><h1 class="font-serif text-3xl font-semibold mt-1">Clinic settings</h1></div>
  <?php if (!$owner): ?><span class="text-sm text-muted">Read-only — owner access required to save.</span><?php endif; ?>
</div>
<form method="post" action="/admin/settings" class="space-y-6 max-w-5xl">
  <?= Csrf::field() ?>

  <section class="bg-white rounded-2xl border border-line p-6">
    <h2 class="font-serif text-xl font-semibold mb-4">Clinic identity &amp; contact</h2>
    <div class="grid sm:grid-cols-2 gap-4">
      <?php foreach ([
        ['name','Clinic name'], ['registration_no','GSTIN / clinic registration number'],
        ['phone','Phone'], ['emergency_phone','Emergency phone'],
        ['email','Email'], ['booking_url','Booking URL (patient portal)'],
      ] as [$key, $label]): ?>
        <div><label class="form-label"><?= e($label) ?></label><input class="form-input" name="<?= e($key) ?>" value="<?= e((string)($settings[$key] ?? '')) ?>"></div>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="bg-white rounded-2xl border border-line p-6">
    <h2 class="font-serif text-xl font-semibold mb-1">Address &amp; clinic map</h2>
    <p class="text-xs text-muted mb-4">Drives the embedded map on /contact, "Navigate to clinic" links on Android/iOS, structured data and calendar files.</p>
    <div class="grid sm:grid-cols-2 gap-4">
      <?php foreach ([
        ['address_line','Street address'], ['suburb','City / locality'],
        ['state','State / union territory'], ['postcode','PIN code'],
        ['map_url','Google Maps URL'], ['site[country_code]','Country code (ISO 2-letter)', 'country_code'],
        ['site[geo_latitude]','Latitude (optional)', 'geo_latitude'],
        ['site[geo_longitude]','Longitude (optional)', 'geo_longitude'],
        ['site[map_embed_url]','Custom map iframe URL (optional)', 'map_embed_url'],
      ] as $f):
        $key = $f[0]; $label = $f[1]; $cfgKey = $f[2] ?? null; ?>
        <div><label class="form-label"><?= e($label) ?></label><input class="form-input" name="<?= e($key) ?>" value="<?= e($cfgKey ? (string)($cfg[$cfgKey] ?? '') : (string)($settings[$key] ?? '')) ?>"></div>
      <?php endforeach; ?>
    </div>
    <input type="hidden" name="site[map_enabled]" value="0">
    <label class="flex items-center gap-2 text-sm mt-4"><input type="checkbox" name="site[map_enabled]" value="1" <?= !empty($cfg['map_enabled']) ? 'checked' : '' ?>> Show clinic map on the contact page</label>
  </section>

  <section class="bg-white rounded-2xl border border-line p-6">
    <h2 class="font-serif text-xl font-semibold mb-4">Opening hours</h2>
    <div class="grid sm:grid-cols-2 gap-3">
      <?php foreach (['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'] as $day): ?>
        <div><label class="form-label"><?= e($day) ?></label><input class="form-input" name="hours[<?= e($day) ?>]" value="<?= e((string)($hours[$day] ?? '')) ?>" placeholder="8:00 am – 6:00 pm or Closed"></div>
      <?php endforeach; ?>
    </div>
    <p class="text-xs text-muted mt-3">Used for displayed hours, JSON-LD openingHoursSpecification, and online booking slot generation.</p>
  </section>

  <section class="bg-white rounded-2xl border border-line p-6">
    <h2 class="font-serif text-xl font-semibold mb-4">Social profiles &amp; business listings</h2>
    <div class="grid sm:grid-cols-2 gap-4">
      <?php foreach (['instagram'=>'Instagram URL','facebook'=>'Facebook URL','linkedin'=>'LinkedIn URL','youtube'=>'YouTube URL','google_business'=>'Google Business Profile URL'] as $key => $label): ?>
        <div><label class="form-label"><?= e($label) ?></label><input class="form-input" name="<?= e($key) ?>" value="<?= e((string)($socials[$key] ?? '')) ?>"></div>
      <?php endforeach; ?>
    </div>
    <p class="text-xs text-muted mt-3">Added to schema.org <code>sameAs</code> for local SEO.</p>
  </section>

  <section class="bg-white rounded-2xl border border-line p-6">
    <h2 class="font-serif text-xl font-semibold mb-4">Localisation, prices &amp; booking rules</h2>
    <div class="grid sm:grid-cols-2 gap-4">
      <?php foreach ([
        ['site[site_lang]','HTML language code', 'site_lang'],
        ['site[site_locale]','Open Graph locale', 'site_locale'],
        ['site[timezone]','Clinic timezone', 'timezone'],
        ['site[booking_time_label]','Booking timezone label', 'booking_time_label'],
        ['site[currency_symbol]','Price symbol', 'currency_symbol'],
        ['site[currency_name]','Currency name', 'currency_name'],
        ['site[price_range]','Schema priceRange', 'price_range'],
        ['site[phone_placeholder]','Phone input placeholder', 'phone_placeholder'],
        ['site[booking_slot_minutes]','Booking slot length (minutes)', 'booking_slot_minutes'],
        ['site[booking_days_ahead]','Days available to book ahead', 'booking_days_ahead'],
      ] as [$name, $label, $key]): ?>
        <div><label class="form-label"><?= e($label) ?></label><input class="form-input" name="<?= e($name) ?>" value="<?= e((string)($cfg[$key] ?? '')) ?>"></div>
      <?php endforeach; ?>
    </div>
    <div class="flex flex-wrap gap-5 text-sm mt-4">
      <?php foreach (['booking_closed_sunday','show_booking','show_mobile_bar','show_callback_drawer','show_staff_login'] as $cbKey): ?>
        <input type="hidden" name="site[<?= e($cbKey) ?>]" value="0">
      <?php endforeach; ?>
      <label class="flex items-center gap-2"><input type="checkbox" name="site[booking_closed_sunday]" value="1" <?= !empty($cfg['booking_closed_sunday']) ? 'checked' : '' ?>> Closed Sundays</label>
      <label class="flex items-center gap-2"><input type="checkbox" name="site[show_booking]" value="1" <?= !empty($cfg['show_booking']) ? 'checked' : '' ?>> Enable online booking</label>
      <label class="flex items-center gap-2"><input type="checkbox" name="site[show_mobile_bar]" value="1" <?= !empty($cfg['show_mobile_bar']) ? 'checked' : '' ?>> Sticky mobile bar</label>
      <label class="flex items-center gap-2"><input type="checkbox" name="site[show_callback_drawer]" value="1" <?= !empty($cfg['show_callback_drawer']) ? 'checked' : '' ?>> Callback drawer</label>
      <label class="flex items-center gap-2"><input type="checkbox" name="site[show_staff_login]" value="1" <?= !empty($cfg['show_staff_login']) ? 'checked' : '' ?>> Staff login link in footer</label>
    </div>
  </section>

  <section class="bg-white rounded-2xl border border-line p-6">
    <h2 class="font-serif text-xl font-semibold mb-4">Notifications &amp; spam protection</h2>
    <div class="grid sm:grid-cols-2 gap-4">
      <?php foreach ([
        ['site[notify_email]','Lead notification email (fallback: CLINIC_NOTIFY_EMAIL)', 'notify_email'],
        ['site[turnstile_site_key]','Cloudflare Turnstile site key', 'turnstile_site_key'],
        ['site[turnstile_secret]','Cloudflare Turnstile secret key', 'turnstile_secret'],
      ] as [$name, $label, $key]): ?>
        <div><label class="form-label"><?= e($label) ?></label><input class="form-input" name="<?= e($name) ?>" value="<?= e((string)($cfg[$key] ?? '')) ?>"></div>
      <?php endforeach; ?>
    </div>
    <p class="text-xs text-muted mt-3">Leave Turnstile keys blank to disable. Database values override environment variables.</p>
  </section>

  <?php if ($owner): ?><div><button class="btn btn-primary" type="submit">Save settings &amp; purge cache</button></div><?php endif; ?>
</form>
