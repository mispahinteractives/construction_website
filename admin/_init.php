<?php
/**
 * Admin bootstrap: authentication guard and shared layout.
 */
require dirname(__DIR__) . '/includes/bootstrap.php';

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');

const ADMIN_IDLE_TIMEOUT = 7200; // seconds

function current_admin(): ?array
{
    static $admin = false;
    if ($admin !== false) {
        return $admin;
    }
    $admin = null;
    if (!empty($_SESSION['admin_id'])) {
        if (time() - (int) ($_SESSION['admin_seen'] ?? 0) > ADMIN_IDLE_TIMEOUT) {
            unset($_SESSION['admin_id'], $_SESSION['admin_seen']);
            flash('error', 'Your session expired. Please sign in again.');
            return null;
        }
        $admin = db_row('SELECT id, name, email, last_login_at FROM admins WHERE id = ?', [$_SESSION['admin_id']]);
        $_SESSION['admin_seen'] = time();
    }
    return $admin;
}

function require_admin(): array
{
    $admin = current_admin();
    if (!$admin) {
        $_SESSION['admin_return'] = $_SERVER['REQUEST_URI'] ?? null;
        redirect('admin/login.php');
    }
    return $admin;
}

/** Reject a POST without a valid CSRF token. */
function require_csrf(): void
{
    if (!csrf_verify()) {
        flash('error', 'Security token expired. Please try again.');
        redirect(ltrim(substr((string) strtok($_SERVER['REQUEST_URI'], '?'), strlen(base_path())), '/') . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
    }
}

function admin_header(string $title, string $active = ''): void
{
    $admin = current_admin();
    $unread = (int) db_value('SELECT COUNT(*) FROM enquiries WHERE is_read = 0');
    $menu = [
        'dashboard' => ['Dashboard', 'admin/index.php', 'grid'],
        'projects'  => ['Projects', 'admin/projects.php', 'building'],
        'add'       => ['Add Project', 'admin/project-form.php', 'plus'],
        'gallery'   => ['Gallery Images', 'admin/gallery.php', 'images'],
        'services'  => ['Services', 'admin/services.php', 'layers'],
        'enquiries' => ['Enquiries', 'admin/enquiries.php', 'inbox'],
        'account'   => ['Account', 'admin/account.php', 'settings'],
    ];
    ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> · Admin · <?= e(config('company.name')) ?></title>
<link rel="icon" href="<?= e(url('assets/images/favicon.png')) ?>" type="image/png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Outfit:wght@500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
</head>
<body class="admin">
<aside class="sidebar" id="sidebar">
    <a class="sidebar-brand" href="<?= e(url('admin/index.php')) ?>">
        <?= brand_logo(false, 'dark') ?>
    </a>
    <nav class="sidebar-nav" aria-label="Admin">
        <?php foreach ($menu as $key => [$label, $href, $ic]): ?>
            <a href="<?= e(url($href)) ?>" class="<?= $active === $key ? 'active' : '' ?>">
                <?= icon($ic) ?><span><?= e($label) ?></span>
                <?php if ($key === 'enquiries' && $unread): ?><b class="pill"><?= $unread ?></b><?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar-foot">
        <a href="<?= e(url()) ?>" target="_blank" rel="noopener"><?= icon('external') ?><span>View website</span></a>
        <form method="post" action="<?= e(url('admin/logout.php')) ?>">
            <?= csrf_field() ?>
            <button type="submit"><?= icon('logout') ?><span>Sign out</span></button>
        </form>
    </div>
</aside>
<div class="sidebar-backdrop" data-sidebar-close></div>

<div class="admin-main">
    <header class="admin-topbar">
        <button class="icon-btn sidebar-toggle" data-sidebar-toggle aria-label="Toggle menu"><?= icon('menu') ?></button>
        <h1><?= e($title) ?></h1>
        <div class="admin-user">
            <span class="avatar-sm"><?= e(strtoupper(mb_substr($admin['name'] ?? 'A', 0, 1))) ?></span>
            <span class="admin-user-name"><?= e($admin['name'] ?? '') ?></span>
        </div>
    </header>
    <main class="admin-content">
        <?php foreach (get_flashes() as $f): ?>
            <div class="alert alert-<?= e($f['type']) ?>" data-dismissible><?= icon($f['type'] === 'success' ? 'check-circle' : 'x') ?><span><?= e($f['message']) ?></span></div>
        <?php endforeach; ?>
    <?php
}

function admin_footer(): void
{
    ?>
    </main>
</div>
<div class="modal" id="confirmModal" hidden>
    <div class="modal-card" role="alertdialog" aria-modal="true" aria-labelledby="confirmTitle">
        <div class="modal-icon"><?= icon('trash') ?></div>
        <h2 id="confirmTitle">Are you sure?</h2>
        <p data-confirm-text>This action cannot be undone.</p>
        <div class="modal-actions">
            <button type="button" class="btn btn-ghost" data-confirm-cancel>Cancel</button>
            <button type="button" class="btn btn-danger" data-confirm-ok>Delete</button>
        </div>
    </div>
</div>
<script src="<?= asset('js/admin.js') ?>" defer></script>
</body>
</html>
    <?php
}

/** Store every uploaded file in $field as images of $projectId. Returns [savedCount, errors]. */
function save_project_uploads(int $projectId, string $field, string $kind): array
{
    $saved = 0;
    $errors = [];
    $files = Storage::normalizeFiles($_FILES[$field] ?? null);
    if (!$files) {
        return [0, []];
    }
    $order = (int) db_value('SELECT COALESCE(MAX(sort_order), -1) + 1 FROM project_images WHERE project_id = ?', [$projectId]);
    foreach ($files as $file) {
        try {
            $stored = Storage::store($file, 'projects');
            db_insert(
                'INSERT INTO project_images (project_id, kind, storage, file_key, url, thumb_url, caption, width, height, sort_order)
                 VALUES (?, ?, ?, ?, ?, ?, NULL, ?, ?, ?)',
                [$projectId, $kind, $stored['storage'], $stored['file_key'], $stored['url'], $stored['thumb_url'], $stored['width'], $stored['height'], $order++]
            );
            $saved++;
        } catch (RuntimeException $e) {
            $errors[] = $e->getMessage();
        }
    }
    return [$saved, $errors];
}

/** Detect a POST that exceeded post_max_size (PHP silently empties $_POST/$_FILES). */
function post_too_large(): bool
{
    return is_post() && empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0;
}

function upload_limits_text(): string
{
    return 'Up to ' . (int) ini_get('max_file_uploads') . ' images per upload, ' . config('uploads.max_mb') . ' MB each (JPG, PNG' . (isset(Storage::allowedMimes()['image/webp']) ? ', WebP' : '') . ', GIF). Images are resized and optimized automatically.';
}
