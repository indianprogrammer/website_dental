<div class="flex flex-wrap items-end justify-between gap-4 mb-6">
  <div><p class="text-xs uppercase tracking-[0.18em] text-tide font-semibold">CMS</p><h1 class="font-serif text-3xl font-semibold mt-1">Practitioners</h1></div>
  <a class="btn btn-primary btn-sm" href="/admin/practitioners/new">+ New practitioner</a>
</div>
<div class="bg-white rounded-2xl border border-line overflow-x-auto">
<table class="admin-table"><thead><tr><th>Name</th><th>Role</th><th>Dental registration no.</th><th>Active</th><th></th></tr></thead><tbody>
<?php foreach ($practitioners as $p): ?><tr>
  <td class="font-semibold"><?= e($p['name']) ?></td><td><?= e($p['role']) ?></td><td class="text-muted text-xs"><?= e($p['registration_ref']) ?></td>
  <td><?= $p['is_active'] ? 'Yes' : 'No' ?></td>
  <td class="text-right whitespace-nowrap">
    <a class="text-tide text-sm hover:underline" href="/admin/practitioners/<?= (int)$p['id'] ?>/edit">Edit</a>
    <form method="post" action="/admin/practitioners/<?= (int)$p['id'] ?>/delete" class="inline" onsubmit="return confirm('Delete this practitioner?')"><?= Csrf::field() ?><button class="text-red-700 text-sm hover:underline ml-3" type="submit">Delete</button></form>
  </td>
</tr><?php endforeach; ?>
</tbody></table>
</div>
