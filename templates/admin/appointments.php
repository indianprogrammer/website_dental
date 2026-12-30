<?php $statuses = ['Pending','Confirmed','Cancelled','Attended']; ?>
<div class="flex flex-wrap items-end justify-between gap-4 mb-6">
  <div><p class="text-xs uppercase tracking-[0.18em] text-tide font-semibold">Schedule</p><h1 class="font-serif text-3xl font-semibold mt-1">Appointments</h1></div>
  <form method="get" action="/admin/appointments" class="flex gap-2 items-center text-sm">
    <select class="form-input w-auto" name="status"><option value="">All statuses</option><?php foreach ($statuses as $s): ?><option value="<?= e($s) ?>" <?= $status===$s?'selected':'' ?>><?= e($s) ?></option><?php endforeach; ?></select>
    <button class="btn btn-outline btn-sm" type="submit">Filter</button>
  </form>
</div>
<div class="bg-white rounded-2xl border border-line overflow-x-auto">
<table class="admin-table"><thead><tr><th>Date &amp; time</th><th>Patient</th><th>Treatment</th><th>Dentist</th><th>Status</th><th>Action</th></tr></thead><tbody>
<?php if (!$appointments): ?><tr><td colspan="6" class="text-center text-muted py-10">No appointments found.</td></tr><?php endif; ?>
<?php foreach ($appointments as $a): ?><tr>
  <td class="font-semibold whitespace-nowrap"><?= e(date('D j M Y', strtotime($a['preferred_date']))) ?> · <?= e(date('g:i a', strtotime($a['preferred_time']))) ?></td>
  <td><a class="text-tide font-semibold hover:underline" href="tel:<?= e(clean_phone((string)$a['phone'])) ?>"><?= e($a['full_name']) ?></a><div class="text-xs text-muted"><?= e($a['phone']) ?></div></td>
  <td><?= e($a['treatment_title'] ?: 'Check-up & clean') ?></td>
  <td class="text-xs text-muted"><?= e($a['practitioner_name'] ?: 'Any') ?></td>
  <td><span class="badge <?= $a['status']==='Confirmed' ? 'badge-booked' : ($a['status']==='Pending' ? 'badge-attempted' : 'badge-lost') ?>"><?= e($a['status']) ?></span></td>
  <td class="whitespace-nowrap">
    <form method="post" action="/admin/appointments/<?= (int)$a['id'] ?>" class="flex gap-2 items-center"><?= Csrf::field() ?>
      <select class="form-input py-1 px-2 text-xs w-auto" name="status">
        <?php foreach ($statuses as $s): ?><option value="<?= e($s) ?>" <?= $a['status']===$s?'selected':'' ?>><?= e($s) ?></option><?php endforeach; ?>
      </select>
      <button class="text-tide text-sm font-semibold hover:underline" type="submit">Save</button>
    </form>
    <?php if ($a['lead_id']): ?><a class="text-xs text-muted hover:underline" href="/admin/leads/<?= (int)$a['lead_id'] ?>">Lead #<?= (int)$a['lead_id'] ?></a><?php endif; ?>
  </td>
</tr><?php endforeach; ?>
</tbody></table>
</div>
