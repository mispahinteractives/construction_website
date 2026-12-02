<?php
/**
 * Export the single-page website to a static index.html (in the project folder).
 *
 * The page is rendered by the running site (XAMPP must be on), then every link,
 * image and script path is made relative so index.html also works when it is
 * opened directly from disk or uploaded to plain HTML hosting together with
 * the assets/ (and uploads/) folders.
 *
 * Run it again after changing projects or services in the admin dashboard:
 *     php tools/export-html.php [site-url]
 * Default site-url: http://localhost/aim/construction_website
 *
 * In index.html the contact form opens the visitor's e-mail app (there is no
 * PHP to save enquiries); index.php keeps working as before.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$base = rtrim($argv[1] ?? 'http://localhost/aim/construction_website', '/');
$path = rtrim((string) parse_url($base, PHP_URL_PATH), '/');      // e.g. /aim/construction_website
$root = dirname(__DIR__);
$config = require $root . '/includes/config.php';
$email = $config['company']['email'] ?? '';

$html = @file_get_contents($base . '/', false, stream_context_create(['http' => ['timeout' => 20]]));
if ($html === false || stripos($html, '<html') === false) {
    fwrite(STDERR, "Could not load $base/ (is Apache running in XAMPP?)\n");
    exit(1);
}

// Absolute localhost URLs are useless in a static copy.
$html = preg_replace('#<link rel="canonical"[^>]*>\s*#', '', $html);
$html = preg_replace('#<meta property="og:image"[^>]*>\s*#', '', $html);

// Make every site path relative.
$html = str_replace($base . '/', '', $html);
$html = str_replace(['href="' . $path . '/"', 'href="' . $path . '"'], 'href="#home"', $html);
$html = str_replace($path . '/', '', $html);

// Contact form: e-mail instead of the PHP endpoint; drop the session token.
$html = preg_replace('#<input type="hidden" name="_csrf"[^>]*>#', '', $html);
$html = preg_replace(
    '#<form id="contactForm" action="[^"]*"#',
    '<form id="contactForm" action="mailto:' . htmlspecialchars($email, ENT_QUOTES) . '" data-mailto="' . htmlspecialchars($email, ENT_QUOTES) . '"',
    $html
);

// Mark the page as static (main.js re-randomises the illustrations on every visit).
$html = preg_replace('#<html lang="en">#', '<html lang="en" data-static>', $html, 1);
$html = preg_replace(
    '#^<!doctype html>#i',
    "<!doctype html>\n<!-- Static copy of index.php, generated " . date('Y-m-d H:i') . ". Regenerate: php tools/export-html.php -->",
    $html,
    1
);

file_put_contents($root . '/index.html', $html);
echo 'Wrote ' . $root . '/index.html (' . number_format(strlen($html)) . " bytes)\n";
