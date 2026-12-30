<?php
$bannerEyebrow = 'Our team';
$bannerTitle = 'Friendly faces, genuine care';
$bannerText = "Our practitioners combine clinical care with a calm, unhurried approach. We're always happy to answer questions about treatment and fees.";
$bannerBg = 'bg-smile';
include __DIR__ . '/partials/page_banner.php';
?>
<section class="max-w-6xl mx-auto px-5 py-14">
  <div class="grid md:grid-cols-2 gap-6">
    <?php $idx = 0; foreach ($practitioners as $p): $imgName = 'team-' . (($idx % 2) + 1); ?>
      <article class="photo-card reveal" style="--d:<?= ($idx++ % 2) * 90 ?>ms">
        <div class="photo-card-media">
          <?php if (!empty($p['photo_path'])): ?>
            <img src="<?= e($p['photo_path']) ?>" alt="<?= e($p['name']) ?>" class="w-full h-64 object-cover object-top" loading="lazy">
          <?php else: ?>
            <?= picture($imgName, 'Portrait of ' . $p['name'], 600, 720, 'w-full h-64 object-cover object-top') ?>
          <?php endif; ?>
        </div>
        <div class="p-6">
          <h2 class="font-serif text-2xl font-semibold"><?= e($p['name']) ?></h2>
          <p class="text-xs uppercase tracking-widest text-tide font-semibold mt-1"><?= e($p['role']) ?></p>
          <?php if (!empty($p['ahpra_ref'])): ?><p class="text-xs text-muted mt-1">AHPRA Reg. <?= e($p['ahpra_ref']) ?></p><?php endif; ?>
          <div class="prose-sm text-sm text-muted mt-4 leading-relaxed"><?= markdown_to_html((string)$p['bio_md']) ?></div>
          <a class="btn btn-outline btn-sm mt-5" href="/book">Book with our team</a>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>
