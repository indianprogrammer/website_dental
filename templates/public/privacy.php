<section class="max-w-3xl mx-auto px-5 py-14">
  <p class="eyebrow">Privacy</p>
  <h1 class="font-serif text-4xl font-semibold mt-2"><?= e(content('privacy_title')) ?></h1>
  <div class="prose mt-8 text-sm text-muted space-y-4">
    <?= markdown_to_html(content('privacy_body_md')) ?>
  </div>
</section>
