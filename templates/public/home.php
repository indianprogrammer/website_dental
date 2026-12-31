<?php
$phoneHref = 'tel:' . clean_phone((string)($settings['phone'] ?? ''));
$booking = '/book';
?>
<!-- Hero -->
<section id="hero" class="relative overflow-hidden bg-gradient-to-b from-sand/80 via-paper to-paper">
  <?= bg_photo('bg-care', 'soft', true, 0.34) ?>
  <div class="relative z-10 max-w-6xl mx-auto px-5 py-14 lg:py-20 grid lg:grid-cols-12 gap-10 items-center">
    <div class="lg:col-span-6" data-depth="0.10">
      <p class="eyebrow anim-rise"><?= e(content('hero_eyebrow')) ?></p>
      <h1 class="hero-title font-serif text-4xl sm:text-5xl lg:text-[3.6rem] font-semibold leading-[1.08] mt-4 anim-rise" style="--d:90ms"><?= content_html('hero_title') ?></h1>
      <p class="mt-6 text-lg text-muted max-w-xl leading-relaxed anim-rise" style="--d:180ms"><?= e(content('hero_text')) ?></p>
      <div class="mt-8 flex flex-wrap gap-3 anim-rise" style="--d:270ms">
        <?php if (site_flag('show_booking')): ?><a class="btn btn-primary" href="<?= e($booking) ?>"><?= e(content('hero_primary_cta')) ?> <span class="arrow">→</span></a><?php endif; ?>
        <button class="btn btn-outline" type="button" x-data @click="$dispatch('open-callback')"><?= e(content('hero_secondary_cta')) ?></button>
      </div>
      <div class="mt-9 flex flex-wrap gap-x-7 gap-y-3 text-sm text-muted border-t border-line pt-6 anim-rise" style="--d:360ms">
        <span><?= e(content('hero_trust_1')) ?></span>
        <span><?= e(content('hero_trust_2')) ?></span>
        <span><span class="live-dot" aria-hidden="true"></span><?= e(content('hero_trust_3')) ?></span>
      </div>
    </div>
    <div class="lg:col-span-6 anim-rise" style="--d:200ms">
      <div class="hero-photo-stack relative" data-depth="0.20">
        <div class="relative" data-tilt style="transform-style:preserve-3d">
          <div class="hero-frame-back absolute inset-0 rounded-[28px] border border-tide/20 bg-mist/70" data-depth="-0.06" aria-hidden="true"></div>
          <div class="hero-frame-front relative rounded-[28px] overflow-hidden border border-line bg-mist">
            <?= picture('hero', 'Dentist providing gentle care in a modern treatment room', 900, 1120, 'w-full h-[420px] lg:h-[540px] object-cover', true, '(max-width: 1024px) 100vw, 50vw') ?>
          </div>
          <div class="hero-bob hero-callout absolute -bottom-5 -left-3 sm:-left-6 bg-white rounded-2xl shadow-xl border border-line px-5 py-4 max-w-[250px]" data-depth="0.12">
            <div class="flex items-center gap-2">
              <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-tide/10 text-tide">☎</span>
              <div>
                <p class="text-[11px] uppercase tracking-widest text-tide font-semibold"><?= e(content('hero_badge_title')) ?></p>
                <a class="text-sm font-bold text-ink underline" href="<?= e($phoneHref) ?>"><?= e($settings['phone']) ?> →</a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Trust / clinic strip -->
<section class="border-y border-line bg-white">
  <div class="max-w-6xl mx-auto px-5 py-6 grid grid-cols-2 md:grid-cols-4 gap-6 text-center md:text-left">
    <?php for ($i = 1; $i <= 4; $i++): ?>
      <div class="reveal" style="--d:<?= ($i - 1) * 70 ?>ms"><p class="font-serif text-2xl font-semibold text-tide"><?= e(content('stat_' . $i . '_value')) ?></p><p class="text-xs text-muted mt-1"><?= e(content('stat_' . $i . '_label')) ?></p></div>
    <?php endfor; ?>
  </div>
</section>

