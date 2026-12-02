<?php
require __DIR__ . '/_init.php';
require_admin();

$projectFilter = (int) ($_GET['project'] ?? 0);
$kindFilter = in_array($_GET['kind'] ?? '', ['gallery', 'before', 'after'], true) ? $_GET['kind'] : '';
$returnTo = 'admin/gallery.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '');

if (post_too_large()) {
    flash('error', 'The upload was larger than the server allows (' . ini_get('post_max_size') . ' in total). Please upload fewer or smaller images at a time.');
    redirect($returnTo);
}

if (is_post()) {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'upload') {
        $pid = (int) ($_POST['project_id'] ?? 0);
        $kind = in_array($_POST['kind'] ?? '', ['gallery', 'before', 'after'], true) ? $_POST['kind'] : 'gallery';
        if (!db_value('SELECT id FROM projects WHERE id = ?', [$pid])) {
            flash('error', 'Please choose the project these images belong to.');
        } else {
            [$n, $errs] = save_project_uploads($pid, 'images', $kind);
            if ($n) {
                if (!db_value('SELECT cover_image_id FROM projects WHERE id = ?', [$pid])) {
                    db_exec('UPDATE projects SET cover_image_id = (SELECT id FROM project_images WHERE project_id = ? ORDER BY sort_order, id LIMIT 1) WHERE id = ?', [$pid, $pid]);
                }
                flash('success', "{$n} image" . ($n > 1 ? 's' : '') . ' uploaded.');
            } elseif (!$errs) {
                flash('error', 'Please choose at least one image to upload.');
            }
            foreach ($errs as $err) flash('error', $err);
        }
        redirect($returnTo);
    }

    if ($action === 'save' || $action === 'delete_selected') {
        $selected = array_map('intval', (array) ($_POST['selected'] ?? []));
        if ($action === 'delete_selected') {
            foreach ($selected as $imgId) delete_project_image($imgId);
            flash('success', count($selected) ? count($selected) . ' image(s) deleted.' : 'No images were selected.');
        } else {
            $count = 0;
            foreach ((array) ($_POST['images'] ?? []) as $imgId => $data) {
                $kind = in_array($data['kind'] ?? '', ['gallery', 'before', 'after'], true) ? $data['kind'] : 'gallery';
                $count += db_exec('UPDATE project_images SET caption = ?, kind = ? WHERE id = ?', [mb_substr(trim((string) ($data['caption'] ?? '')), 0, 200) ?: null, $kind, (int) $imgId]);
            }
            flash('success', 'Changes saved.');
        }
        redirect($returnTo);
    }

    if ($action === 'delete_one') {
        delete_project_image((int) ($_POST['image_id'] ?? 0));
        flash('success', 'Image deleted.');
        redirect($returnTo);
    }

    if ($action === 'set_cover') {
        $img = db_row('SELECT id, project_id FROM project_images WHERE id = ?', [(int) ($_POST['image_id'] ?? 0)]);
        if ($img) {
            db_exec('UPDATE projects SET cover_image_id = ? WHERE id = ?', [$img['id'], $img['project_id']]);
            flash('success', 'Cover image updated.');
        }
        redirect($returnTo);
    }
}

/* ---------- Listing ---------- */
$perPage = 48;
$pageNo = max(1, (int) ($_GET['page'] ?? 1));
$where = [];
$params = [];
if ($projectFilter) { $where[] = 'i.project_id = ?'; $params[] = $projectFilter; }
if ($kindFilter) { $where[] = 'i.kind = ?'; $params[] = $kindFilter; }
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$total = (int) db_value('SELECT COUNT(*) FROM project_images i' . $whereSql, $params);
$pages = max(1, (int) ceil($total / $perPage));
$pageNo = min($pageNo, $pages);
$images = db_all(
    'SELECT i.*, p.title AS project_title, p.cover_image_id FROM project_images i JOIN projects p ON p.id = i.project_id'
    . $whereSql . ' ORDER BY i.created_at DESC, i.id DESC LIMIT ' . $perPage . ' OFFSET ' . (($pageNo - 1) * $perPage),
    $params
);
$projects = db_all('SELECT id, title FROM projects ORDER BY title');
$qs = fn (array $extra) => http_build_query(array_filter(['project' => $projectFilter ?: null, 'kind' => $kindFilter ?: null] + $extra));

