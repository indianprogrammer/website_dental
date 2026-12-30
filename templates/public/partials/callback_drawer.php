<?php
$settings = $settings ?? clinic();
$formType = 'drawer';
$defaultTreatment = '';
$compact = true;
$btnText = 'Request my callback';
?>
<div x-data="{ open: false }" x-on:open-callback.window="open = true" x-on:keydown.escape.window="open = false" x-cloak>
  <div x-show="open" x-transition.opacity class="fixed inset-0 bg-ink/60 z-50" @click="open = false"></div>
  <aside x-show="open" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0" x-transition:leave="transition ease-in duration-200" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full" class="fixed top-0 right-0 bottom-0 w-full max-w-md bg-paper z-50 overflow-y-auto shadow-2xl" role="dialog" aria-modal="true" aria-label="Request a callback">
    <div class="p-6 border-b border-line flex items-center justify-between bg-white">
      <div>
        <p class="text-xs uppercase tracking-[0.18em] text-tide font-semibold">We'll call you</p>
        <h2 class="font-serif text-2xl font-semibold">Request a callback</h2>
      </div>
      <button type="button" class="text-2xl leading-none text-muted hover:text-ink" @click="open = false" aria-label="Close">×</button>
    </div>
    <div class="p-6">
      <p class="text-sm text-muted mb-5">Tell us when suits you and our reception team will give you a call. Prefer to talk now? <a class="text-tide font-semibold underline" href="tel:<?= e(clean_phone((string)$settings['phone'])) ?>"><?= e($settings['phone']) ?></a></p>
      <?php include __DIR__ . '/lead_form.php'; ?>
    </div>
  </aside>
</div>
