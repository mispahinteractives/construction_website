<?php
// The site is a single page now: this address forwards to the Projects section (keeping ?filter=).
require __DIR__ . '/includes/bootstrap.php';
$filter = preg_replace('/[^a-z0-9-]/', '', (string) ($_GET['filter'] ?? ''));
header('Location: ' . url($filter !== '' ? '?filter=' . $filter : '') . '#projects', true, 301);
exit;
