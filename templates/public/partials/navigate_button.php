<?php
/* Platform-aware "Navigate to clinic" link.
 * Android: geo: intent opens the installed maps app (Google Maps / Waze / etc.).
 * iOS: maps.apple.com universal link opens Apple Maps with directions.
 * Other devices: Google Maps directions in a new tab.
 * Set $class / $label before including; $settings is optional.
 */
$settings = $settings ?? clinic();
$map = clinic_map_url($settings);
$class = $class ?? 'btn btn-primary btn-sm';
$label = $label ?? 'Navigate to clinic';
?>
<a class="<?= e($class) ?> navigate-link" href="<?= e($map['directions']) ?>" target="_blank" rel="noopener"
   data-navigate
   data-nav-android="<?= e($map['android']) ?>"
   data-nav-ios="<?= e($map['ios']) ?>"
   data-nav-fallback="<?= e($map['directions']) ?>">
  <?= e($label) ?>
</a>
