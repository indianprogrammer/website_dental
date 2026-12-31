<?php
$bannerEyebrow = $bannerEyebrow ?? '';
$bannerTitle = $bannerTitle ?? '';
$bannerText = $bannerText ?? '';
$bannerBg = $bannerBg ?? 'bg-clinic';
$bannerTone = $bannerTone ?? 'light';
?>
<section class="relative overflow-hidden border-b border-line">
  <?= bg_photo($bannerBg, $bannerTone, true) ?>
  <div class="relative z-10 max-w-6xl mx-auto px-5 py-12 lg:py-16" data-depth="0.12">
    <p class="eyebrow anim-rise"><?= e($bannerEyebrow) ?></p>
    <h1 class="font-serif text-4xl lg:text-5xl font-semibold mt-2 anim-rise" style="--d:80ms"><?= e($bannerTitle) ?></h1>
    <?php if ($bannerText): ?><p class="text-muted mt-4 max-w-2xl leading-relaxed anim-rise" style="--d:160ms"><?= e($bannerText) ?></p><?php endif; ?>
  </div>
</section>
