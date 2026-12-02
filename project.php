<?php
// The site is a single page now: project details open in a pop-up in the Projects section.
require __DIR__ . '/includes/bootstrap.php';
$slug = (string) ($_GET['slug'] ?? '');
header('Location: ' . url($slug !== '' ? '?project=' . rawurlencode($slug) : '') . '#projects', true, 301);
exit;
