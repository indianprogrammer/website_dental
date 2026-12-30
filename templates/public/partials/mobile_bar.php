<?php $settings = $settings ?? clinic(); ?>
<div class="mobile-bar lg:hidden">
  <a class="mobile-call" href="tel:<?= e(clean_phone((string)$settings['phone'])) ?>"><?= e(content('mobile_call_label')) ?></a>
  <?php
  $class = 'mobile-nav';
  $label = content('mobile_nav_label');
  include __DIR__ . '/navigate_button.php';
  ?>
  <button class="mobile-callback" type="button" x-data @click="$dispatch('open-callback')"><?= e(content('mobile_callback_label')) ?></button>
</div>
