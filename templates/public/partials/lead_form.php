<?php
$formType = $formType ?? 'callback';
$defaultTreatment = $defaultTreatment ?? '';
$priority = ($formType ?? '') === 'emergency' ? 'high' : ($priority ?? 'normal');
$compact = $compact ?? false;
$btnText = $btnText ?? 'Request a callback';
$settings = $settings ?? clinic();
$error = $error ?? '';
$val = fn(string $k, string $fallback = ''): string => e((string)($_POST[$k] ?? $fallback));
?>
<?php if ($error !== ''): ?><div class="form-error" role="alert"><?= e($error) ?></div><?php endif; ?>
<form class="lead-form space-y-4" hx-post="/lead" hx-swap="outerHTML" hx-target="this" novalidate>
  <?= Csrf::field() ?>
  <input type="hidden" name="form_type" value="<?= e($formType) ?>">
  <input type="hidden" name="priority" value="<?= e($priority) ?>">
  <input type="hidden" name="source_page" value="<?= e(request_path()) ?>">
  <input type="hidden" name="utm_source" value="<?= e((string)($_GET['utm_source'] ?? '')) ?>">
  <input type="hidden" name="utm_medium" value="<?= e((string)($_GET['utm_medium'] ?? '')) ?>">
  <input type="hidden" name="utm_campaign" value="<?= e((string)($_GET['utm_campaign'] ?? '')) ?>">
  <div class="hp-field" aria-hidden="true"><label for="website_company_<?= e($formType) ?>">Website</label><input id="website_company_<?= e($formType) ?>" type="text" name="company_website" tabindex="-1" autocomplete="off"></div>

  <div>
    <label class="form-label" for="name_<?= e($formType) ?>">Full name *</label>
    <input class="form-input" id="name_<?= e($formType) ?>" name="full_name" type="text" required autocomplete="name" placeholder="Your name" value="<?= $val('full_name') ?>">
  </div>
  <div>
    <label class="form-label" for="phone_<?= e($formType) ?>">Mobile number *</label>
    <input class="form-input" id="phone_<?= e($formType) ?>" name="phone" type="tel" required autocomplete="tel" inputmode="tel" placeholder="+91 98765 43210" value="<?= $val('phone') ?>">
  </div>
  <?php if (!$compact): ?>
  <div>
    <label class="form-label" for="email_<?= e($formType) ?>">Email <span class="text-muted font-normal">(optional, for the fee guide)</span></label>
    <input class="form-input" id="email_<?= e($formType) ?>" name="email" type="email" autocomplete="email" placeholder="you@example.com" value="<?= $val('email') ?>">
  </div>
  <?php endif; ?>
  <?php $selWindow = (string)($_POST['preferred_window'] ?? 'ASAP'); $selTreatment = (string)($_POST['treatment_slug'] ?? $defaultTreatment); ?>
  <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
    <div>
      <label class="form-label" for="window_<?= e($formType) ?>">Preferred call window</label>
      <select class="form-input" id="window_<?= e($formType) ?>" name="preferred_window">
        <?php foreach (['ASAP','Morning','Afternoon','Anytime'] as $w): ?>
          <option value="<?= e($w) ?>" <?= $selWindow === $w ? 'selected' : '' ?>><?= e($w) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label class="form-label" for="treatment_<?= e($formType) ?>">Treatment interest</label>
      <select class="form-input" id="treatment_<?= e($formType) ?>" name="treatment_slug">
        <option value="">Not sure / General enquiry</option>
        <?php foreach (public_rows('treatments_slugs', "SELECT slug,title FROM treatments WHERE is_published=1 ORDER BY sort_order,title") as $t): ?>
          <option value="<?= e($t['slug']) ?>" <?= $selTreatment === $t['slug'] ? 'selected' : '' ?>><?= e($t['title']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>
  <?php if (!$compact): ?>
  <div>
    <label class="form-label" for="message_<?= e($formType) ?>">Anything we should know? <span class="text-muted font-normal">(optional)</span></label>
    <textarea class="form-input" id="message_<?= e($formType) ?>" name="message" rows="2" placeholder="Please avoid sensitive medical history or health details"><?= $val('message') ?></textarea>
  </div>
  <?php endif; ?>
  <button class="btn btn-primary w-full" type="submit"><span><?= e($btnText) ?></span><span class="btn-spinner" aria-hidden="true"></span></button>
  <?php if (!empty($GLOBALS['config']['turnstile_site_key'])): ?>
    <div class="cf-turnstile" data-sitekey="<?= e($GLOBALS['config']['turnstile_site_key']) ?>"></div>
  <?php endif; ?>
  <p class="collection-notice">
    <strong>APP 5 Collection Notice:</strong> We collect your contact details solely to respond to your enquiry and arrange an appointment. We do not collect sensitive health information through this form. Your information is handled in accordance with our <a href="/privacy">Privacy Policy</a> and the Privacy Act 1988 (Cth). Please do not include medical history here.
  </p>
</form>
