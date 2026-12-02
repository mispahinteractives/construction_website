<?php
require __DIR__ . '/_init.php';
require_admin();

$id = (int) ($_GET['id'] ?? 0);
$project = $id ? db_row('SELECT * FROM projects WHERE id = ?', [$id]) : null;
if ($id && !$project) {
    flash('error', 'Project not found.');
    redirect('admin/projects.php');
}
$isEdit = (bool) $project;

$defaults = [
    'title' => '', 'category_id' => '', 'project_type' => '', 'location' => '', 'status' => 'completed',
    'client' => '', 'year' => date('Y'), 'area' => '', 'summary' => '', 'description' => '',
    'is_featured' => 0, 'is_published' => 1, 'sort_order' => 0,
];
$form = $project ? array_intersect_key($project, $defaults) + $defaults : $defaults;
$errors = [];

if (post_too_large()) {
    $errors['_form'] = 'The upload was larger than the server allows (' . ini_get('post_max_size') . ' in total). Please upload fewer or smaller images at a time.';
} elseif (is_post()) {
    require_csrf();

    if (($_POST['action'] ?? '') === 'delete' && $isEdit) {
        delete_project($id);
        flash('success', '“' . $project['title'] . '” was deleted.');
        redirect('admin/projects.php');
    }

    $form = [
        'title'        => trim((string) ($_POST['title'] ?? '')),
        'category_id'  => (int) ($_POST['category_id'] ?? 0),
        'project_type' => trim((string) ($_POST['project_type'] ?? '')),
        'location'     => trim((string) ($_POST['location'] ?? '')),
        'status'       => ($_POST['status'] ?? '') === 'ongoing' ? 'ongoing' : 'completed',
        'client'       => trim((string) ($_POST['client'] ?? '')),
        'year'         => trim((string) ($_POST['year'] ?? '')),
        'area'         => trim((string) ($_POST['area'] ?? '')),
        'summary'      => trim((string) ($_POST['summary'] ?? '')),
        'description'  => trim((string) ($_POST['description'] ?? '')),
        'is_featured'  => !empty($_POST['is_featured']) ? 1 : 0,
        'is_published' => !empty($_POST['is_published']) ? 1 : 0,
        'sort_order'   => (int) ($_POST['sort_order'] ?? 0),
    ];
    $newCategory = trim((string) ($_POST['new_category'] ?? ''));

    if ($form['title'] === '' || mb_strlen($form['title']) > 200) $errors['title'] = 'Please enter a project title (max 200 characters).';
    if ($newCategory !== '') {
        if (mb_strlen($newCategory) > 100) $errors['category_id'] = 'Category name is too long.';
    } elseif (!$form['category_id'] || !db_value('SELECT id FROM categories WHERE id = ?', [$form['category_id']])) {
        $errors['category_id'] = 'Please choose a category.';
    }
    if ($form['year'] !== '' && (!ctype_digit($form['year']) || $form['year'] < 1900 || $form['year'] > 2100)) $errors['year'] = 'Enter a valid year.';
    if (mb_strlen($form['summary']) > 300) $errors['summary'] = 'Summary must be 300 characters or fewer.';
    foreach (['project_type' => 120, 'location' => 200, 'client' => 150, 'area' => 60] as $k => $max) {
        if (mb_strlen($form[$k]) > $max) $errors[$k] = "Maximum {$max} characters.";
    }

    if (!$errors) {
        if ($newCategory !== '') {
            $existing = db_value('SELECT id FROM categories WHERE name = ?', [$newCategory]);
            $form['category_id'] = $existing ?: db_insert(
                'INSERT INTO categories (name, slug, sort_order) VALUES (?, ?, (SELECT COALESCE(MAX(c.sort_order), 0) + 1 FROM categories c))',
                [$newCategory, unique_slug('categories', $newCategory)]
            );
        }
        $values = [
            $form['title'], $form['category_id'], $form['project_type'] ?: null, $form['location'] ?: null, $form['status'],
            $form['client'] ?: null, $form['year'] !== '' ? (int) $form['year'] : null, $form['area'] ?: null,
            $form['summary'] ?: null, $form['description'] ?: null, $form['is_featured'], $form['is_published'], $form['sort_order'],
        ];
        if ($isEdit) {
            db_exec(
                'UPDATE projects SET title=?, category_id=?, project_type=?, location=?, status=?, client=?, year=?, area=?, summary=?, description=?, is_featured=?, is_published=?, sort_order=?, slug=? WHERE id=?',
                array_merge($values, [unique_slug('projects', $form['title'], $id), $id])
            );
        } else {
            $id = db_insert(
                'INSERT INTO projects (title, category_id, project_type, location, status, client, year, area, summary, description, is_featured, is_published, sort_order, slug)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                array_merge($values, [unique_slug('projects', $form['title'])])
            );
        }

        // Existing images: caption, type, order, delete
        $deleted = 0;
        foreach ((array) ($_POST['images'] ?? []) as $imageId => $data) {
            $imageId = (int) $imageId;
            if (!db_value('SELECT id FROM project_images WHERE id = ? AND project_id = ?', [$imageId, $id])) {
                continue;
            }
            if (!empty($data['delete'])) {
                delete_project_image($imageId);
                $deleted++;
                continue;
            }
            $kind = in_array($data['kind'] ?? '', ['gallery', 'before', 'after'], true) ? $data['kind'] : 'gallery';
            db_exec(
                'UPDATE project_images SET caption = ?, kind = ?, sort_order = ? WHERE id = ?',
                [mb_substr(trim((string) ($data['caption'] ?? '')), 0, 200) ?: null, $kind, (int) ($data['sort'] ?? 0), $imageId]
            );
        }

        // New uploads
        $uploaded = 0;
        $uploadErrors = [];
        foreach (['gallery_images' => 'gallery', 'before_images' => 'before', 'after_images' => 'after'] as $field => $kind) {
            [$n, $errs] = save_project_uploads($id, $field, $kind);
            $uploaded += $n;
            $uploadErrors = array_merge($uploadErrors, $errs);
        }

        // Cover image
        $cover = (int) ($_POST['cover_image_id'] ?? 0);
        if (!$cover || !db_value('SELECT id FROM project_images WHERE id = ? AND project_id = ?', [$cover, $id])) {
            $cover = (int) db_value("SELECT id FROM project_images WHERE project_id = ? ORDER BY (kind = 'gallery') DESC, sort_order, id LIMIT 1", [$id]) ?: null;
        }
        db_exec('UPDATE projects SET cover_image_id = ? WHERE id = ?', [$cover, $id]);

        $msg = $isEdit ? 'Project updated.' : 'Project created.';
        if ($uploaded) $msg .= " {$uploaded} image" . ($uploaded > 1 ? 's' : '') . ' uploaded.';
        if ($deleted) $msg .= " {$deleted} image" . ($deleted > 1 ? 's' : '') . ' deleted.';
        flash('success', $msg);
        foreach ($uploadErrors as $err) {
            flash('error', $err);
        }
        redirect('admin/project-form.php?id=' . $id);
    }
}