admin_header('Gallery Images', 'gallery');
?>
<section class="panel">
    <div class="panel-head"><h2>Upload images</h2></div>
    <form method="post" enctype="multipart/form-data" class="upload-row" data-validate>
        <?= csrf_field() ?><input type="hidden" name="action" value="upload">
        <label class="field"><span>Project <b class="req">*</b></span>
            <select name="project_id" required>
                <option value="">Choose a project…</option>
                <?php foreach ($projects as $p): ?><option value="<?= $p['id'] ?>" <?= $projectFilter === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['title']) ?></option><?php endforeach; ?>
            </select>
        </label>
        <label class="field"><span>Image type</span>
            <select name="kind">
                <option value="gallery">Gallery</option><option value="before">Before</option><option value="after">After</option>
            </select>
        </label>
        <div class="dropzone dropzone-sm span-2" data-dropzone>
            <input type="file" name="images[]" id="gal_upload" accept="image/*" multiple required>
            <label for="gal_upload"><?= icon('upload') ?><strong>Drop images here or browse</strong><span><?= e(upload_limits_text()) ?></span></label>
            <div class="dropzone-previews"></div>
        </div>
        <div><button class="btn btn-primary" type="submit" data-submit-label="Uploading…"><?= icon('upload') ?> Upload</button></div>
    </form>
</section>

<div class="toolbar">
    <form class="filters" method="get">
        <select name="project" data-autosubmit>
            <option value="">All projects</option>
            <?php foreach ($projects as $p): ?><option value="<?= $p['id'] ?>" <?= $projectFilter === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['title']) ?></option><?php endforeach; ?>
        </select>
        <select name="kind" data-autosubmit>
            <option value="">All types</option>
            <?php foreach (['gallery' => 'Gallery', 'before' => 'Before', 'after' => 'After'] as $k => $l): ?><option value="<?= $k ?>" <?= $kindFilter === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
        </select>
        <?php if ($projectFilter || $kindFilter): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('admin/gallery.php')) ?>">Clear</a><?php endif; ?>
    </form>
    <span class="muted"><?= $total ?> image<?= $total === 1 ? '' : 's' ?></span>
</div>

<?php if ($images): ?>
<form method="post" id="galleryForm">
    <?= csrf_field() ?>
    <div class="bulk-bar">
        <label class="check"><input type="checkbox" data-select-all> Select all</label>
        <div class="bulk-actions">
            <button class="btn btn-ghost btn-sm" type="submit" name="action" value="save"><?= icon('check') ?> Save captions &amp; types</button>
            <button class="btn btn-danger btn-sm" type="submit" name="action" value="delete_selected" data-confirm-button="Delete the selected images? This cannot be undone."><?= icon('trash') ?> Delete selected</button>
        </div>
    </div>
    <div class="image-manager">
        <?php foreach ($images as $img): ?>
            <div class="image-item">
                <div class="image-item-media">
                    <a href="<?= e(img_src($img['url'])) ?>" target="_blank" rel="noopener" data-preview><img src="<?= e(img_src($img['thumb_url'])) ?>" alt="" loading="lazy"></a>
                    <span class="image-kind kind-<?= e($img['kind']) ?>"><?= e(ucfirst($img['kind'])) ?></span>
                    <label class="select-check"><input type="checkbox" name="selected[]" value="<?= $img['id'] ?>" aria-label="Select image"></label>
                    <?php if ((int) $img['cover_image_id'] === (int) $img['id']): ?><span class="cover-flag"><?= icon('star-fill') ?> Cover</span><?php endif; ?>
                </div>
                <div class="image-item-body">
                    <a class="image-project" href="<?= e(url('admin/project-form.php?id=' . $img['project_id'])) ?>"><?= e($img['project_title']) ?></a>
                    <input name="images[<?= $img['id'] ?>][caption]" value="<?= e($img['caption'] ?? '') ?>" placeholder="Caption" maxlength="200">
                    <div class="image-item-row">
                        <select name="images[<?= $img['id'] ?>][kind]" aria-label="Image type">
                            <?php foreach (['gallery' => 'Gallery', 'before' => 'Before', 'after' => 'After'] as $k => $l): ?><option value="<?= $k ?>" <?= $img['kind'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
                        </select>
                        <?php if ((int) $img['cover_image_id'] !== (int) $img['id']): ?>
                            <button class="icon-btn" type="submit" form="act-<?= $img['id'] ?>" name="action" value="set_cover" title="Set as project cover"><?= icon('star') ?></button>
                        <?php endif; ?>
                        <button class="icon-btn danger" type="submit" form="act-<?= $img['id'] ?>" name="action" value="delete_one" title="Delete image" data-confirm-button="Delete this image? This cannot be undone."><?= icon('trash') ?></button>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</form>
<?php foreach ($images as $img): ?>
    <form method="post" id="act-<?= $img['id'] ?>" hidden><?= csrf_field() ?><input type="hidden" name="image_id" value="<?= $img['id'] ?>"></form>
<?php endforeach; ?>

<?php if ($pages > 1): ?>
    <nav class="pagination" aria-label="Pages">
        <?php for ($i = 1; $i <= $pages; $i++): ?>
            <a href="?<?= e($qs(['page' => $i])) ?>" class="<?= $i === $pageNo ? 'active' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>
    </nav>
<?php endif; ?>
<?php else: ?>
    <section class="panel"><div class="empty"><?= icon('images') ?><p>No images found. Upload some above.</p></div></section>
<?php endif; ?>
<?php admin_footer(); ?>
