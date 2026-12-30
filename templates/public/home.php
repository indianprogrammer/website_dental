<?php
$phoneHref = 'tel:' . clean_phone((string)($settings['phone'] ?? ''));
$booking = '/book';
?>
<!-- Hero -->
<section id="hero" class="relative overflow-hidden bg-gradient-to-b from-sand/80 via-paper to-paper">
  <?= bg_photo('bg-care', 'soft', true) ?>
  <div class="relative z-10 max-w-6xl mx-auto px-5 py-14 lg:py-20 grid lg:grid-cols-12 gap-10 items-center">
    <div class="lg:col-span-6">
      <p class="eyebrow anim-rise">Geelong · General, Cosmetic &amp; Emergency Dentistry</p>
      <h1 class="font-serif text-4xl sm:text-5xl lg:text-[3.6rem] font-semibold leading-[1.08] mt-4 anim-rise" style="--d:90ms">Dental care that feels<br><em class="text-tide not-italic">like being listened to.</em></h1>
      <p class="mt-6 text-lg text-muted max-w-xl leading-relaxed anim-rise" style="--d:180ms">From a gentle check-up to a full smile restoration, we take the time to explain your options clearly — so you can choose what's right for you, without pressure.</p>
      <div class="mt-8 flex flex-wrap gap-3 anim-rise" style="--d:270ms">
        <a class="btn btn-primary" href="<?= e($booking) ?>">Book an appointment <span class="arrow">→</span></a>
        <button class="btn btn-outline" type="button" x-data @click="$dispatch('open-callback')">Request a callback</button>
      </div>
      <div class="mt-9 flex flex-wrap gap-x-7 gap-y-3 text-sm text-muted border-t border-line pt-6 anim-rise" style="--d:360ms">
        <span>✦ New patients welcome</span>
        <span>✦ Clear fee estimates upfront</span>
        <span><span class="live-dot" aria-hidden="true"></span>Emergency slots reserved daily</span>
      </div>
    </div>
    <div class="lg:col-span-6 anim-rise" style="--d:200ms">
      <div class="relative">
        <div class="rounded-[28px] overflow-hidden border border-line shadow-md bg-mist">
          <?= picture('hero', 'Dentist providing gentle care in a modern treatment room', 900, 1120, 'w-full h-[420px] lg:h-[540px] object-cover', true, '(max-width: 1024px) 100vw, 50vw') ?>
        </div>
        <div class="hero-bob absolute -bottom-5 -left-3 sm:-left-6 bg-white rounded-2xl shadow-lg border border-line px-5 py-4 max-w-[250px]">
          <div class="flex items-center gap-2">
            <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-tide/10 text-tide">☎</span>
            <div>
              <p class="text-[11px] uppercase tracking-widest text-tide font-semibold">Toothache or injury?</p>
              <a class="text-sm font-bold text-ink underline" href="<?= e($phoneHref) ?>"><?= e($settings['phone']) ?> →</a>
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
    <div class="reveal" style="--d:0ms"><p class="font-serif text-2xl font-semibold text-tide">15+ yrs</p><p class="text-xs text-muted mt-1">Caring for Geelong smiles</p></div>
    <div class="reveal" style="--d:70ms"><p class="font-serif text-2xl font-semibold text-tide">Gentle</p><p class="text-xs text-muted mt-1">Unhurried, pressure-free visits</p></div>
    <div class="reveal" style="--d:140ms"><p class="font-serif text-2xl font-semibold text-tide">Transparent</p><p class="text-xs text-muted mt-1">Written plans &amp; upfront fees</p></div>
    <div class="reveal" style="--d:210ms"><p class="font-serif text-2xl font-semibold text-tide">Same-day</p><p class="text-xs text-muted mt-1">Urgent care slots reserved</p></div>
  </div>
</section>

<!-- Treatments with photos -->
<section class="max-w-6xl mx-auto px-5 py-16">
  <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10">
    <div>
      <p class="eyebrow">What we do</p>
      <h2 class="section-title">Care for every stage of your smile</h2>
    </div>
    <a class="text-sm font-semibold text-tide underline underline-offset-4" href="/treatments">View all treatments →</a>
  </div>
  <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
    <?php foreach (array_slice($treatments, 0, 6) as $i => $t): [$img, $imgAlt] = treatment_image((string)$t['slug']); ?>
      <a href="/treatments/<?= e($t['slug']) ?>" class="photo-card group reveal" style="--d:<?= ($i % 3) * 80 ?>ms">
        <div class="photo-card-media">
          <?= picture($img, $imgAlt . ' — ' . $t['title'], 800, 560, 'w-full h-44 object-cover') ?>
          <span class="photo-card-tag"><?= e($t['category']) ?></span>
        </div>
        <div class="p-5">
          <h3 class="font-serif text-xl font-semibold group-hover:text-tide transition"><?= e($t['title']) ?></h3>
          <p class="text-sm text-muted mt-2 leading-relaxed"><?= e(excerpt((string)$t['summary'], 105)) ?></p>
          <div class="mt-4 flex items-center justify-between text-sm">
            <span class="font-semibold text-tide"><?= $t['price_from_aud'] ? 'From $' . number_format((int)$t['price_from_aud']) : 'Call for estimate' ?></span>
            <span class="group-hover:translate-x-1 transition">→</span>
          </div>
        </div>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<!-- Our clinic -->
