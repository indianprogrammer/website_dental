<?php
$old = $_SESSION['_old'] ?? [];
$val = fn(string $k, string $fallback = ''): string => e((string)($old[$k] ?? $fallback));
$selectedDate = (string)($old['preferred_date'] ?? $defaultDate);
$bannerEyebrow = 'Online booking';
$bannerTitle = 'Book an appointment';
$bannerText = 'Choose your treatment, preferred day and time. Our reception team will confirm your appointment by phone or email shortly after.';
$bannerBg = 'bg-clinic';
$bannerTone = 'soft';
include __DIR__ . '/partials/page_banner.php';
?>
<section class="max-w-6xl mx-auto px-5 py-12">
  <div class="grid lg:grid-cols-12 gap-8 items-start">
    <div class="lg:col-span-8">
      <?php foreach (flashes() as $f): ?><div class="flash flash-<?= e($f['type']) ?> mb-5"><?= e($f['message']) ?></div><?php endforeach; ?>

      <form method="post" action="/book" class="bg-white rounded-3xl border border-line p-6 sm:p-8 space-y-8 reveal" novalidate>
        <?= Csrf::field() ?>
        <input type="hidden" name="company_website" value="" tabindex="-1" autocomplete="off" aria-hidden="true">
        <input type="hidden" name="utm_source" value="<?= e((string)($_GET['utm_source'] ?? '')) ?>">
        <input type="hidden" name="utm_medium" value="<?= e((string)($_GET['utm_medium'] ?? '')) ?>">
        <input type="hidden" name="utm_campaign" value="<?= e((string)($_GET['utm_campaign'] ?? '')) ?>">

        <!-- Step 1: Treatment -->
        <fieldset>
          <legend class="form-label text-sm">1. What would you like to book? *</legend>
          <div class="grid sm:grid-cols-2 gap-3 mt-2">
            <?php $selTreatment = (string)($old['treatment_slug'] ?? ($_GET['treatment'] ?? '')); ?>
            <label class="choice-card">
              <input type="radio" name="treatment_slug" value="" class="peer sr-only" <?= $selTreatment === '' ? 'checked' : '' ?>>
              <span class="choice-body"><strong>General check-up &amp; clean</strong><small>Not sure? Start here</small></span>
            </label>
            <?php foreach ($treatments as $t): [$img, $imgAlt] = treatment_image((string)$t['slug']); ?>
              <label class="choice-card">
                <input type="radio" name="treatment_slug" value="<?= e($t['slug']) ?>" class="peer sr-only" <?= $selTreatment === $t['slug'] ? 'checked' : '' ?>>
                <span class="choice-body"><strong><?= e($t['title']) ?></strong><small><?= e($t['category']) ?><?= ($from = format_inr($t['price_from_inr'] ?? null)) !== '' ? ' · from ' . $from : '' ?></small></span>
              </label>
            <?php endforeach; ?>
          </div>
        </fieldset>

        <!-- Step 2: Practitioner & date/time -->
        <fieldset class="space-y-5">
          <legend class="form-label text-sm">2. Choose a time that suits you *</legend>
          <div class="grid sm:grid-cols-2 gap-4">
            <div>
              <label class="form-label" for="practitioner_id">Preferred dentist</label>
              <select class="form-input" id="practitioner_id" name="practitioner_id">
                <option value="">Any available practitioner</option>
                <?php foreach ($practitioners as $p): ?>
                  <option value="<?= (int)$p['id'] ?>" <?= (string)($old['practitioner_id'] ?? '') === (string)$p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?> · <?= e($p['role']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <label class="form-label" for="booking-date">Preferred day</label>
              <input class="form-input" id="booking-date" name="preferred_date" type="date" required
                     min="<?= e((new DateTimeImmutable('today', new DateTimeZone('Australia/Melbourne')))->format('Y-m-d')) ?>"
                     max="<?= e((new DateTimeImmutable('+' . BookingController::MAX_DAYS_AHEAD . ' days', new DateTimeZone('Australia/Melbourne')))->format('Y-m-d')) ?>"
                     value="<?= e($selectedDate) ?>"
                     hx-get="/book/slots" hx-trigger="change" hx-target="#booking-slots" hx-include="this">
            </div>
          </div>
          <div>
            <p class="form-label">Available times <span class="font-normal text-muted">(Australian Eastern Time)</span></p>
            <div id="booking-slots" class="rounded-2xl bg-paper border border-line p-4">
              <?= View::partial('public/partials/booking_slots.php', ['slots' => BookingController::availableSlots($selectedDate), 'date' => $selectedDate]) ?>
            </div>
          </div>
        </fieldset>

        <!-- Step 3: Details -->
        <fieldset class="space-y-4">
          <legend class="form-label text-sm">3. Your contact details *</legend>
          <div class="grid sm:grid-cols-2 gap-4">
            <div><label class="form-label" for="book-name">Full name *</label><input class="form-input" id="book-name" name="full_name" type="text" required autocomplete="name" placeholder="Your name" value="<?= $val('full_name') ?>"></div>
            <div><label class="form-label" for="book-phone">Mobile number *</label><input class="form-input" id="book-phone" name="phone" type="tel" required autocomplete="tel" inputmode="tel" placeholder="+91 98765 43210" value="<?= $val('phone') ?>"></div>
          </div>
          <div><label class="form-label" for="book-email">Email <span class="text-muted font-normal">(optional, for confirmation)</span></label><input class="form-input" id="book-email" name="email" type="email" autocomplete="email" placeholder="you@example.com" value="<?= $val('email') ?>"></div>
          <div><label class="form-label" for="book-notes">Anything we should know? <span class="text-muted font-normal">(optional)</span></label><textarea class="form-input" id="book-notes" name="notes" rows="2" placeholder="Please do not include sensitive medical history or health details"><?= $val('notes') ?></textarea></div>
        </fieldset>

        <div>
          <button class="btn btn-primary w-full sm:w-auto px-10" type="submit"><span>Request this appointment →</span><span class="btn-spinner" aria-hidden="true"></span></button>
          <?php if (!empty($GLOBALS['config']['turnstile_site_key'])): ?>
            <div class="cf-turnstile mt-4" data-sitekey="<?= e($GLOBALS['config']['turnstile_site_key']) ?>"></div>
          <?php endif; ?>
          <p class="collection-notice mt-4">
            <strong>APP 5 Collection Notice:</strong> We collect your name, phone, email and appointment preferences to confirm your booking and contact you about your visit. We do not collect sensitive health information through this form. See our <a href="/privacy">Privacy Policy</a>. Please do not include medical history here.
          </p>
        </div>
      </form>
    </div>

    <aside class="lg:col-span-4 space-y-5 lg:sticky lg:top-24 reveal" style="--d:100ms">
      <div class="rounded-3xl overflow-hidden border border-line shadow-sm">
        <?= picture('clinic', 'Our bright, welcoming dental practice in Geelong', 1200, 700, 'w-full h-44 object-cover') ?>
        <div class="p-6 bg-white">
          <p class="eyebrow">Prefer to talk?</p>
          <h2 class="font-serif text-xl font-semibold mt-1">Call our reception</h2>
          <p class="text-sm text-muted mt-2">We can help with urgent slots, family bookings and fee questions.</p>
          <a class="btn btn-outline btn-sm w-full mt-4" href="tel:<?= e(clean_phone((string)$settings['phone'])) ?>"><?= e($settings['phone']) ?></a>
          <?php if (!empty($settings['emergency_phone']) && $settings['emergency_phone'] !== $settings['phone']): ?>
            <a class="text-xs text-coral font-semibold underline block text-center mt-3" href="tel:<?= e(clean_phone((string)$settings['emergency_phone'])) ?>">Emergency: <?= e($settings['emergency_phone']) ?></a>
          <?php endif; ?>
        </div>
      </div>
      <div class="card text-sm">
        <h3 class="font-serif text-lg font-semibold mb-3">What happens next?</h3>
        <ol class="space-y-3 text-muted">
          <li class="flex gap-3"><span class="font-serif text-tide font-bold">1</span> Your preferred time is held while we review the request.</li>
          <li class="flex gap-3"><span class="font-serif text-tide font-bold">2</span> Our reception team confirms by phone or email.</li>
          <li class="flex gap-3"><span class="font-serif text-tide font-bold">3</span> Add the appointment to your calendar from the confirmation page.</li>
        </ol>
      </div>
      <?php if (!empty($settings['booking_url'])): ?>
        <div class="card text-sm">
          <p class="font-semibold">Already a patient portal user?</p>
          <a class="text-tide underline mt-2 inline-block" href="<?= e($settings['booking_url']) ?>" target="_blank" rel="noopener">Open our patient booking portal ↗</a>
        </div>
      <?php endif; ?>
    </aside>
  </div>
</section>
