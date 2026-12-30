<div class="flex flex-wrap items-end justify-between gap-4 mb-6">
  <div><p class="text-xs uppercase tracking-[0.18em] text-tide font-semibold">CMS</p><h1 class="font-serif text-3xl font-semibold mt-1">FAQs</h1></div>
</div>
<div class="grid lg:grid-cols-12 gap-6 items-start">
  <div class="lg:col-span-7 bg-white rounded-2xl border border-line overflow-x-auto">
    <table class="admin-table"><thead><tr><th>Question</th><th>Treatment</th><th></th></tr></thead><tbody>
    <?php foreach ($faqs as $f): ?><tr>
      <td class="font-medium"><?= e($f['question']) ?></td>
      <td class="text-muted text-xs"><?= e($f['treatment_title'] ?: 'General') ?></td>
      <td class="text-right"><form method="post" action="/admin/faqs/<?= (int)$f['id'] ?>/delete"><?= Csrf::field() ?><button class="text-red-700 text-sm hover:underline" type="submit">Delete</button></form></td>
    </tr><?php endforeach; ?>
    </tbody></table>
  </div>
  <form method="post" action="/admin/faqs" class="lg:col-span-5 bg-white rounded-2xl border border-line p-5 space-y-3">
    <?= Csrf::field() ?>
    <h2 class="font-serif text-lg font-semibold">Add / edit FAQ</h2>
    <div><label class="form-label">Question *</label><input class="form-input" name="question" required></div>
    <div><label class="form-label">Answer (Markdown)</label><textarea class="form-input" name="answer_md" rows="4"></textarea></div>
    <div class="grid grid-cols-2 gap-3">
      <div><label class="form-label">Treatment</label><select class="form-input" name="treatment_id"><option value="">General (all pages)</option><?php foreach ($treatments as $t): ?><option value="<?= (int)$t['id'] ?>"><?= e($t['title']) ?></option><?php endforeach; ?></select></div>
      <div><label class="form-label">Sort order</label><input class="form-input" name="sort_order" type="number" value="0"></div>
    </div>
    <button class="btn btn-primary btn-sm" type="submit">Save FAQ</button>
  </form>
</div>
