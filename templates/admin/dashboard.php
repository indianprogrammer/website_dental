<div class="flex flex-wrap items-end justify-between gap-4 mb-7">
  <div><p class="text-xs uppercase tracking-[0.18em] text-tide font-semibold">Overview</p><h1 class="font-serif text-3xl font-semibold mt-1">Dashboard</h1></div>
  <a class="btn btn-primary btn-sm" href="/admin/leads">View all leads →</a>
</div>
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
  <?php
  $cards = [
    ['New today', $stats['new_today'], 'text-tide'],
    ['Uncontacted', $stats['uncontacted'], 'text-ink'],
    ['High priority', $stats['high_priority'], 'text-red-600'],
    ['Upcoming appointments', $stats['upcoming'], 'text-tide'],
  ];
  foreach ($cards as [$label, $val, $color]): ?>
    <div class="bg-white rounded-2xl border border-line p-5"><p class="text-xs uppercase tracking-wider text-muted font-semibold"><?= e($label) ?></p><p class="font-serif text-4xl font-semibold mt-2 <?= $color ?>"><?= (int)$val ?></p></div>
  <?php endforeach; ?>
</div>
<div class="grid md:grid-cols-2 gap-4 mt-4">
  <?php foreach ([7, 30] as $days): $total = $stats['total_' . $days]; $booked = $stats['booked_' . $days]; $rate = $total ? round($booked / $total * 100) : 0; ?>
    <div class="bg-white rounded-2xl border border-line p-5 flex items-center justify-between">
      <div><p class="text-xs uppercase tracking-wider text-muted font-semibold">Conversion · <?= $days ?> days</p><p class="font-serif text-3xl font-semibold mt-1"><?= $rate ?>%</p><p class="text-xs text-muted mt-1"><?= $booked ?> booked / <?= $total ?> leads</p></div>
      <div class="w-24 h-24 rounded-full flex items-center justify-center font-semibold text-tide" style="background:conic-gradient(#0f4c5c <?= $rate ?>%, #e6f0f1 0)"><span class="w-16 h-16 rounded-full bg-white flex items-center justify-center"><?= $rate ?>%</span></div>
    </div>
  <?php endforeach; ?>
</div>
<?php if ($overdueList): ?>
<section class="mt-8">
  <h2 class="font-serif text-xl font-semibold mb-3">Overdue follow-ups</h2>
  <div class="bg-white rounded-2xl border border-line overflow-x-auto"><table class="admin-table"><thead><tr><th>Lead</th><th>Phone</th><th>Status</th><th>Follow-up due</th><th></th></tr></thead><tbody>
  <?php foreach ($overdueList as $l): ?><tr><td class="font-semibold"><a class="text-tide hover:underline" href="/admin/leads/<?= (int)$l['id'] ?>"><?= e($l['full_name']) ?></a></td><td><?= e($l['phone']) ?></td><td><?= e($l['status']) ?></td><td class="text-red-700 font-medium"><?= e(fmt_date($l['next_followup_at'])) ?></td><td><a class="text-tide text-sm" href="/admin/leads/<?= (int)$l['id'] ?>">Open →</a></td></tr><?php endforeach; ?>
  </tbody></table></div>
</section>
<?php endif; ?>
<section class="mt-8">
  <h2 class="font-serif text-xl font-semibold mb-3">Recent leads</h2>
  <div class="bg-white rounded-2xl border border-line overflow-x-auto"><table class="admin-table"><thead><tr><th>Lead</th><th>Phone</th><th>Treatment</th><th>Priority</th><th>Status</th><th>Received</th></tr></thead><tbody>
  <?php foreach ($recent as $l): ?><tr>
    <td class="font-semibold"><a class="text-tide hover:underline" href="/admin/leads/<?= (int)$l['id'] ?>"><?= e($l['full_name']) ?></a></td>
    <td><?= e($l['phone']) ?></td><td><?= e($l['treatment_title'] ?: '—') ?></td>
    <td><?= $l['priority'] === 'high' ? '<span class="badge badge-high">High</span>' : 'Normal' ?></td>
    <td><?= e($l['status']) ?></td><td class="text-muted"><?= e(fmt_date($l['created_at'])) ?></td>
  </tr><?php endforeach; ?>
  </tbody></table></div>
</section>
