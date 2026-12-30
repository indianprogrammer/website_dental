<?php
$bannerEyebrow = content('fees_banner_eyebrow');
$bannerTitle = content('fees_banner_title');
$bannerText = content('fees_banner_text');
$bannerBg = 'bg-tools';
include __DIR__ . '/partials/page_banner.php';
?>
<section class="max-w-6xl mx-auto px-5 py-14">
  <div class="overflow-x-auto rounded-2xl border border-line bg-white reveal">
    <table class="w-full text-sm">
      <thead class="bg-sand text-left text-xs uppercase tracking-widest text-muted">
        <tr><th class="px-5 py-3">Treatment</th><th class="px-5 py-3">Indicative from</th><th class="px-5 py-3">Notes</th></tr>
      </thead>
      <tbody class="divide-y divide-line">
        <?php foreach ($treatments as $t): ?>
          <tr class="hover:bg-paper/60">
            <td class="px-5 py-3 font-medium"><a class="text-tide hover:underline" href="/treatments/<?= e($t['slug']) ?>"><?= e($t['title']) ?></a></td>
            <td class="px-5 py-3 font-semibold"><?= format_inr($t['price_from_inr'] ?? null) ?: 'On consultation' ?></td>
            <td class="px-5 py-3 text-muted"><?= e(excerpt((string)$t['summary'], 90)) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="grid md:grid-cols-2 gap-6 mt-10">
    <div class="card reveal">
      <h2 class="font-serif text-xl font-semibold"><?= e(content('fees_funds_title')) ?></h2>
      <p class="text-sm text-muted mt-2"><?= e(content('fees_funds_text')) ?></p>
    </div>
    <div class="card reveal" style="--d:90ms">
      <h2 class="font-serif text-xl font-semibold"><?= e(content('fees_payment_title')) ?></h2>
      <p class="text-sm text-muted mt-2"><?= e(content('fees_payment_text')) ?></p>
    </div>
  </div>
  <div class="mt-10 rounded-2xl bg-mist/70 border border-tide/10 p-8 flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
    <div>
      <h2 class="font-serif text-2xl font-semibold"><?= e(content('fees_cta_title')) ?></h2>
      <p class="text-sm text-muted mt-1"><?= e(content('fees_cta_text')) ?></p>
    </div>
    <button class="btn btn-primary shrink-0" type="button" x-data @click="$dispatch('open-callback')"><?= e(content('nav_callback')) ?></button>
  </div>
</section>
