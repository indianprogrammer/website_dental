<?php
$bannerEyebrow = 'Fees & payment options';
$bannerTitle = 'Clear costs, no surprises';
$bannerText = "The figures below are indicative 'from' prices in AUD. Your dentist will provide a personalised written treatment plan and exact fees before treatment begins.";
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
            <td class="px-5 py-3 font-semibold"><?= $t['price_from_aud'] ? '$' . number_format((int)$t['price_from_aud']) : 'On consultation' ?></td>
            <td class="px-5 py-3 text-muted"><?= e(excerpt((string)$t['summary'], 90)) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="grid md:grid-cols-2 gap-6 mt-10">
    <div class="card reveal">
      <h2 class="font-serif text-xl font-semibold">Health funds &amp; CDBS</h2>
      <p class="text-sm text-muted mt-2">We can provide itemised accounts for health fund claims. Eligible children may access benefits under the Child Dental Benefits Schedule (CDBS) — please contact us to confirm eligibility.</p>
    </div>
    <div class="card reveal" style="--d:90ms">
      <h2 class="font-serif text-xl font-semibold">Payment options</h2>
      <p class="text-sm text-muted mt-2">We'll discuss payment options with you before treatment starts. Ask our reception team for current arrangements.</p>
    </div>
  </div>
  <div class="mt-10 rounded-2xl bg-mist/70 border border-tide/10 p-8 flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
    <div>
      <h2 class="font-serif text-2xl font-semibold">Request a personalised estimate</h2>
      <p class="text-sm text-muted mt-1">Leave your contact details and we'll call to discuss your options.</p>
    </div>
    <button class="btn btn-primary shrink-0" type="button" x-data @click="$dispatch('open-callback')">Request a callback</button>
  </div>
</section>
