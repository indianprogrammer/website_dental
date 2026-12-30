<?php
$statuses = ['New','Attempted Contact','Contacted','Booked','Lost'];
$reasons = ['Price','Location','No Answer','Went Elsewhere'];
$lostReason = trim((string)($lead['lost_reason'] ?? ''));
if ($lostReason && !in_array($lostReason, $reasons, true)) $reasons[] = $lostReason;
?>
<div class="mb-5"><a class="text-sm text-tide hover:underline" href="/admin/leads">← Back to leads</a></div>
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
  <div>
    <p class="text-xs uppercase tracking-[0.18em] text-tide font-semibold">Lead #<?= (int)$lead['id'] ?></p>
    <h1 class="font-serif text-3xl font-semibold mt-1"><?= e($lead['full_name']) ?></h1>
    <div class="flex items-center gap-3 mt-2 text-sm">
      <?php if ($lead['priority']==='high'): ?><span class="badge badge-high">High priority</span><?php endif; ?>
      <span class="text-muted">Received <?= e(fmt_date($lead['created_at'])) ?></span>
    </div>
  </div>
  <div class="flex gap-2">
    <a class="btn btn-primary btn-sm" href="tel:<?= e(clean_phone((string)$lead['phone'])) ?>">Call <?= e($lead['phone']) ?></a>
    <?php if (!empty($lead['email'])): ?><a class="btn btn-outline btn-sm" href="mailto:<?= e($lead['email']) ?>">Email</a><?php endif; ?>
  </div>
</div>
<div class="grid lg:grid-cols-12 gap-6 items-start">
  <div class="lg:col-span-5 space-y-5">
    <div class="bg-white rounded-2xl border border-line p-5">
      <h2 class="font-serif text-lg font-semibold mb-4">Enquiry details</h2>
      <dl class="text-sm space-y-3">
        <div><dt class="text-xs uppercase tracking-wider text-muted">Phone</dt><dd class="font-semibold"><a class="text-tide" href="tel:<?= e(clean_phone((string)$lead['phone'])) ?>"><?= e($lead['phone']) ?></a></dd></div>
        <div><dt class="text-xs uppercase tracking-wider text-muted">Email</dt><dd><?= $lead['email'] ? '<a class="text-tide" href="mailto:'.e($lead['email']).'">'.e($lead['email']).'</a>' : '—' ?></dd></div>
        <div><dt class="text-xs uppercase tracking-wider text-muted">Treatment interest</dt><dd><?= e($lead['treatment_title'] ?: 'General enquiry') ?></dd></div>
        <div><dt class="text-xs uppercase tracking-wider text-muted">Preferred call window</dt><dd><?= e($lead['preferred_window'] ?: 'Anytime') ?></dd></div>
        <?php if ($lead['message']): ?><div><dt class="text-xs uppercase tracking-wider text-muted">Message</dt><dd class="bg-paper rounded-lg p-3 text-muted mt-1"><?= nl2br(e($lead['message'])) ?></dd></div><?php endif; ?>
      </dl>
    </div>
    <div class="bg-white rounded-2xl border border-line p-5">
      <h2 class="font-serif text-lg font-semibold mb-4">Attribution</h2>
      <dl class="text-sm space-y-2 text-muted">
        <div><dt class="inline font-semibold text-ink">Source page:</dt> <dd class="inline"><?= e($lead['source_page'] ?: '—') ?></dd></div>
        <div><dt class="inline font-semibold text-ink">UTM source:</dt> <dd class="inline"><?= e($lead['utm_source'] ?: '—') ?></dd></div>
        <div><dt class="inline font-semibold text-ink">UTM medium:</dt> <dd class="inline"><?= e($lead['utm_medium'] ?: '—') ?></dd></div>
        <div><dt class="inline font-semibold text-ink">UTM campaign:</dt> <dd class="inline"><?= e($lead['utm_campaign'] ?: '—') ?></dd></div>
      </dl>
    </div>
    <form method="post" action="/admin/leads/<?= (int)$lead['id'] ?>" class="bg-white rounded-2xl border border-line p-5 space-y-4">
      <?= Csrf::field() ?>
      <h2 class="font-serif text-lg font-semibold">Pipeline &amp; assignment</h2>
      <div><label class="form-label">Status</label><select class="form-input" name="status"><?php foreach ($statuses as $s): ?><option value="<?= e($s) ?>" <?= $lead['status']===$s?'selected':'' ?>><?= e($s) ?></option><?php endforeach; ?></select></div>
      <div><label class="form-label">Lost reason</label><select class="form-input" name="lost_reason"><option value="">—</option><?php foreach ($reasons as $r): ?><option value="<?= e($r) ?>" <?= $lostReason===$r?'selected':'' ?>><?= e($r) ?></option><?php endforeach; ?></select></div>
      <div><label class="form-label">Assigned to</label><select class="form-input" name="assigned_to"><option value="">Unassigned</option><?php foreach ($users as $u): ?><option value="<?= (int)$u['id'] ?>" <?= (string)$lead['assigned_to']===(string)$u['id']?'selected':'' ?>><?= e($u['name']) ?></option><?php endforeach; ?></select></div>
      <div><label class="form-label">Next follow-up (UTC, e.g. 2026-12-31 10:00:00)</label><input class="form-input" name="next_followup_at" value="<?= e((string)($lead['next_followup_at'] ?? '')) ?>" placeholder="YYYY-MM-DD HH:MM:SS"></div>
      <div class="flex items-center gap-2"><input id="high" type="checkbox" name="priority" value="high" <?= $lead['priority']==='high'?'checked':'' ?>><label for="high" class="text-sm font-medium">High priority</label></div>
      <button class="btn btn-primary w-full" type="submit">Save changes</button>
    </form>
  </div>
  <div class="lg:col-span-7 space-y-5">
    <form method="post" action="/admin/leads/<?= (int)$lead['id'] ?>/note" class="bg-white rounded-2xl border border-line p-5 space-y-3">
      <?= Csrf::field() ?>
      <h2 class="font-serif text-lg font-semibold">Add activity note</h2>
      <div><label class="form-label">Type</label><select class="form-input" name="type"><option value="note">Internal note</option><option value="call">Call logged</option></select></div>
      <div><textarea class="form-input" name="note" rows="3" required placeholder="Call outcome, follow-up details, internal notes…"></textarea></div>
      <button class="btn btn-primary btn-sm" type="submit">Add note</button>
    </form>
    <div class="bg-white rounded-2xl border border-line p-5">
      <h2 class="font-serif text-lg font-semibold mb-4">Activity timeline</h2>
      <?php if (!$activities): ?><p class="text-sm text-muted">No activity yet.</p><?php endif; ?>
      <ol class="space-y-4 border-l border-line ml-2 pl-5">
        <?php foreach ($activities as $a): ?><li class="relative">
          <span class="absolute -left-[27px] top-1 w-3 h-3 rounded-full bg-tide"></span>
          <div class="flex items-center justify-between gap-2 text-xs text-muted"><span class="font-semibold text-ink uppercase tracking-wider"><?= e($a['type']) ?><?= $a['user_name'] ? ' · ' . e($a['user_name']) : '' ?></span><span><?= e(fmt_date($a['created_at'])) ?></span></div>
          <p class="text-sm mt-1 text-ink leading-relaxed"><?= nl2br(e($a['content'])) ?></p>
        </li><?php endforeach; ?>
      </ol>
    </div>
  </div>
</div>
