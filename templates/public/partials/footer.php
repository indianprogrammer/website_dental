<?php
$settings = $settings ?? clinic();
$hours = json_decode((string)($settings['hours_json'] ?? '{}'), true) ?: [];
?>
<footer class="bg-ink text-white/80 relative overflow-hidden mt-20 pb-24 lg:pb-0">
  <?= bg_photo('bg-clinic', 'dark') ?>
  <div class="relative z-10" data-depth="0.07">
  <div class="max-w-6xl mx-auto px-5 py-14 grid grid-cols-1 md:grid-cols-3 gap-10">
    <div class="reveal">
      <div class="flex items-center gap-3 mb-4">
        <span class="brand-mark bg-white/10 text-mist" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5.5c-2.1-1.4-5.2-1.7-6.7.5-1.5 2.2-.6 5.4.4 8.2.7 2 .9 4.3 2.1 4.8 1.3.5 2-1.5 2.5-3.3.4-1.4 1.1-2 1.7-2s1.3.6 1.7 2c.5 1.8 1.2 3.8 2.5 3.3 1.2-.5 1.4-2.8 2.1-4.8 1-2.8 1.9-6 .4-8.2-1.5-2.2-4.6-1.9-6.7-.5Z"/></svg></span>
        <span class="font-serif text-xl text-white"><?= e($settings['name']) ?></span>
      </div>
      <p class="text-sm leading-relaxed text-white/65 max-w-xs"><?= e(content('footer_blurb')) ?></p>
      <?php if (!empty($settings['registration_no'])): ?><p class="text-xs text-white/45 mt-4">Reg. <?= e($settings['registration_no']) ?></p><?php endif; ?>
    </div>
    <div class="reveal" style="--d:80ms">
      <h3 class="footer-title">Visit &amp; contact</h3>
      <ul class="space-y-2 text-sm">
        <li><?= e($settings['address_line']) ?>, <?= e($settings['suburb']) ?> <?= e($settings['state']) ?> <?= e($settings['postcode']) ?></li>
        <li><a class="footer-link" href="tel:<?= e(clean_phone((string)$settings['phone'])) ?>"><?= e($settings['phone']) ?></a></li>
        <?php if (!empty($settings['emergency_phone'])): ?><li>Emergency: <a class="footer-link" href="tel:<?= e(clean_phone((string)$settings['emergency_phone'])) ?>"><?= e($settings['emergency_phone']) ?></a></li><?php endif; ?>
        <li><a class="footer-link" href="mailto:<?= e($settings['email']) ?>"><?= e($settings['email']) ?></a></li>
        <?php if (clinic_address($settings) !== ''): ?>
          <li><?php $class = 'footer-link underline'; $label = 'Get directions ↗'; include __DIR__ . '/navigate_button.php'; ?></li>
        <?php endif; ?>
      </ul>
    </div>
    <div class="reveal" style="--d:160ms">
      <h3 class="footer-title">Opening hours</h3>
      <table class="text-sm w-full max-w-xs">
        <?php foreach ($hours as $day => $time): ?>
          <tr class="border-b border-white/10"><td class="py-1 text-white/70"><?= e($day) ?></td><td class="py-1 text-right"><?= e($time) ?></td></tr>
        <?php endforeach; ?>
      </table>
      <?php if (site_flag('show_booking')): ?><a class="btn btn-primary w-full mt-5" href="/book"><?= e(content('footer_book_cta')) ?></a><?php endif; ?>
      <?php if (!empty($settings['booking_url'])): ?>
        <a class="text-xs text-white/60 underline block text-center mt-3" href="<?= e($settings['booking_url']) ?>" target="_blank" rel="noopener"><?= e(content('footer_portal_cta')) ?></a>
      <?php endif; ?>
    </div>
  </div>
  <div class="border-t border-white/10">
    <div class="max-w-6xl mx-auto px-5 py-5 flex flex-col sm:flex-row justify-between gap-3 text-xs text-white/50">
      <span>© <?= date('Y') ?> <?= e($settings['name']) ?>. All rights reserved.</span>
      <span class="flex gap-5"><a class="footer-link" href="/privacy"><?= e(content('footer_privacy_label')) ?></a><?php if (site_flag('show_staff_login')): ?><a class="footer-link" href="/admin/login"><?= e(content('footer_staff_label')) ?></a><?php endif; ?></span>
    </div>
  </div>
  </div>
</footer>
