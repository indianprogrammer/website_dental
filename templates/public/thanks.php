<section class="relative overflow-hidden border-b border-line">
  <?= bg_photo('bg-smile', 'soft') ?>
  <div class="relative z-10 max-w-xl mx-auto px-5 py-20 text-center">
    <div class="card py-12">
    <div class="mx-auto mb-5 flex h-14 w-14 items-center justify-center rounded-full bg-tide/10 text-tide text-2xl">✓</div>
    <h1 class="font-serif text-3xl font-semibold"><?= e(content('thanks_title')) ?></h1>
    <p class="text-muted mt-4 leading-relaxed"><?= e(content('thanks_text')) ?></p>
    <p class="text-sm text-muted mt-4">Need to speak with us sooner? <a class="text-tide font-semibold underline" href="tel:<?= e(clean_phone((string)($settings['phone'] ?? ''))) ?>"><?= e($settings['phone'] ?? '') ?></a></p>
    <a class="btn btn-primary mt-7" href="/"><?= e(content('thanks_home_cta')) ?></a>
    </div>
  </div>
</section>
