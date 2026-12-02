<?php
require __DIR__ . '/_init.php';

if (current_admin()) {
    redirect('admin/index.php');
}

const MAX_ATTEMPTS = 5;
const LOCKOUT_MINUTES = 15;

$error = '';
$email = '';
$ip = client_ip();
$attempts = (int) db_value('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND attempted_at > (NOW() - INTERVAL ' . LOCKOUT_MINUTES . ' MINUTE)', [$ip]);

if (is_post()) {
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!csrf_verify()) {
        $error = 'Your session expired. Please try again.';
    } elseif ($attempts >= MAX_ATTEMPTS) {
        $error = 'Too many failed attempts. Please wait ' . LOCKOUT_MINUTES . ' minutes and try again.';
    } elseif ($email === '' || $password === '') {
        $error = 'Please enter your e-mail and password.';
    } else {
        $admin = db_row('SELECT * FROM admins WHERE email = ?', [$email]);
        // Hash even for unknown e-mails so response time does not reveal which accounts exist.
        $hash = $admin['password_hash'] ?? password_hash($password, PASSWORD_DEFAULT);
        if ($admin && password_verify($password, $hash)) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int) $admin['id'];
            $_SESSION['admin_seen'] = time();
            unset($_SESSION['_csrf']);
            db_exec('DELETE FROM login_attempts WHERE ip = ?', [$ip]);
            db_exec('UPDATE admins SET last_login_at = NOW() WHERE id = ?', [$admin['id']]);
            if (password_needs_rehash($admin['password_hash'], PASSWORD_DEFAULT)) {
                db_exec('UPDATE admins SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $admin['id']]);
            }
            $return = $_SESSION['admin_return'] ?? null;
            unset($_SESSION['admin_return']);
            // Only follow same-site admin paths.
            if ($return && str_starts_with($return, base_path() . '/admin/') && !str_contains($return, '//')) {
                header('Location: ' . $return);
                exit;
            }
            redirect('admin/index.php');
        }
        db_exec('INSERT INTO login_attempts (ip) VALUES (?)', [$ip]);
        db_exec('DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 1 DAY)');
        $attempts++;
        $left = MAX_ATTEMPTS - $attempts;
        $error = 'Incorrect e-mail or password.' . ($left > 0 && $left <= 2 ? " {$left} attempt" . ($left > 1 ? 's' : '') . ' left.' : '');
    }
}
$flashes = get_flashes();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Admin Login · <?= e(config('company.name')) ?></title>
<link rel="icon" href="<?= e(url('assets/images/favicon.png')) ?>" type="image/png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Outfit:wght@500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
</head>
<body class="auth-page">
<div class="auth-visual" style="background-image:url('<?= e(url('assets/images/samples/hero-1.jpg')) ?>')">
    <div>
        <span class="auth-visual-brand"><?= brand_logo(true, 'dark') ?></span>
        <h2>Manage your projects, gallery and enquiries in one place.</h2>
    </div>
</div>
<main class="auth-card">
    <div class="auth-brand"><?= brand_logo(false, 'light') ?></div>
    <h1>Welcome back</h1>
    <p class="muted">Sign in to the admin dashboard.</p>
    <?php foreach ($flashes as $f): ?><div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div><?php endforeach; ?>
    <?php if ($error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="stack" novalidate data-validate>
        <?= csrf_field() ?>
        <label class="field"><span>E-mail address</span>
            <input type="email" name="email" value="<?= e($email) ?>" required autocomplete="username" autofocus>
        </label>
        <label class="field"><span>Password</span>
            <span class="password-wrap">
                <input type="password" name="password" required autocomplete="current-password">
                <button type="button" class="password-toggle" data-password-toggle aria-label="Show password"><?= icon('eye') ?></button>
            </span>
        </label>
        <button class="btn btn-primary btn-block" type="submit"><?= icon('lock') ?> Sign in</button>
    </form>
    <a class="back-link" href="<?= e(url()) ?>"><?= icon('chevron-left') ?> Back to website</a>
</main>
<script src="<?= asset('js/admin.js') ?>" defer></script>
</body>
</html>
