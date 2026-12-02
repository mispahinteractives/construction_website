<?php
require __DIR__ . '/_init.php';
require_admin();

$id = (int) ($_GET['id'] ?? 0);
$service = $id ? db_row('SELECT * FROM services WHERE id = ?', [$id]) : null;
if ($id && !$service) {
    flash('error', 'Service not found.');
    redirect('admin/services.php');
}
$isEdit = (bool) $service;
$icons = [
    'home' => 'House', 'building' => 'Building', 'hammer' => 'Hammer', 'sofa' => 'Sofa', 'clipboard' => 'Clipboard',
    'bridge' => 'Bridge', 'pen-tool' => 'Pen tool', 'compass' => 'Compass', 'ruler' => 'Ruler', 'hard-hat' => 'Hard hat',
    'layers' => 'Layers', 'cog' => 'Cog', 'leaf' => 'Leaf', 'key' => 'Key', 'shield' => 'Shield', 'briefcase' => 'Briefcase',
];
$form = [
    'title' => $service['title'] ?? '',
    'icon' => $service['icon'] ?? 'building',
    'summary' => $service['summary'] ?? '',
    'description' => $service['description'] ?? '',
    'features' => $service['features'] ?? '',
    'is_active' => (int) ($service['is_active'] ?? 1),
];
$errors = [];

if (post_too_large()) {
    $errors['_form'] = 'The image is larger than the server allows. Please choose a smaller file.';
} elseif (is_post()) {
    require_csrf();
    $form = [
        'title' => trim((string) ($_POST['title'] ?? '')),
        'icon' => array_key_exists($_POST['icon'] ?? '', $icons) ? $_POST['icon'] : 'building',
        'summary' => trim((string) ($_POST['summary'] ?? '')),
        'description' => trim((string) ($_POST['description'] ?? '')),
        'features' => trim((string) ($_POST['features'] ?? '')),
        'is_active' => !empty($_POST['is_active']) ? 1 : 0,
    ];
    if ($form['title'] === '' || mb_strlen($form['title']) > 150) $errors['title'] = 'Please enter a service title (max 150 characters).';
    if ($form['summary'] === '') $errors['summary'] = 'Please enter a short summary.';
    if (mb_strlen($form['summary']) > 300) $errors['summary'] = 'Summary must be 300 characters or fewer.';

    $files = Storage::normalizeFiles($_FILES['image'] ?? null);
    $stored = null;
    if (!$errors && $files) {
        try {
            $stored = Storage::store($files[0], 'services');
        } catch (RuntimeException $e) {
            $errors['image'] = $e->getMessage();
        }
    }
    if (!$isEdit && !$files && !$errors) {
        $errors['image'] = 'Please upload an image for this service.';
    }

    if (!$errors) {
        $values = [$form['title'], $form['icon'], $form['summary'], $form['description'] ?: null, $form['features'] ?: null, $form['is_active']];
        if ($isEdit) {
            db_exec('UPDATE services SET title=?, icon=?, summary=?, description=?, features=?, is_active=?, slug=? WHERE id=?',
                array_merge($values, [unique_slug('services', $form['title'], $id), $id]));
        } else {
            $id = db_insert('INSERT INTO services (title, icon, summary, description, features, is_active, slug, sort_order)
                VALUES (?, ?, ?, ?, ?, ?, ?, (SELECT COALESCE(MAX(s.sort_order), 0) + 1 FROM services s))',
                array_merge($values, [unique_slug('services', $form['title'])]));
        }
        if ($stored) {
            if ($service) {
                Storage::delete($service['image_storage'], $service['image_key'], $service['image_thumb']);
            }
            db_exec('UPDATE services SET image_storage=?, image_key=?, image_url=?, image_thumb=? WHERE id=?',
                [$stored['storage'], $stored['file_key'], $stored['url'], $stored['thumb_url'], $id]);
        }
        flash('success', $isEdit ? 'Service updated.' : 'Service created.');
        redirect('admin/services.php');
    } elseif ($stored) {
        Storage::delete($stored['storage'], $stored['file_key'], $stored['thumb_url']);
    }
}

$err = fn (string $k) => isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '';
$cls = fn (string $k) => isset($errors[$k]) ? 'field is-invalid' : 'field';
admin_header($isEdit ? 'Edit Service' : 'Add Service', 'services');
?>
<div class="toolbar"><a class="back-link" href="<?= e(url('admin/services.php')) ?>"><?= icon('chevron-left') ?> All services</a></div>
<?php if ($errors): ?><div class="alert alert-error"><?= e($errors['_form'] ?? 'Please correct the highlighted fields.') ?></div><?php endif; ?>

<form method="post" enctype="multipart/form-data" class="form-layout" data-validate novalidate>
    <?= csrf_field() ?>
    <div class="form-main">
        <section class="panel">
            <div class="panel-head"><h2>Service details</h2></div>
            <div class="grid-2">
                <label class="<?= $cls('title') ?> span-2"><span>Title <b class="req">*</b></span>
                    <input name="title" value="<?= e($form['title']) ?>" required maxlength="150"><?= $err('title') ?></label>
                <label class="<?= $cls('summary') ?> span-2"><span>Short summary <b class="req">*</b> <small class="muted">(shown on cards)</small></span>
                    <textarea name="summary" rows="2" maxlength="300" required data-counter><?= e($form['summary']) ?></textarea><?= $err('summary') ?></label>
                <label class="field span-2"><span>Full description <small class="muted">(blank line between paragraphs)</small></span>
                    <textarea name="description" rows="7"><?= e($form['description']) ?></textarea></label>
                <label class="field span-2"><span>Key features <small class="muted">(one per line)</small></span>
                    <textarea name="features" rows="5" placeholder="Custom luxury homes&#10;Turnkey delivery"><?= e($form['features']) ?></textarea></label>
            </div>
        </section>
        <section class="panel">
            <div class="panel-head"><h2>Icon</h2></div>
            <div class="icon-picker">
                <?php foreach ($icons as $key => $label): ?>
                    <label title="<?= e($label) ?>"><input type="radio" name="icon" value="<?= e($key) ?>" <?= $form['icon'] === $key ? 'checked' : '' ?>><span><?= icon($key) ?></span></label>
                <?php endforeach; ?>
            </div>
        </section>
    </div>
    <aside class="form-side">
        <section class="panel sticky">
            <div class="panel-head"><h2>Image</h2></div>
            <div class="<?= $cls('image') ?>">
                <div class="dropzone dropzone-single" data-dropzone>
                    <input type="file" name="image" id="service_image" accept="image/*">
                    <label for="service_image">
                        <?php if (!empty($service['image_url'])): ?>
                            <img class="current-image" src="<?= e(img_src($service['image_thumb'] ?: $service['image_url'])) ?>" alt="">
                            <span>Click or drop to replace</span>
                        <?php else: ?>
                            <?= icon('upload') ?><strong>Upload image</strong><span>Landscape photo works best</span>
                        <?php endif; ?>
                    </label>
                    <div class="dropzone-previews"></div>
                </div>
                <?= $err('image') ?>
            </div>
            <label class="switch-row"><span><strong>Visible on website</strong></span>
                <input type="checkbox" name="is_active" value="1" class="switch" <?= $form['is_active'] ? 'checked' : '' ?>></label>
            <button class="btn btn-primary btn-block" type="submit" data-submit-label="Saving…"><?= icon('check') ?> <?= $isEdit ? 'Save changes' : 'Create service' ?></button>
        </section>
    </aside>
</form>
<?php admin_footer(); ?>
