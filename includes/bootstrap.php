<?php
/**
 * Loaded first by every page: configuration, session, database and helpers.
 */
declare(strict_types=1);

define('ROOT_PATH', dirname(__DIR__));

$config = require __DIR__ . '/config.php';
if (is_file(__DIR__ . '/config.local.php')) {
    $config = array_replace_recursive($config, require __DIR__ . '/config.local.php');
}
$GLOBALS['__config'] = $config;

date_default_timezone_set($config['timezone'] ?? 'UTC');
error_reporting(E_ALL);
ini_set('display_errors', $config['debug'] ? '1' : '0');

require __DIR__ . '/functions.php';
require __DIR__ . '/db.php';
require __DIR__ . '/storage.php';
require __DIR__ . '/icons.php';
require __DIR__ . '/partials.php';

if (session_status() !== PHP_SESSION_ACTIVE && PHP_SAPI !== 'cli') {
    session_name('icsess');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => base_path() . '/',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

if (PHP_SAPI !== 'cli') {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}