<!-- Treatments with photos -->
<section class="max-w-6xl mx-auto px-5 py-16">
  <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10">
    <div>
      <p class="eyebrow"><?= e(content('treatments_eyebrow')) ?></p>
      <h2 class="section-title"><?= e(content('treatments_title')) ?></h2>
    </div>
    <a class="text-sm font-semibold text-tide underline underline-offset-4" href="/treatments"><?= e(content('treatments_link')) ?> →</a>
  </div>
  <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
    <?php foreach (array_slice($treatments, 0, 6) as $i => $t): [$img, $imgAlt] = treatment_image((string)$t['slug']); ?>
      <div class="reveal" style="--d:<?= ($i % 3) * 80 ?>ms; --reveal-ry:<?= ($i % 2 ? 3 : -3) ?>deg">
        <a href="/treatments/<?= e($t['slug']) ?>" class="photo-card group h-full" data-tilt>
          <div class="photo-card-media">
            <?= picture($img, $imgAlt . ' — ' . $t['title'], 800, 560, 'w-full h-44 object-cover') ?>
            <span class="photo-card-tag"><?= e($t['category']) ?></span>
          </div>
          <div class="p-5">
            <h3 class="font-serif text-xl font-semibold group-hover:text-tide transition"><?= e($t['title']) ?></h3>
            <p class="text-sm text-muted mt-2 leading-relaxed"><?= e(excerpt((string)$t['summary'], 105)) ?></p>
            <div class="mt-4 flex items-center justify-between text-sm">
              <span class="font-semibold text-tide"><?= ($from = format_inr($t['price_from_inr'] ?? null)) !== '' ? 'From ' . $from : 'Call for estimate' ?></span>
              <span class="group-hover:translate-x-1 transition">→</span>
            </div>
          </div>
        </a>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- Our clinic -->
<section class="bg-white border-y border-line">
  <div class="max-w-6xl mx-auto px-5 py-16 grid lg:grid-cols-12 gap-10 items-center">
    <div class="lg:col-span-7 reveal">
      <div class="rounded-3xl overflow-hidden border border-line shadow-md" data-tilt data-depth="0.14">
        <?= picture('clinic', 'Bright, modern dental treatment room at Harbour Dental', 1200, 700, 'w-full h-[300px] lg:h-[400px] object-cover') ?>
      </div>
    </div>
    <div class="lg:col-span-5 reveal" style="--d:120ms">
      <div data-depth="-0.08">
        <p class="eyebrow"><?= e(content('about_eyebrow')) ?></p>
        <h2 class="section-title"><?= e(content('about_title')) ?></h2>
        <p class="text-muted mt-4 leading-relaxed"><?= e(content('about_text')) ?></p>
        <ul class="mt-5 space-y-2.5 text-sm text-ink">
          <?php foreach (content_lines('about_bullets') as $b): ?>
            <li class="flex gap-2"><span class="text-tide font-bold">✓</span> <?= e($b) ?></li>
          <?php endforeach; ?>
        </ul>
        <div class="mt-7 flex flex-wrap gap-3">
          <?php if (site_flag('show_booking')): ?><a class="btn btn-primary btn-sm" href="/book"><?= e(content('about_primary_cta')) ?></a><?php endif; ?>
          <a class="btn btn-outline btn-sm" href="/team"><?= e(content('about_secondary_cta')) ?></a>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Emergency band -->
<section class="bg-ink text-white relative overflow-hidden">
  <?= bg_photo('bg-tools', 'dark', false, 0.42) ?>
  <div class="relative z-10 max-w-6xl mx-auto px-5 py-12 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-6" data-depth="0.10">
    <div class="reveal">
      <p class="text-xs uppercase tracking-[0.2em] text-mist font-semibold"><?= e(content('emergency_eyebrow')) ?></p>
      <h2 class="font-serif text-3xl mt-2"><?= e(content('emergency_title')) ?></h2>
      <p class="text-white/70 mt-2 text-sm max-w-xl"><?= e(content('emergency_text')) ?></p>
    </div>
    <div class="flex flex-wrap gap-3 shrink-0 reveal" style="--d:120ms">
      <a class="btn bg-white text-ink hover:bg-sand" href="<?= e($phoneHref) ?>"><?= e(content('emergency_call_cta')) ?> · <?= e($settings['emergency_phone'] ?: $settings['phone']) ?></a>
      <a class="btn border border-white/40 text-white hover:bg-white/10" href="/treatments/emergency-dental"><?= e(content('emergency_info_cta')) ?></a>
    </div>
  </div>
