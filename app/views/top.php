<?php
/** Page header. Variables: $title, $description, $active (nav key), $path (canonical), $noindex, $turnstile, $head */
$title       = $title ?? 'Millennium Group';
$description = $description ?? t('meta.default');
$active      = $active ?? '';
$path        = $path ?? null;
$nav = ['jobs' => '/jobs.php', 'services' => '/services.php', 'government' => '/government.php', 'about' => '/about.php', 'helpdesk' => '/helpdesk/', 'contact' => '/contact.php'];
$phone = (string)cfg('site.phone_primary');
?>
<!DOCTYPE html>
<html lang="<?= e(lang()) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($description) ?>">
<?php if (!empty($noindex)): ?>
<meta name="robots" content="noindex, nofollow">
<meta name="referrer" content="no-referrer">
<?php else: ?>
<meta name="robots" content="index, follow">
<?php endif; ?>
<?php if ($path !== null): ?>
<link rel="canonical" href="<?= e(absolute_url($path)) ?>">
<meta property="og:url" content="<?= e(absolute_url($path)) ?>">
<?php endif; ?>
<meta property="og:type" content="website">
<meta property="og:site_name" content="Millennium Group">
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:description" content="<?= e($description) ?>">
<meta property="og:image" content="<?= e(absolute_url('/assets/img/og-image.jpg')) ?>">
<meta name="twitter:card" content="summary_large_image">
<meta name="theme-color" content="#FFFFFF">
<link rel="icon" href="<?= e(url('/assets/img/favicon.ico')) ?>" sizes="any">
<link rel="icon" type="image/png" sizes="32x32" href="<?= e(url('/assets/img/favicon-32x32.png')) ?>">
<link rel="apple-touch-icon" href="<?= e(url('/assets/img/apple-touch-icon.png')) ?>">
<link rel="manifest" href="<?= e(url('/site.webmanifest')) ?>">
<link rel="preload" href="<?= e(url('/assets/fonts/montserrat-latin-700-normal.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?= e(url('/assets/fonts/inter-latin-400-normal.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(asset('css/site.css')) ?>">
<script src="<?= e(asset('js/site.js')) ?>" defer></script>
<?php if (!empty($turnstile) && turnstile_enabled()): ?>
<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
<?php endif; ?>
<?= $head ?? '' ?>
</head>
<body class="site" data-chars="<?= e(t('ui.chars')) ?>" data-copied="<?= e(t('ui.copied')) ?>">
<a class="skip-link" href="#main"><?= e(t('nav.skip')) ?></a>

<div class="ticker">
  <div class="container ticker-inner">
    <span class="ticker-tag"><?= e(t('ui.tag')) ?></span>
    <div class="ticker-contact">
      <a href="mailto:<?= e(cfg('site.email_public')) ?>"><?= icon('mail') ?><?= e(cfg('site.email_public')) ?></a>
      <a href="<?= e(phone_href($phone)) ?>"><?= icon('phone') ?><?= e($phone) ?></a>
    </div>
  </div>
</div>

<header class="site-header">
  <div class="container header-inner">
    <a class="brand" href="<?= e(url('/')) ?>" aria-label="<?= e(t('nav.home_label')) ?>">
      <img class="brand-logo" src="<?= e(url('/assets/img/millennium-logo.png')) ?>" alt="Millennium Group" width="200" height="45">
    </a>
    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav" aria-label="<?= e(t('nav.open')) ?>" data-open="<?= e(t('nav.open')) ?>" data-close="<?= e(t('nav.close')) ?>">
      <?= icon('menu', 'icon icon-open') ?><?= icon('close', 'icon icon-close') ?>
    </button>
    <nav id="site-nav" class="site-nav" aria-label="<?= e(t('nav.main')) ?>">
      <ul>
        <?php foreach ($nav as $key => $href): ?>
        <li><a href="<?= e(url($href)) ?>"<?= $active === $key ? ' aria-current="page"' : '' ?>><?= e(t('nav.' . $key)) ?></a></li>
        <?php endforeach; ?>
      </ul>
      <div class="nav-actions">
        <a class="btn btn-primary btn-sm" href="<?= e(url('/contact.php?topic=staffing')) ?>"><?= e(t('nav.hire')) ?></a>
      </div>
    </nav>
  </div>
</header>

<main id="main">
<?php foreach (take_flashes() as $f): ?>
  <div class="container"><div class="alert alert-<?= e($f['type']) ?>" role="status"><?= e($f['message']) ?></div></div>
<?php endforeach; ?>
