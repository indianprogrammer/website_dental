<?php
$statuses = ['New','Attempted Contact','Contacted','Booked','Lost'];
$badgeClass = ['New'=>'badge-new','Attempted Contact'=>'badge-attempted','Contacted'=>'badge-contacted','Booked'=>'badge-booked','Lost'=>'badge-lost'];
$filter = [
  'q' => (string)($_GET['q'] ?? ''), 'status' => (string)($_GET['status'] ?? ''),
  'priority' => (string)($_GET['priority'] ?? ''), 'treatment' => (string)($_GET['treatment'] ?? ''),
  'from' => (string)($_GET['from'] ?? ''), 'to' => (string)($_GET['to'] ?? ''),
];
?>
<div class="flex flex-wrap items-end justify-between gap-4 mb-6">
  <div><p class="text-xs uppercase tracking-[0.18em] text-tide font-semibold">CRM-lite</p><h1 class="font-serif text-3xl font-semibold mt-1">Leads <span class="text-muted text-lg font-normal">(<?= count($leads) ?>)</span></h1></div>
  <a class="btn btn-outline btn-sm" href="/admin/leads/export?<?= e(http_build_query(array_filter($filter))) ?>">Export filtered CSV ↓</a>
</div>
<form method="get" action="/admin/leads" class="bg-white rounded-2xl border border-line p-4 grid grid-cols-2 lg:grid-cols-6 gap-3 items-end mb-5">
  <div class="col-span-2 lg:col-span-1"><label class="form-label">Search</label><input class="form-input" name="q" value="<?= e($filter['q']) ?>" placeholder="Name, phone, email"></div>
  <div><label class="form-label">Status</label><select class="form-input" name="status"><option value="">All</option><?php foreach ($statuses as $s): ?><option value="<?= e($s) ?>" <?= $filter['status']===$s?'selected':'' ?>><?= e($s) ?></option><?php endforeach; ?></select></div>
  <div><label class="form-label">Priority</label><select class="form-input" name="priority"><option value="">All</option><option value="high" <?= $filter['priority']==='high'?'selected':'' ?>>High</option><option value="normal" <?= $filter['priority']==='normal'?'selected':'' ?>>Normal</option></select></div>
  <div><label class="form-label">Treatment</label><select class="form-input" name="treatment"><option value="">All</option><?php foreach ($treatments as $t): ?><option value="<?= e($t['slug']) ?>" <?= $filter['treatment']===$t['slug']?'selected':'' ?>><?= e($t['title']) ?></option><?php endforeach; ?></select></div>
  <div><label class="form-label">From</label><input class="form-input" name="from" type="date" value="<?= e($filter['from']) ?>"></div>
  <div class="flex gap-2"><div class="flex-1"><label class="form-label">To</label><input class="form-input" name="to" type="date" value="<?= e($filter['to']) ?>"></div><button class="btn btn-primary btn-sm" type="submit" style="margin-bottom:1px">Go</button></div>
</form>
<div class="bg-white rounded-2xl border border-line overflow-x-auto">
<table class="admin-table">
  <thead><tr><th>Lead</th><th>Phone</th><th>Treatment</th><th>Priority</th><th>Status</th><th>Follow-up</th><th>Received</th></tr></thead>
  <tbody>
  <?php if (!$leads): ?><tr><td colspan="7" class="text-center text-muted py-10">No leads match these filters.</td></tr><?php endif; ?>
  <?php foreach ($leads as $l): ?><tr>
    <td class="font-semibold"><a class="text-tide hover:underline" href="/admin/leads/<?= (int)$l['id'] ?>">#<?= (int)$l['id'] ?> <?= e($l['full_name']) ?></a></td>
    <td><a href="tel:<?= e(clean_phone((string)$l['phone'])) ?>" class="hover:underline"><?= e($l['phone']) ?></a></td>
    <td><?= e($l['treatment_title'] ?: '—') ?></td>
    <td><?= $l['priority']==='high' ? '<span class="badge badge-high">High</span>' : '—' ?></td>
    <td><span class="badge <?= $badgeClass[$l['status']] ?? 'badge-lost' ?>"><?= e($l['status']) ?></span></td>
    <td class="text-muted text-xs"><?= $l['next_followup_at'] ? e(fmt_date($l['next_followup_at'])) : '—' ?></td>
    <td class="text-muted text-xs"><?= e(fmt_date($l['created_at'])) ?></td>
  </tr><?php endforeach; ?>
  </tbody>
</table>
</div>
