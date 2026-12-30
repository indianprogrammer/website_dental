<?php
$hours = json_decode((string)($settings['hours_json'] ?? '{}'), true) ?: [];
$bannerEyebrow = content('contact_banner_eyebrow');
$bannerTitle = content('contact_banner_title');
$bannerText = content('contact_banner_text');
$bannerBg = 'bg-clinic';
include __DIR__ . '/partials/page_banner.php';
?>
<section class="max-w-6xl mx-auto px-5 py-14">
  <div class="grid lg:grid-cols-12 gap-8 items-start">
    <div class="lg:col-span-5 space-y-5 reveal">
      <div class="card">
        <h2 class="font-serif text-xl font-semibold">Clinic details</h2>
        <ul class="mt-4 space-y-3 text-sm">
          <li><span class="text-muted block text-xs uppercase tracking-wider">Address</span><?= e($settings['address_line']) ?>, <?= e($settings['suburb']) ?> <?= e($settings['state']) ?> <?= e($settings['postcode']) ?></li>
          <li><span class="text-muted block text-xs uppercase tracking-wider">Phone</span><a class="text-tide font-semibold" href="tel:<?= e(clean_phone((string)$settings['phone'])) ?>"><?= e($settings['phone']) ?></a></li>
          <?php if (!empty($settings['emergency_phone'])): ?><li><span class="text-muted block text-xs uppercase tracking-wider">Emergency</span><a class="text-tide font-semibold" href="tel:<?= e(clean_phone((string)$settings['emergency_phone'])) ?>"><?= e($settings['emergency_phone']) ?></a></li><?php endif; ?>
          <li><span class="text-muted block text-xs uppercase tracking-wider">Email</span><a class="text-tide font-semibold" href="mailto:<?= e($settings['email']) ?>"><?= e($settings['email']) ?></a></li>
        </ul>
        <div class="mt-5 flex flex-wrap gap-2">
          <?php
          $class = 'btn btn-primary btn-sm';
          $label = content('contact_navigate_cta');
          include __DIR__ . '/partials/navigate_button.php';
          ?>
        </div>
      </div>
      <div class="card">
        <h2 class="font-serif text-xl font-semibold">Opening hours</h2>
        <table class="w-full text-sm mt-3">
          <?php foreach ($hours as $day => $time): ?>
            <tr class="border-b border-line last:border-0"><td class="py-1.5 text-muted"><?= e($day) ?></td><td class="py-1.5 text-right"><?= e($time) ?></td></tr>
          <?php endforeach; ?>
        </table>
      </div>
    </div>
    <div class="lg:col-span-7 card reveal" style="--d:100ms">
      <p class="eyebrow">Quick callback</p>
      <h2 class="font-serif text-2xl font-semibold mt-1"><?= e(content('contact_callback_title')) ?></h2>
      <p class="text-sm text-muted mt-2 mb-6"><?= e(content('contact_callback_text')) ?></p>
      <?php
      $formType = 'contact';
      $defaultTreatment = '';
      $priority = 'normal';
      $compact = false;
      $btnText = content('nav_callback');
      include __DIR__ . '/partials/lead_form.php';
      ?>
    </div>
  </div>
</section>

<?php if (site_flag('map_enabled')):
  $map = clinic_map_url($settings);
  $clinicAddress = clinic_address($settings);
?>
<section class="max-w-6xl mx-auto px-5 pb-14 reveal" id="clinic-map">
  <div class="card p-0 overflow-hidden">
    <div class="p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <p class="eyebrow">Find us</p>
        <h2 class="font-serif text-2xl font-semibold mt-1"><?= e(content('contact_map_title')) ?></h2>
        <p class="text-sm text-muted mt-1"><?= e($clinicAddress) ?></p>
      </div>
      <div class="flex flex-wrap gap-2">
        <?php
        $class = 'btn btn-primary btn-sm';
        $label = content('contact_navigate_cta');
        include __DIR__ . '/partials/navigate_button.php';
        ?>
        <a class="btn btn-outline btn-sm" href="<?= e($map['google']) ?>" target="_blank" rel="noopener"><?= e(content('contact_maps_cta')) ?></a>
      </div>
    </div>
    <div class="map-frame">
      <iframe title="Map showing <?= e($settings['name']) ?> at <?= e($clinicAddress) ?>"
              src="<?= e($map['embed']) ?>"
              loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
    </div>
  </div>
</section>
<?php endif; ?>
