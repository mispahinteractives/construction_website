<?php
require __DIR__ . '/_init.php';
$admin = require_admin();

$errors = [];
$form = ['name' => $admin['name'], 'email' => $admin['email']];

if (is_post()) {
    require_csrf();
    $form = ['name' => trim((string) ($_POST['name'] ?? '')), 'email' => trim((string) ($_POST['email'] ?? ''))];
    $current = (string) ($_POST['current_password'] ?? '');
    $new = (string) ($_POST['new_password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');

    $hash = (string) db_value('SELECT password_hash FROM admins WHERE id = ?', [$admin['id']]);
    if (!password_verify($current, $hash)) $errors['current_password'] = 'Your current password is incorrect.';
    if ($form['name'] === '' || mb_strlen($form['name']) > 100) $errors['name'] = 'Please enter your name.';
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Please enter a valid e-mail address.';
    elseif (db_value('SELECT id FROM admins WHERE email = ? AND id <> ?', [$form['email'], $admin['id']])) $errors['email'] = 'That e-mail is used by another admin.';
    if ($new !== '' && strlen($new) < 10) $errors['new_password'] = 'New password must be at least 10 characters.';
    if ($new !== $confirm) $errors['confirm_password'] = 'The new passwords do not match.';

    if (!$errors) {
        db_exec('UPDATE admins SET name = ?, email = ? WHERE id = ?', [$form['name'], $form['email'], $admin['id']]);
        if ($new !== '') {
            db_exec('UPDATE admins SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $admin['id']]);
            session_regenerate_id(true);
        }
        flash('success', 'Account updated.' . ($new !== '' ? ' Your password has been changed.' : ''));
        redirect('admin/account.php');
    }
}

$err = fn (string $k) => isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '';
$cls = fn (string $k) => isset($errors[$k]) ? 'field is-invalid' : 'field';
admin_header('Account Settings', 'account');
?>
<form method="post" class="panel narrow" data-validate novalidate>
    <?= csrf_field() ?>
    <div class="panel-head"><h2>Profile &amp; password</h2></div>
    <div class="grid-2">
        <label class="<?= $cls('name') ?>"><span>Name</span><input name="name" value="<?= e($form['name']) ?>" required maxlength="100"><?= $err('name') ?></label>
        <label class="<?= $cls('email') ?>"><span>E-mail (login)</span><input type="email" name="email" value="<?= e($form['email']) ?>" required autocomplete="username"><?= $err('email') ?></label>
        <label class="<?= $cls('new_password') ?>"><span>New password <small class="muted">(leave blank to keep)</small></span><input type="password" name="new_password" minlength="10" autocomplete="new-password"><?= $err('new_password') ?></label>
        <label class="<?= $cls('confirm_password') ?>"><span>Confirm new password</span><input type="password" name="confirm_password" autocomplete="new-password"><?= $err('confirm_password') ?></label>
        <label class="<?= $cls('current_password') ?> span-2"><span>Current password <b class="req">*</b> <small class="muted">(required to save changes)</small></span><input type="password" name="current_password" required autocomplete="current-password"><?= $err('current_password') ?></label>
    </div>
    <div class="panel-foot"><button class="btn btn-primary" type="submit"><?= icon('check') ?> Save changes</button></div>
    <p class="muted small">Last sign-in: <?= $admin['last_login_at'] ? e(date('M j, Y g:i A', strtotime($admin['last_login_at']))) : '—' ?> · Storage driver: <strong><?= e(Storage::driver()) ?></strong></p>
</form>
<?php admin_footer(); ?>
