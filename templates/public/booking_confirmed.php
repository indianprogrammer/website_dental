<?php
$when = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $booking['preferred_date'] . ' ' . $booking['preferred_time'], new DateTimeZone(app_setting('timezone', 'Asia/Kolkata')));
?>
<section class="relative overflow-hidden border-b border-line">
  <?= bg_photo('bg-smile', 'soft') ?>
  <div class="relative z-10 max-w-2xl mx-auto px-5 py-16">
    <div class="bg-white rounded-3xl border border-line shadow-sm overflow-hidden">
    <div class="bg-tide text-white px-8 py-9 text-center">
      <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-white/15 text-2xl">✓</div>
      <p class="text-xs uppercase tracking-[0.2em] text-mist font-semibold">Appointment request #<?= (int)$booking['id'] ?></p>
      <h1 class="font-serif text-3xl font-semibold mt-2"><?= e(content('booking_confirmed_title')) ?></h1>
      <p class="text-white/75 text-sm mt-2"><?= e(content('booking_confirmed_text')) ?></p>
    </div>
    <div class="p-8 space-y-6">
      <dl class="grid sm:grid-cols-2 gap-5 text-sm">
        <div><dt class="text-xs uppercase tracking-wider text-muted">Date &amp; time</dt><dd class="font-serif text-xl font-semibold mt-1"><?= $when ? e($when->format('l j F Y, g:i a')) : e($booking['preferred_date'] . ' ' . $booking['preferred_time']) ?> <span class="text-xs font-sans text-muted">(<?= e(app_setting('booking_time_label', site_setting('timezone', 'Asia/Kolkata'))) ?>)</span></dd></div>
        <div><dt class="text-xs uppercase tracking-wider text-muted">Treatment</dt><dd class="font-semibold mt-1"><?= e($booking['treatment_title'] ?: content('book_general_title')) ?></dd></div>
        <?php if (!empty($booking['practitioner_name'])): ?><div><dt class="text-xs uppercase tracking-wider text-muted">Preferred dentist</dt><dd class="font-semibold mt-1"><?= e($booking['practitioner_name']) ?></dd></div><?php endif; ?>
        <div><dt class="text-xs uppercase tracking-wider text-muted">Patient</dt><dd class="font-semibold mt-1"><?= e($booking['full_name']) ?><br><a class="text-tide font-normal underline" href="tel:<?= e(clean_phone((string)$booking['phone'])) ?>"><?= e($booking['phone']) ?></a></dd></div>
      </dl>
      <p class="text-xs text-muted bg-paper border border-line rounded-xl p-4">Need to change or cancel? Please call us on <a class="text-tide font-semibold" href="tel:<?= e(clean_phone((string)$settings['phone'])) ?>"><?= e($settings['phone']) ?></a> so we can offer the slot to another patient.</p>
      <div class="flex flex-wrap gap-3">
        <a class="btn btn-primary btn-sm" href="/book/ics/<?= (int)$booking['id'] ?>">Add to calendar (.ics) ↓</a>
        <a class="btn btn-outline btn-sm" href="/"><?= e(content('thanks_home_cta')) ?></a>
      </div>
    </div>
    </div>
  </div>
</section>
