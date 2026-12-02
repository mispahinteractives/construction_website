<?php
/**
 * One-time installer: creates the database, tables, the first admin account and
 * (optionally) sample content. Locks itself afterwards (install/.installed).
 *
 * Browser: open /install/ and fill in the form.
 * CLI:     php install/index.php --email=you@example.com --password='secret' [--name=Admin] [--no-samples]
 */
require dirname(__DIR__) . '/includes/bootstrap.php';
require __DIR__ . '/seed.php';

$lockFile = __DIR__ . '/.installed';

function run_install(string $name, string $email, string $password, bool $samples): void
{
    $c = config('db');
    $server = new PDO(
        sprintf('mysql:host=%s;port=%d;charset=%s', $c['host'], $c['port'], $c['charset']),
        $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    $dbName = str_replace('`', '', $c['name']);
    $server->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

    $sql = file_get_contents(__DIR__ . '/schema.sql');
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
        db()->exec($statement);
    }

    seed_categories();
    if ($samples && !db_value('SELECT COUNT(*) FROM projects') && !db_value('SELECT COUNT(*) FROM services')) {
        seed_sample_content();
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    if (db_value('SELECT id FROM admins WHERE email = ?', [$email])) {
        db_exec('UPDATE admins SET name = ?, password_hash = ? WHERE email = ?', [$name, $hash, $email]);
    } else {
        db_exec('INSERT INTO admins (name, email, password_hash) VALUES (?, ?, ?)', [$name, $email, $hash]);
    }

    $uploads = ROOT_PATH . '/' . trim((string) config('storage.local.dir', 'uploads'), '/');
    if (!is_dir($uploads)) {
        @mkdir($uploads, 0755, true);
    }
}

function validate_install(string $name, string $email, string $password, string $confirm): array
{
    $errors = [];
    if ($name === '') $errors[] = 'Please enter the administrator name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid e-mail address.';
    if (strlen($password) < 10) $errors[] = 'The password must be at least 10 characters.';
    if ($password !== $confirm) $errors[] = 'The passwords do not match.';
    return $errors;
}

/* ---------- CLI ---------- */
if (PHP_SAPI === 'cli') {
    $opts = getopt('', ['name::', 'email:', 'password:', 'no-samples']);
    $name = $opts['name'] ?? 'Administrator';
    $email = $opts['email'] ?? '';
    $password = $opts['password'] ?? '';
    $errors = validate_install($name, $email, $password, $password);
    if ($errors) {
        fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL . "Usage: php install/index.php --email=you@example.com --password='secret' [--name=Admin] [--no-samples]" . PHP_EOL);
        exit(1);
    }
    run_install($name, $email, $password, !isset($opts['no-samples']));
    file_put_contents($lockFile, date('c'));
    echo "Installed. Admin login: {$email}" . PHP_EOL;
    exit(0);
}

/* ---------- Browser ---------- */
$installed = is_file($lockFile);
$errors = [];
$done = false;
$form = ['name' => 'Administrator', 'email' => '', 'samples' => true];

if (!$installed && is_post()) {
    $form = [
        'name'    => trim((string) ($_POST['name'] ?? '')),
        'email'   => trim((string) ($_POST['email'] ?? '')),
        'samples' => !empty($_POST['samples']),
    ];
    $password = (string) ($_POST['password'] ?? '');
    if (!csrf_verify()) {
        $errors[] = 'Your session expired. Please try again.';
    } else {
        $errors = validate_install($form['name'], $form['email'], $password, (string) ($_POST['password_confirm'] ?? ''));
    }
    if (!$errors) {
        try {
            run_install($form['name'], $form['email'], $password, $form['samples']);
            file_put_contents($lockFile, date('c'));
            $done = true;
        } catch (Throwable $e) {
            $errors[] = 'Installation failed: ' . $e->getMessage();
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Install · <?= e(config('company.name')) ?></title>
<link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
</head>
<body class="auth-page">
<main class="auth-card">
    <div class="auth-brand"><?= brand_logo(false, 'light') ?></div>
    <?php if ($installed && !$done): ?>
        <h1>Already installed</h1>
        <p class="muted">The installer is locked. To run it again, delete <code>install/.installed</code> on the server.</p>
        <a class="btn btn-primary btn-block" href="<?= e(url('admin/login.php')) ?>">Go to admin login</a>
    <?php elseif ($done): ?>
        <h1>Installation complete</h1>
        <p class="muted">The database is ready and your admin account has been created. For security, the installer is now locked.</p>
        <a class="btn btn-primary btn-block" href="<?= e(url('admin/login.php')) ?>">Sign in to the dashboard</a>
        <a class="btn btn-ghost btn-block" href="<?= e(url()) ?>">View the website</a>
    <?php else: ?>
        <h1>Install the website</h1>
        <p class="muted">Database <strong><?= e(config('db.name')) ?></strong> on <?= e(config('db.host')) ?> will be created if it does not exist.</p>
        <?php foreach ($errors as $error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endforeach; ?>
        <form method="post" class="stack" novalidate>
            <?= csrf_field() ?>
            <label class="field"><span>Administrator name</span><input name="name" value="<?= e($form['name']) ?>" required></label>
            <label class="field"><span>Admin e-mail</span><input type="email" name="email" value="<?= e($form['email']) ?>" required autocomplete="username"></label>
            <label class="field"><span>Password <small>(min. 10 characters)</small></span><input type="password" name="password" minlength="10" required autocomplete="new-password"></label>
            <label class="field"><span>Confirm password</span><input type="password" name="password_confirm" minlength="10" required autocomplete="new-password"></label>
            <label class="check"><input type="checkbox" name="samples" value="1" <?= $form['samples'] ? 'checked' : '' ?>> Load sample services and projects</label>
            <button class="btn btn-primary btn-block" type="submit">Install</button>
        </form>
    <?php endif; ?>
</main>
</body>
</html>
