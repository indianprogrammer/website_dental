<?php
$isEmergency = $treatment['slug'] === 'emergency-dental';
$phone = $settings['emergency_phone'] ?: $settings['phone'];
?>
<section class="max-w-6xl mx-auto px-5 py-12">
  <nav class="text-sm text-muted mb-6"><a href="/" class="hover:text-tide">Home</a> / <a href="/treatments" class="hover:text-tide">Treatments</a> / <span class="text-ink"><?= e($treatment['title']) ?></span></nav>
  <div class="grid lg:grid-cols-12 gap-10 items-start">
    <div class="lg:col-span-7">
      <?php [$img, $imgAlt] = treatment_image((string)$treatment['slug']); ?>
      <div class="rounded-3xl overflow-hidden border border-line bg-mist mb-7 shadow-sm anim-rise">
        <?= picture($img, $imgAlt, 800, 560, 'w-full h-56 sm:h-72 object-cover', true, '(max-width: 1024px) 100vw, 58vw') ?>
      </div>
      <p class="eyebrow"><?= e($treatment['category']) ?></p>
      <h1 class="font-serif text-4xl lg:text-5xl font-semibold mt-2"><?= e($treatment['title']) ?></h1>
      <p class="text-lg text-muted mt-4 leading-relaxed"><?= e($treatment['summary']) ?></p>
      <?php if ($treatment['price_from_aud']): ?>
        <div class="inline-flex items-baseline gap-2 mt-5 px-4 py-2 rounded-full bg-mist text-tide">
          <span class="text-xs uppercase tracking-widest font-semibold">From</span>
          <span class="font-serif text-2xl font-semibold">$<?= number_format((int)$treatment['price_from_aud']) ?></span>
          <span class="text-xs">AUD · indicative</span>
        </div>
      <?php endif; ?>
      <div class="prose mt-8"><?= markdown_to_html((string)$treatment['body_md']) ?></div>
      <?php if ($faqs): ?>
        <div class="mt-12">
          <h2 class="section-title text-2xl">Common questions</h2>
          <div class="divide-y divide-line border-y border-line mt-4">
            <?php foreach ($faqs as $f): ?>
              <details class="group py-4">
                <summary class="cursor-pointer list-none flex justify-between items-center font-semibold"><?= e($f['question']) ?><span class="text-tide text-xl group-open:rotate-45 transition">+</span></summary>
                <div class="prose-sm faq-answer text-muted text-sm mt-3"><?= markdown_to_html((string)$f['answer_md']) ?></div>
              </details>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>
    </div>
    <aside class="lg:col-span-5 lg:sticky lg:top-24">
      <?php if ($isEmergency): ?>
        <div class="rounded-2xl bg-coral/10 border border-coral/30 p-6 mb-4">
          <p class="text-xs uppercase tracking-widest font-semibold text-coral">Urgent dental care</p>
          <p class="text-sm mt-2 text-ink">Need to speak with us now? Call our emergency line. If you have severe swelling, difficulty breathing, or serious trauma, seek urgent medical attention.</p>
          <div class="flex flex-col sm:flex-row gap-2 mt-4">
            <a class="btn btn-primary flex-1" href="tel:<?= e(clean_phone((string)$phone)) ?>">Call <?= e($phone) ?></a>
            <a class="btn btn-outline flex-1" href="/book">Book a slot</a>
          </div>
        </div>
      <?php endif; ?>
      <div class="card reveal">
        <p class="eyebrow">Enquire about <?= e($treatment['title']) ?></p>
        <h2 class="font-serif text-2xl font-semibold mt-1">Let's talk it through</h2>
        <p class="text-sm text-muted mt-2 mb-5">Request a callback and we'll answer your questions and help you book a consultation.</p>
        <?php
        $formType = 'treatment';
        $defaultTreatment = $treatment['slug'];
        $priority = $isEmergency ? 'high' : 'normal';
        $compact = false;
        $btnText = $isEmergency ? 'Request urgent callback' : 'Request a callback';
        include __DIR__ . '/partials/lead_form.php';
        ?>
      </div>
      <?php if ($treatment['hero_image']): ?>
        <img src="<?= e($treatment['hero_image']) ?>" alt="<?= e($treatment['title']) ?>" class="w-full rounded-2xl border border-line mt-4 object-cover max-h-64" loading="lazy">
      <?php endif; ?>
    </aside>
  </div>
</section>
