<div class="flex flex-wrap items-end justify-between gap-4 mb-6">
  <div><p class="text-xs uppercase tracking-[0.18em] text-tide font-semibold">CMS</p><h1 class="font-serif text-3xl font-semibold mt-1">Treatments</h1></div>
  <a class="btn btn-primary btn-sm" href="/admin/treatments/new">+ New treatment</a>
</div>
<div class="bg-white rounded-2xl border border-line overflow-x-auto">
<table class="admin-table"><thead><tr><th>Title</th><th>Slug</th><th>Category</th><th>From (AUD)</th><th>Published</th><th></th></tr></thead><tbody>
<?php foreach ($treatments as $t): ?><tr>
  <td class="font-semibold"><?= e($t['title']) ?></td><td class="text-muted font-mono text-xs"><?= e($t['slug']) ?></td>
  <td><?= e($t['category']) ?></td><td><?= $t['price_from_aud'] ? '$'.number_format((int)$t['price_from_aud']) : '—' ?></td>
  <td><?= $t['is_published'] ? 'Yes' : 'Draft' ?></td>
  <td class="text-right whitespace-nowrap">
    <a class="text-tide text-sm hover:underline" href="/admin/treatments/<?= (int)$t['id'] ?>/edit">Edit</a>
    <form method="post" action="/admin/treatments/<?= (int)$t['id'] ?>/delete" class="inline" onsubmit="return confirm('Delete this treatment?')"><?= Csrf::field() ?><button class="text-red-700 text-sm hover:underline ml-3" type="submit">Delete</button></form>
  </td>
</tr><?php endforeach; ?>
</tbody></table>
</div>
