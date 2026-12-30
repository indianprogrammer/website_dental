<?php $settings = $settings ?? clinic(); ?>
<header class="site-header bg-paper/95 backdrop-blur border-b border-line sticky top-0 z-40">
  <div class="max-w-6xl mx-auto px-5 h-18 flex items-center justify-between gap-4">
    <a href="/" class="flex items-center gap-2 sm:gap-3 min-w-0 group" aria-label="<?= e($settings['name']) ?> home">
      <span class="brand-mark shrink-0" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5.5c-2.1-1.4-5.2-1.7-6.7.5-1.5 2.2-.6 5.4.4 8.2.7 2 .9 4.3 2.1 4.8 1.3.5 2-1.5 2.5-3.3.4-1.4 1.1-2 1.7-2s1.3.6 1.7 2c.5 1.8 1.2 3.8 2.5 3.3 1.2-.5 1.4-2.8 2.1-4.8 1-2.8 1.9-6 .4-8.2-1.5-2.2-4.6-1.9-6.7-.5Z"/></svg></span>
      <span class="leading-tight min-w-0">
        <span class="block font-serif text-base sm:text-xl font-semibold tracking-tight truncate group-hover:text-tide transition"><?= e($settings['name']) ?></span>
        <span class="hidden sm:block text-[11px] uppercase tracking-[0.18em] text-muted"><?= e($settings['suburb']) ?>, <?= e($settings['state']) ?> · Dentist</span>
      </span>
    </a>
    <nav class="hidden lg:flex items-center gap-7 text-sm font-medium" aria-label="Main navigation">
      <a class="nav-link" href="/treatments"><?= e(content('nav_treatments')) ?></a>
      <a class="nav-link" href="/team"><?= e(content('nav_team')) ?></a>
      <a class="nav-link" href="/fees"><?= e(content('nav_fees')) ?></a>
      <a class="nav-link" href="/contact"><?= e(content('nav_contact')) ?></a>
      <?php if (site_flag('show_booking')): ?><a class="btn btn-outline btn-sm" href="/book"><?= e(content('nav_book')) ?></a><?php endif; ?>
      <?php if (site_flag('show_callback_drawer')): ?><button class="btn btn-primary btn-sm" type="button" @click="$dispatch('open-callback')"><?= e(content('nav_callback')) ?></button><?php endif; ?>
    </nav>
    <div class="flex lg:hidden items-center gap-2 shrink-0">
      <a class="text-xs sm:text-sm font-semibold text-tide whitespace-nowrap" href="tel:<?= e(clean_phone((string)$settings['phone'])) ?>"><span class="sm:hidden"><?= e(content('mobile_call_label')) ?></span><span class="hidden sm:inline"><?= e($settings['phone']) ?></span></a>
      <button class="menu-btn" type="button" x-data @click="$dispatch('open-callback')" aria-label="Open menu and callback">☰</button>
    </div>
  </div>
  <div class="lg:hidden border-t border-line bg-white px-4 sm:px-5 py-2 flex items-center justify-between gap-1 text-xs whitespace-nowrap">
    <a class="nav-link" href="/treatments"><?= e(content('nav_treatments')) ?></a>
    <a class="nav-link" href="/team"><?= e(content('nav_team_short')) ?></a>
    <a class="nav-link" href="/fees"><?= e(content('nav_fees')) ?></a>
    <a class="nav-link" href="/contact"><?= e(content('nav_contact')) ?></a>
    <?php if (site_flag('show_booking')): ?><a class="nav-link font-semibold text-tide" href="/book"><?= e(content('nav_book_short')) ?></a><?php endif; ?>
  </div>
</header>