</section>

<!-- Team -->
<section class="max-w-6xl mx-auto px-5 py-16">
  <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10">
    <div>
      <p class="eyebrow"><?= e(content('team_eyebrow')) ?></p>
      <h2 class="section-title"><?= e(content('team_title')) ?></h2>
    </div>
    <a class="text-sm font-semibold text-tide underline underline-offset-4" href="/team"><?= e(content('team_link')) ?> →</a>
  </div>
  <div class="grid sm:grid-cols-2 gap-6 max-w-3xl">
    <?php $idx = 1; foreach ($practitioners as $p): $imgName = 'team-' . (($idx++ % 2) + 1); ?>
      <div class="reveal" style="--d:<?= (($idx - 1) % 2) * 90 ?>ms; --reveal-ry:<?= ($idx % 2 ? 3 : -3) ?>deg">
        <div class="photo-card h-full" data-tilt>
          <div class="photo-card-media">
            <?= picture($imgName, 'Portrait of ' . $p['name'], 600, 720, 'w-full h-56 object-cover object-top') ?>
          </div>
          <div class="p-5">
            <h3 class="font-serif text-xl font-semibold"><?= e($p['name']) ?></h3>
            <p class="text-xs uppercase tracking-widest text-tide font-semibold mt-0.5"><?= e($p['role']) ?></p>
            <p class="text-sm text-muted mt-2 leading-relaxed"><?= e(excerpt(markdown_to_html((string)$p['bio_md']), 130)) ?></p>
            <?php if (!empty($p['registration_ref'])): ?><p class="text-[11px] text-muted mt-2">Dental Reg. <?= e($p['registration_ref']) ?></p><?php endif; ?>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- Lead magnet / fee guide -->
<section class="max-w-6xl mx-auto px-5 pb-4">
  <div class="relative overflow-hidden rounded-3xl border border-tide/10 p-8 lg:p-10 grid lg:grid-cols-12 gap-8 items-center">
    <?= bg_photo('bg-smile', 'soft', false, 0.36) ?>
    <div class="relative z-10 lg:col-span-6 reveal" data-depth="0.08">
      <p class="eyebrow"><?= e(content('guide_eyebrow')) ?></p>
      <h2 class="font-serif text-3xl font-semibold mt-2"><?= e(content('guide_title')) ?></h2>
      <p class="text-muted mt-3 max-w-xl"><?= e(content('guide_text')) ?></p>
      <ul class="mt-4 text-sm text-muted space-y-1">
        <?php foreach (content_lines('guide_bullets') as $b): ?><li>✓ <?= e($b) ?></li><?php endforeach; ?>
      </ul>
      <div class="mt-6 rounded-2xl overflow-hidden border border-line max-w-sm hidden lg:block">
        <?= picture('tools', 'Dental instruments arranged on a tray', 800, 560, 'w-full h-36 object-cover') ?>
      </div>
    </div>
    <div class="relative z-10 lg:col-span-6 reveal" style="--d:100ms">
      <div class="bg-white rounded-2xl p-6 border border-line shadow-md" data-tilt data-depth="-0.10">
        <?php
        $formType = 'guide';
        $defaultTreatment = '';
        $compact = false;
        $btnText = content('guide_btn');
        include __DIR__ . '/partials/lead_form.php';
        ?>
      </div>
    </div>
  </div>
</section>

<!-- FAQs -->
<?php if ($faqs): ?>
<section class="max-w-3xl mx-auto px-5 py-16">
  <p class="eyebrow"><?= e(content('faq_eyebrow')) ?></p>
  <h2 class="section-title mb-8"><?= e(content('faq_title')) ?></h2>
  <div class="divide-y divide-line border-y border-line">
    <?php foreach ($faqs as $f): ?>
      <details class="group py-4">
        <summary class="cursor-pointer list-none flex justify-between items-center font-semibold text-ink"><?= e($f['question']) ?><span class="text-tide text-xl group-open:rotate-45 transition">+</span></summary>
        <div class="prose-sm faq-answer text-muted text-sm mt-3 leading-relaxed"><?= markdown_to_html((string)$f['answer_md']) ?></div>
      </details>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
