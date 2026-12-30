<?php $settings = $settings ?? clinic(); ?>
<div class="mobile-bar lg:hidden">
  <a class="mobile-call" href="tel:<?= e(clean_phone((string)$settings['phone'])) ?>">Call</a>
  <?php
  $class = 'mobile-nav';
  $label = 'Navigate';
  include __DIR__ . '/navigate_button.php';
  ?>
  <button class="mobile-callback" type="button" x-data @click="$dispatch('open-callback')">Callback</button>
</div>
