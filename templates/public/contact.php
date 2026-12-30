<?php
$hours = json_decode((string)($settings['hours_json'] ?? '{}'), true) ?: [];
$bannerEyebrow = 'Contact';
$bannerTitle = 'Get in touch';
$bannerText = "Call us, request a callback, or book online. We're here to help with bookings, fees, and urgent dental concerns.";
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
        <?php if (!empty($settings['map_url'])): ?><a class="btn btn-outline btn-sm mt-5" href="<?= e($settings['map_url']) ?>" target="_blank" rel="noopener">Open in Google Maps ↗</a><?php endif; ?>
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
      <h2 class="font-serif text-2xl font-semibold mt-1">We'll call you back</h2>
      <p class="text-sm text-muted mt-2 mb-6">Fill in your details and preferred call window. For urgent pain or injury, please call us directly.</p>
      <?php
      $formType = 'contact';
      $defaultTreatment = '';
      $priority = 'normal';
      $compact = false;
      $btnText = 'Request a callback';
      include __DIR__ . '/partials/lead_form.php';
      ?>
    </div>
  </div>
</section>
