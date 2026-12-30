<div class="rounded-2xl border border-tide/20 bg-white p-8 text-center shadow-sm anim-rise">
  <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-tide/10 text-tide text-2xl anim-rise" style="--d:120ms">✓</div>
  <h3 class="font-serif text-2xl font-semibold mb-2">We've received your enquiry</h3>
  <p class="text-muted text-sm max-w-md mx-auto">Our reception team will call you within the timeframe you selected. If it's urgent, please call us directly on <a class="text-tide font-semibold" href="tel:<?= e(clean_phone((string)($settings['phone'] ?? ''))) ?>"><?= e($settings['phone'] ?? '') ?></a>.</p>
</div>
