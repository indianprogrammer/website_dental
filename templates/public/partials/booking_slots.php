<?php if (!$slots): ?>
  <p class="text-sm text-muted py-3">No appointment times available on <?= e(date('D j M', strtotime($date))) ?>. Please choose another weekday.</p>
<?php else: ?>
  <p class="text-xs text-muted mb-2"><?= count($slots) ?> times available on <?= e(date('l j M Y', strtotime($date))) ?> (<?= e(app_setting('booking_time_label', site_setting('timezone', 'Asia/Kolkata'))) ?>)</p>
  <div class="grid grid-cols-3 sm:grid-cols-4 gap-2">
    <?php foreach ($slots as $i => $time): ?>
      <label class="slot-option slot-pop" style="--i:<?= (int)$i ?>">
        <input type="radio" name="preferred_time" value="<?= e($time) ?>" required class="peer sr-only" <?= old('preferred_time') === $time ? 'checked' : '' ?>>
        <span class="slot-pill"><?= e(date('g:i a', strtotime($time))) ?></span>
      </label>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