$categories = get_categories();
$images = $isEdit ? get_project_images($id) : [];
$coverId = (int) ($project['cover_image_id'] ?? 0);
$title = $isEdit ? 'Edit Project' : 'Add New Project';
$err = fn (string $k) => isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '';
$cls = fn (string $k) => isset($errors[$k]) ? 'field is-invalid' : 'field';

admin_header($title, $isEdit ? 'projects' : 'add');
?>
<div class="toolbar">
    <a class="back-link" href="<?= e(url('admin/projects.php')) ?>"><?= icon('chevron-left') ?> All projects</a>
    <?php if ($isEdit): ?>
        <a class="btn btn-ghost btn-sm" href="<?= e(url('?project=' . rawurlencode($project['slug'])) . '#projects') ?>" target="_blank" rel="noopener"><?= icon('eye') ?> View on website</a>
    <?php endif; ?>
</div>

<?php if (!empty($errors['_form'])): ?><div class="alert alert-error"><?= e($errors['_form']) ?></div><?php endif; ?>
<?php if ($errors && empty($errors['_form'])): ?><div class="alert alert-error">Please correct the highlighted fields.</div><?php endif; ?>

<form method="post" enctype="multipart/form-data" class="form-layout" id="projectForm" data-validate novalidate>
    <?= csrf_field() ?>
    <div class="form-main">
        <section class="panel">
            <div class="panel-head"><h2>Project information</h2></div>
            <div class="grid-2">
                <label class="<?= $cls('title') ?> span-2"><span>Project title <b class="req">*</b></span>
                    <input name="title" value="<?= e($form['title']) ?>" required maxlength="200" placeholder="e.g. The Azure Villa"><?= $err('title') ?>
                </label>
                <label class="<?= $cls('category_id') ?>"><span>Category <b class="req">*</b></span>
                    <select name="category_id" data-new-category>
                        <option value="">Select a category</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= (int) $form['category_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                        <?php endforeach; ?>
                        <option value="__new">+ Add new category…</option>
                    </select>
                    <input name="new_category" class="new-category-input" placeholder="New category name" maxlength="100" hidden>
                    <?= $err('category_id') ?>
                </label>
                <label class="<?= $cls('project_type') ?>"><span>Project type</span>
                    <input name="project_type" value="<?= e($form['project_type']) ?>" maxlength="120" placeholder="e.g. Luxury Private Villa"><?= $err('project_type') ?>
                </label>
                <label class="<?= $cls('location') ?>"><span>Location</span>
                    <input name="location" value="<?= e($form['location']) ?>" maxlength="200" placeholder="City, State"><?= $err('location') ?>
                </label>
                <label class="field"><span>Status</span>
                    <select name="status">
                        <option value="completed" <?= $form['status'] === 'completed' ? 'selected' : '' ?>>Completed</option>
                        <option value="ongoing" <?= $form['status'] === 'ongoing' ? 'selected' : '' ?>>Ongoing</option>
                    </select>
                </label>
                <label class="<?= $cls('client') ?>"><span>Client</span>
                    <input name="client" value="<?= e($form['client']) ?>" maxlength="150" placeholder="Optional"><?= $err('client') ?>
                </label>
                <label class="<?= $cls('year') ?>"><span>Year (completed / expected)</span>
                    <input name="year" value="<?= e($form['year']) ?>" inputmode="numeric" maxlength="4" placeholder="<?= date('Y') ?>"><?= $err('year') ?>
                </label>
                <label class="<?= $cls('area') ?>"><span>Size / area</span>
                    <input name="area" value="<?= e($form['area']) ?>" maxlength="60" placeholder="e.g. 4,500 sq ft"><?= $err('area') ?>
                </label>
                <label class="<?= $cls('summary') ?> span-2"><span>Short summary <small class="muted">(shown on cards, max 300)</small></span>
                    <textarea name="summary" rows="2" maxlength="300" data-counter><?= e($form['summary']) ?></textarea><?= $err('summary') ?>
                </label>
                <label class="field span-2"><span>Full description <small class="muted">(leave a blank line between paragraphs)</small></span>
                    <textarea name="description" rows="9"><?= e($form['description']) ?></textarea>
                </label>
            </div>
        </section>

        <?php if ($images): ?>
        <section class="panel">
            <div class="panel-head">
                <h2>Current images <small class="muted">(<?= count($images) ?>)</small></h2>
                <span class="muted small">Drag to reorder · choose the cover · tick to delete</span>
            </div>
            <div class="image-manager" data-sortable>
                <?php foreach ($images as $i => $img): ?>
                    <div class="image-item" draggable="true">
                        <input type="hidden" name="images[<?= $img['id'] ?>][sort]" value="<?= $i ?>" data-sort-input>
                        <div class="image-item-media">
                            <img src="<?= e(img_src($img['thumb_url'])) ?>" alt="" loading="lazy">
                            <span class="image-kind kind-<?= e($img['kind']) ?>"><?= e(ucfirst($img['kind'])) ?></span>
                            <label class="cover-radio" title="Use as cover image">
                                <input type="radio" name="cover_image_id" value="<?= $img['id'] ?>" <?= $coverId === (int) $img['id'] ? 'checked' : '' ?>><span><?= icon('star-fill') ?> Cover</span>
                            </label>
                        </div>
                        <div class="image-item-body">
                            <input name="images[<?= $img['id'] ?>][caption]" value="<?= e($img['caption'] ?? '') ?>" placeholder="Caption" maxlength="200">
                            <div class="image-item-row">
                                <select name="images[<?= $img['id'] ?>][kind]" aria-label="Image type">
                                    <?php foreach (['gallery' => 'Gallery', 'before' => 'Before', 'after' => 'After'] as $k => $label): ?>
                                        <option value="<?= $k ?>" <?= $img['kind'] === $k ? 'selected' : '' ?>><?= $label ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <label class="delete-check" title="Delete this image"><input type="checkbox" name="images[<?= $img['id'] ?>][delete]" value="1"><?= icon('trash') ?></label>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <section class="panel">
            <div class="panel-head"><h2>Upload images</h2></div>
            <p class="muted small"><?= e(upload_limits_text()) ?></p>
            <div class="dropzone" data-dropzone>
                <input type="file" name="gallery_images[]" id="gallery_images" accept="image/*" multiple>
                <label for="gallery_images">
                    <?= icon('upload') ?>
                    <strong>Project photos</strong>
                    <span>Drag &amp; drop images here or <u>browse</u></span>
                </label>
                <div class="dropzone-previews"></div>
            </div>
            <div class="grid-2" style="margin-top:18px">
                <div class="dropzone dropzone-sm" data-dropzone>
                    <input type="file" name="before_images[]" id="before_images" accept="image/*" multiple>
                    <label for="before_images"><?= icon('image') ?><strong>Before photos</strong><span>Optional</span></label>
                    <div class="dropzone-previews"></div>
                </div>
                <div class="dropzone dropzone-sm" data-dropzone>
                    <input type="file" name="after_images[]" id="after_images" accept="image/*" multiple>
                    <label for="after_images"><?= icon('image') ?><strong>After photos</strong><span>Optional</span></label>
                    <div class="dropzone-previews"></div>
                </div>
            </div>
            <p class="muted small" style="margin-top:12px">Before and after photos are paired in order to create the interactive comparison slider on the project page.</p>
        </section>
    </div>

    <aside class="form-side">
        <section class="panel sticky">
            <div class="panel-head"><h2>Publish</h2></div>
            <label class="switch-row"><span><strong>Visible on website</strong><small>Hidden projects are drafts</small></span>
                <input type="checkbox" name="is_published" value="1" <?= $form['is_published'] ? 'checked' : '' ?> class="switch"></label>
            <label class="switch-row"><span><strong>Featured</strong><small>Show on the home page</small></span>
                <input type="checkbox" name="is_featured" value="1" <?= $form['is_featured'] ? 'checked' : '' ?> class="switch"></label>
            <label class="field"><span>Display order <small class="muted">(lower first)</small></span>
                <input type="number" name="sort_order" value="<?= (int) $form['sort_order'] ?>"></label>
            <button class="btn btn-primary btn-block" type="submit" data-submit-label="<?= $isEdit ? 'Saving…' : 'Creating…' ?>"><?= icon('check') ?> <?= $isEdit ? 'Save changes' : 'Create project' ?></button>
            <?php if ($isEdit): ?>
                <p class="muted small center">Last updated <?= e(time_ago($project['updated_at'])) ?></p>
            <?php endif; ?>
        </section>
        <?php if ($isEdit): ?>
            <section class="panel danger-zone">
                <h2>Delete project</h2>
                <p class="muted small">Permanently removes this project and all of its images.</p>
                <button class="btn btn-danger btn-block" type="submit" form="deleteForm"><?= icon('trash') ?> Delete project</button>
            </section>
        <?php endif; ?>
    </aside>
</form>

<?php if ($isEdit): ?>
<form method="post" id="deleteForm" data-confirm="Delete “<?= e($project['title']) ?>” and all of its images? This cannot be undone.">
    <?= csrf_field() ?><input type="hidden" name="action" value="delete">
</form>
<?php endif; ?>
<?php admin_footer(); ?>
