<?php $settings = $settings ?? clinic(); ?>
<div class="mobile-bar lg:hidden">
  <a class="mobile-call" href="tel:<?= e(clean_phone((string)$settings['phone'])) ?>">Call <?= e($settings['phone']) ?></a>
  <button class="mobile-callback" type="button" x-data @click="$dispatch('open-callback')">Request callback</button>
</div>
