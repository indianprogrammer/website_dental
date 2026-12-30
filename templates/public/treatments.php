<?php
$bannerEyebrow = 'Treatments';
$bannerTitle = 'Thoughtful dentistry, tailored to you';
$bannerText = 'Explore our services below. Every treatment starts with a conversation about your goals and a clear explanation of your options.';
$bannerBg = 'bg-care';
include __DIR__ . '/partials/page_banner.php';
?>
<section class="max-w-6xl mx-auto px-5 py-14">
  <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
    <?php foreach ($treatments as $i => $t): [$img, $imgAlt] = treatment_image((string)$t['slug']); ?>
      <a href="/treatments/<?= e($t['slug']) ?>" class="photo-card group reveal" style="--d:<?= ($i % 3) * 70 ?>ms">
        <div class="photo-card-media">
          <?= picture($img, $imgAlt, 800, 560, 'w-full h-44 object-cover') ?>
          <span class="photo-card-tag"><?= e($t['category']) ?></span>
        </div>
        <div class="p-5">
          <h2 class="font-serif text-xl font-semibold group-hover:text-tide transition"><?= e($t['title']) ?></h2>
          <p class="text-sm text-muted mt-2 leading-relaxed"><?= e(excerpt((string)$t['summary'], 130)) ?></p>
          <div class="mt-5 flex items-center justify-between text-sm">
            <span class="font-semibold text-tide"><?= ($from = format_inr($t['price_from_inr'] ?? null)) !== '' ? 'From ' . $from : 'Call for estimate' ?></span>
            <span class="group-hover:translate-x-1 transition">→</span>
          </div>
        </div>
      </a>
    <?php endforeach; ?>
  </div>
  <div class="mt-12 rounded-2xl bg-white border border-line p-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
    <div><h2 class="font-serif text-xl font-semibold">Not sure which treatment you need?</h2><p class="text-sm text-muted mt-1">Book a check-up and we'll talk through the options together.</p></div>
    <a class="btn btn-primary btn-sm shrink-0" href="/book">Book an appointment</a>
  </div>
</section>
