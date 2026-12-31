<?php
$bannerEyebrow = content('team_banner_eyebrow');
$bannerTitle = content('team_banner_title');
$bannerText = content('team_banner_text');
$bannerBg = 'bg-smile';
include __DIR__ . '/partials/page_banner.php';
?>
<section class="max-w-6xl mx-auto px-5 py-14">
  <div class="grid md:grid-cols-2 gap-6">
    <?php $idx = 0; foreach ($practitioners as $p): $imgName = 'team-' . (($idx % 2) + 1); ?>
      <div class="reveal" style="--d:<?= ($idx++ % 2) * 90 ?>ms; --reveal-ry:<?= ($idx % 2 ? 3 : -3) ?>deg">
        <article class="photo-card h-full" data-tilt>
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
            <?php if (!empty($p['registration_ref'])): ?><p class="text-xs text-muted mt-1">Dental Reg. <?= e($p['registration_ref']) ?></p><?php endif; ?>
            <div class="prose-sm text-sm text-muted mt-4 leading-relaxed"><?= markdown_to_html((string)$p['bio_md']) ?></div>
            <?php if (site_flag('show_booking')): ?><a class="btn btn-outline btn-sm mt-5" href="/book"><?= e(content('team_book_cta')) ?></a><?php endif; ?>
          </div>
        </article>
      </div>
    <?php endforeach; ?>
  </div>
</section>