<section class="bg-white border-y border-line">
  <div class="max-w-6xl mx-auto px-5 py-16 grid lg:grid-cols-12 gap-10 items-center">
    <div class="lg:col-span-7 rounded-3xl overflow-hidden border border-line shadow-sm reveal">
      <?= picture('clinic', 'Bright, modern dental treatment room at Harbour Dental', 1200, 700, 'w-full h-[300px] lg:h-[400px] object-cover') ?>
    </div>
    <div class="lg:col-span-5 reveal" style="--d:120ms">
      <p class="eyebrow">Inside the practice</p>
      <h2 class="section-title">A calm space, modern care</h2>
      <p class="text-muted mt-4 leading-relaxed">We've designed our rooms to feel light and unhurried — with modern equipment, clear explanations, and a team who remembers your name. Whether it's your first visit or your fiftieth, you'll always know what's happening and what it costs.</p>
      <ul class="mt-5 space-y-2.5 text-sm text-ink">
        <li class="flex gap-2"><span class="text-tide font-bold">✓</span> Digital X-rays &amp; intraoral imaging</li>
        <li class="flex gap-2"><span class="text-tide font-bold">✓</span> Written treatment plans before you decide</li>
        <li class="flex gap-2"><span class="text-tide font-bold">✓</span> Health fund claiming &amp; CDBS welcome</li>
      </ul>
      <div class="mt-7 flex flex-wrap gap-3">
        <a class="btn btn-primary btn-sm" href="/book">Book your visit</a>
        <a class="btn btn-outline btn-sm" href="/team">Meet the team</a>
      </div>
    </div>
  </div>
</section>

<!-- Emergency band -->
<section class="bg-ink text-white relative overflow-hidden">
  <?= bg_photo('bg-tools', 'dark') ?>
  <div class="relative z-10 max-w-6xl mx-auto px-5 py-12 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-6">
    <div class="reveal">
      <p class="text-xs uppercase tracking-[0.2em] text-mist font-semibold">Toothache, broken tooth or swelling?</p>
      <h2 class="font-serif text-3xl mt-2">Need an emergency dentist?</h2>
      <p class="text-white/70 mt-2 text-sm max-w-xl">Call us first for prompt advice. If you have severe swelling, trouble breathing, or a serious injury, seek urgent medical care immediately.</p>
    </div>
    <div class="flex flex-wrap gap-3 shrink-0 reveal" style="--d:120ms">
      <a class="btn bg-white text-ink hover:bg-sand" href="<?= e($phoneHref) ?>">Call now · <?= e($settings['emergency_phone'] ?: $settings['phone']) ?></a>
      <a class="btn border border-white/40 text-white hover:bg-white/10" href="/treatments/emergency-dental">Emergency info</a>
    </div>
  </div>
</section>

<!-- Team -->
<section class="max-w-6xl mx-auto px-5 py-16">
  <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10">
    <div>
      <p class="eyebrow">The people behind the care</p>
      <h2 class="section-title">Meet your dental team</h2>
    </div>
    <a class="text-sm font-semibold text-tide underline underline-offset-4" href="/team">More about our team →</a>
  </div>
  <div class="grid sm:grid-cols-2 gap-6 max-w-3xl">
    <?php $idx = 1; foreach ($practitioners as $p): $imgName = 'team-' . (($idx++ % 2) + 1); ?>
      <div class="photo-card reveal" style="--d:<?= (($idx - 1) % 2) * 90 ?>ms">
        <div class="photo-card-media">
          <?= picture($imgName, 'Portrait of ' . $p['name'], 600, 720, 'w-full h-56 object-cover object-top') ?>
        </div>
        <div class="p-5">
          <h3 class="font-serif text-xl font-semibold"><?= e($p['name']) ?></h3>
          <p class="text-xs uppercase tracking-widest text-tide font-semibold mt-0.5"><?= e($p['role']) ?></p>
          <p class="text-sm text-muted mt-2 leading-relaxed"><?= e(excerpt(markdown_to_html((string)$p['bio_md']), 130)) ?></p>
          <?php if (!empty($p['ahpra_ref'])): ?><p class="text-[11px] text-muted mt-2">AHPRA Reg. <?= e($p['ahpra_ref']) ?></p><?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- Lead magnet / fee guide -->
<section class="max-w-6xl mx-auto px-5 pb-4">
  <div class="relative overflow-hidden rounded-3xl border border-tide/10 p-8 lg:p-10 grid lg:grid-cols-12 gap-8 items-center">
    <?= bg_photo('bg-smile', 'soft') ?>
    <div class="relative z-10 lg:col-span-6 reveal">
      <p class="eyebrow">Plain-English guidance</p>
      <h2 class="font-serif text-3xl font-semibold mt-2">Want an estimate before you book?</h2>
      <p class="text-muted mt-3 max-w-xl">Leave your details and we'll send our cosmetic treatment &amp; fee guide, or simply give you a call to talk through likely costs. Fees vary depending on your individual treatment plan.</p>
      <ul class="mt-4 text-sm text-muted space-y-1">
        <li>✓ Indicative 'from' pricing in AUD</li>
        <li>✓ What to expect at your first visit</li>
        <li>✓ No obligation, no pressure</li>
      </ul>
      <div class="mt-6 rounded-2xl overflow-hidden border border-line max-w-sm hidden lg:block">
        <?= picture('tools', 'Dental instruments arranged on a tray', 800, 560, 'w-full h-36 object-cover') ?>
      </div>
    </div>
    <div class="relative z-10 lg:col-span-6 bg-white rounded-2xl p-6 border border-line shadow-sm reveal" style="--d:100ms">
      <?php
      $formType = 'guide';
      $defaultTreatment = '';
      $compact = false;
      $btnText = 'Send me the guide';
      include __DIR__ . '/partials/lead_form.php';
      ?>
    </div>
  </div>
</section>

<!-- FAQs -->
<?php if ($faqs): ?>
<section class="max-w-3xl mx-auto px-5 py-16">
  <p class="eyebrow">Good to know</p>
  <h2 class="section-title mb-8">Frequently asked questions</h2>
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
