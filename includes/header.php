<?php
/**
 * Public site header. Set before including:
 *   $page = ['title' => '', 'description' => '', 'nav' => 'home', 'image' => 'assets/...'];
 */
$page = ($page ?? []) + ['title' => '', 'description' => config('company.description'), 'nav' => '', 'image' => 'assets/images/samples/hero-1.jpg'];
$company = config('company');
$fullTitle = $page['title'] ? $page['title'] . ' | ' . $company['name'] : $company['name'] . ' — ' . $company['tagline'];
// Single-page site: every menu item jumps to a section of index.php.
$nav = [
    'home'     => ['Home', '#home'],
    'about'    => ['About Us', '#about'],
    'services' => ['Services', '#services'],
    'projects' => ['Projects', '#projects'],
    'contact'  => ['Contact', '#contact'],
];
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($fullTitle) ?></title>
<meta name="description" content="<?= e(excerpt($page['description'], 160)) ?>">
<meta name="theme-color" content="#16181b">
<link rel="canonical" href="<?= e(absolute_url($page['canonical'] ?? ltrim(substr((string) strtok($_SERVER['REQUEST_URI'] ?? '/', '?'), strlen(base_path())), '/'))) ?>">
<meta property="og:type" content="website">
<meta property="og:title" content="<?= e($fullTitle) ?>">
<meta property="og:description" content="<?= e(excerpt($page['description'], 200)) ?>">
<meta property="og:image" content="<?= e(preg_match('#^https?://#', $page['image']) ? $page['image'] : absolute_url($page['image'])) ?>">
<script>document.documentElement.classList.add("js")</script>
<link rel="icon" href="<?= e(url('assets/images/favicon.png')) ?>" type="image/png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Outfit:wght@500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/style.css') ?>">
<?php if (!empty($page['preload'])): ?><link rel="preload" as="image" href="<?= e(img_src($page['preload'])) ?>" fetchpriority="high"><?php endif; ?>
</head>
<body class="page-<?= e($page['nav'] ?: 'default') ?>">
<a class="skip-link" href="#main">Skip to content</a>

<div class="topbar">
    <div class="container topbar-inner">
        <div class="topbar-info">
            <span><?= icon('map-pin') ?><?= e($company['address']) ?></span>
            <span><?= icon('clock') ?><?= e($company['hours']) ?></span>
        </div>
        <div class="topbar-info">
            <a href="tel:<?= e($company['phone_href']) ?>"><?= icon('phone') ?><?= e($company['phone']) ?></a>
            <a href="mailto:<?= e($company['email']) ?>"><?= icon('mail') ?><?= e($company['email']) ?></a>
        </div>
    </div>
</div>

<header class="site-header" id="siteHeader">
    <div class="container header-inner">
        <a class="brand" href="<?= e(url()) ?>" aria-label="<?= e($company['name']) ?> home">
            <?= brand_logo(false, 'auto') ?>
        </a>
        <nav class="main-nav" id="mainNav" aria-label="Main">
            <ul>
                <?php foreach ($nav as $key => [$label, $href]): ?>
                    <li><a href="<?= e(url($href)) ?>" data-section="<?= e(ltrim($href, '#')) ?>" class="<?= $page['nav'] === $key ? 'active' : '' ?>"><?= e($label) ?></a></li>
                <?php endforeach; ?>
            </ul>
            <div class="nav-mobile-extra">
                <a class="btn btn-primary btn-block" href="<?= e(url('#contact')) ?>">Get a Free Quote</a>
                <a href="tel:<?= e($company['phone_href']) ?>"><?= icon('phone') ?><?= e($company['phone']) ?></a>
                <a href="mailto:<?= e($company['email']) ?>"><?= icon('mail') ?><?= e($company['email']) ?></a>
            </div>
        </nav>
        <div class="header-actions">
            <a class="header-phone" href="tel:<?= e($company['phone_href']) ?>">
                <span class="header-phone-icon"><?= icon('phone') ?></span>
                <span><small>Call us anytime</small><strong><?= e($company['phone']) ?></strong></span>
            </a>
            <a class="btn btn-primary btn-sm header-cta" href="<?= e(url('#contact')) ?>">Free Quote</a>
            <button class="nav-toggle" id="navToggle" aria-label="Open menu" aria-expanded="false" aria-controls="mainNav">
                <span></span><span></span><span></span>
            </button>
        </div>
    </div>
</header>

<main id="main">
