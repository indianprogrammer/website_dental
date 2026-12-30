<?php
$seo = $seo ?? seo_meta();
$schema = $schema ?? structured_data();
$ogSiteName = (string)(clinic()['name'] ?? 'Dental Clinic');
$verificationGoogle = site_setting('google_site_verification');
$verificationBing = site_setting('bing_site_verification');
$gaId = site_setting('ga_measurement_id');
$gtmId = site_setting('gtm_id');
?>
<meta name="robots" content="<?= e($seo['robots']) ?>">
<?php if ($seo['canonical'] !== ''): ?>
<link rel="canonical" href="<?= e($seo['canonical']) ?>">
<?php endif; ?>
<meta property="og:title" content="<?= e($seo['og_title']) ?>">
<meta property="og:description" content="<?= e($seo['og_desc']) ?>">
<meta property="og:type" content="<?= e($seo['og_type']) ?>">
<meta property="og:url" content="<?= e($seo['canonical'] ?: current_url()) ?>">
<meta property="og:site_name" content="<?= e($ogSiteName) ?>">
<meta property="og:locale" content="<?= e(site_setting('site_locale', 'en_US')) ?>">
<?php if ($seo['og_image'] !== ''): ?>
<meta property="og:image" content="<?= e($seo['og_image']) ?>">
<meta property="og:image:alt" content="<?= e($seo['og_title']) ?>">
<meta name="twitter:image" content="<?= e($seo['og_image']) ?>">
<?php endif; ?>
<meta name="twitter:card" content="<?= e(site_setting('twitter_card', 'summary_large_image')) ?>">
<meta name="twitter:title" content="<?= e($seo['og_title']) ?>">
<meta name="twitter:description" content="<?= e($seo['og_desc']) ?>">
<?php if (site_setting('twitter_site') !== ''): ?><meta name="twitter:site" content="<?= e(site_setting('twitter_site')) ?>"><?php endif; ?>
<meta name="theme-color" content="#0f4c5c">
<?php if ($verificationGoogle !== ''): ?><meta name="google-site-verification" content="<?= e($verificationGoogle) ?>"><?php endif; ?>
<?php if ($verificationBing !== ''): ?><meta name="msvalidate.01" content="<?= e($verificationBing) ?>"><?php endif; ?>
<?php if (!empty($schema['@graph'])): ?>
<script type="application/ld+json"><?= json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_HEX_TAG) ?></script>
<?php endif; ?>
<?php if ($gtmId !== ''): ?>
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','<?= e($gtmId) ?>');</script>
<?php endif; ?>
<?php if ($gaId !== ''): ?>
<script async src="https://www.googletagmanager.com/gtag/js?id=<?= e($gaId) ?>"></script>
<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','<?= e($gaId) ?>');</script>
<?php endif; ?>
<?= site_setting('head_scripts') ?>
