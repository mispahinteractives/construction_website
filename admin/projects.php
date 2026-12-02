<?php
require __DIR__ . '/_init.php';
require_admin();

/* ---------- Actions ---------- */
if (is_post()) {
    require_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $project = $id ? db_row('SELECT id, title FROM projects WHERE id = ?', [$id]) : null;
    if ($project) {
        switch ($action) {
            case 'delete':
                delete_project($id);
                flash('success', '“' . $project['title'] . '” and its images were deleted.');
                break;
            case 'toggle_featured':
                db_exec('UPDATE projects SET is_featured = 1 - is_featured WHERE id = ?', [$id]);
                flash('success', 'Featured setting updated for “' . $project['title'] . '”.');
                break;
            case 'toggle_published':
                db_exec('UPDATE projects SET is_published = 1 - is_published WHERE id = ?', [$id]);
                flash('success', 'Visibility updated for “' . $project['title'] . '”.');
                break;
        }
    }
    redirect('admin/projects.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
}

/* ---------- List ---------- */
$q = trim((string) ($_GET['q'] ?? ''));
$category = (int) ($_GET['category'] ?? 0);
$status = in_array($_GET['status'] ?? '', ['ongoing', 'completed'], true) ? $_GET['status'] : '';

$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(p.title LIKE ? OR p.location LIKE ? OR p.client LIKE ?)';
    array_push($params, "%{$q}%", "%{$q}%", "%{$q}%");
}
if ($category) {
    $where[] = 'p.category_id = ?';
    $params[] = $category;
}
if ($status) {
    $where[] = 'p.status = ?';
    $params[] = $status;
}
$projects = db_all(
    'SELECT p.*, c.name AS category_name,
        COALESCE(ci.thumb_url, fi.thumb_url) AS thumb,
        (SELECT COUNT(*) FROM project_images x WHERE x.project_id = p.id) AS image_count
     FROM projects p
     LEFT JOIN categories c ON c.id = p.category_id
     LEFT JOIN project_images ci ON ci.id = p.cover_image_id
     LEFT JOIN project_images fi ON fi.id = (SELECT y.id FROM project_images y WHERE y.project_id = p.id ORDER BY y.sort_order, y.id LIMIT 1)'
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '') .
    ' ORDER BY p.sort_order, p.created_at DESC',
    $params
);
$categories = get_categories();

admin_header('Projects', 'projects');
?>
<div class="toolbar">
    <form class="filters" method="get">
        <label class="search"><?= icon('search') ?><input type="search" name="q" value="<?= e($q) ?>" placeholder="Search title, location, client…"></label>
        <select name="category" data-autosubmit>
            <option value="">All categories</option>
            <?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>" <?= $category === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
        </select>
        <select name="status" data-autosubmit>
            <option value="">All statuses</option>
            <option value="ongoing" <?= $status === 'ongoing' ? 'selected' : '' ?>>Ongoing</option>
            <option value="completed" <?= $status === 'completed' ? 'selected' : '' ?>>Completed</option>
        </select>
        <?php if ($q || $category || $status): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('admin/projects.php')) ?>">Clear</a><?php endif; ?>
    </form>
    <a class="btn btn-primary" href="<?= e(url('admin/project-form.php')) ?>"><?= icon('plus') ?> Add Project</a>
</div>

<section class="panel">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th></th><th>Project</th><th>Category</th><th>Status</th><th>Images</th><th>Featured</th><th>Visible</th><th class="td-actions">Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($projects as $p): ?>
                <tr>
                    <td class="td-thumb"><img src="<?= e(img_src($p['thumb'])) ?>" alt="" loading="lazy"></td>
                    <td><a href="<?= e(url('admin/project-form.php?id=' . $p['id'])) ?>"><strong><?= e($p['title']) ?></strong></a><small><?= e($p['location'] ?: '—') ?></small></td>
                    <td><?= e($p['category_name'] ?: 'Uncategorised') ?></td>
                    <td><span class="badge badge-<?= e($p['status']) ?>"><?= e(status_label($p['status'])) ?></span></td>
                    <td><a class="link" href="<?= e(url('admin/gallery.php?project=' . $p['id'])) ?>"><?= (int) $p['image_count'] ?> <?= icon('images') ?></a></td>
                    <td>
                        <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $p['id'] ?>"><input type="hidden" name="action" value="toggle_featured">
                            <button class="toggle <?= $p['is_featured'] ? 'on' : '' ?>" type="submit" aria-label="Toggle featured" title="Show on home page"><span></span></button>
                        </form>
                    </td>
                    <td>
                        <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $p['id'] ?>"><input type="hidden" name="action" value="toggle_published">
                            <button class="toggle <?= $p['is_published'] ? 'on' : '' ?>" type="submit" aria-label="Toggle visibility" title="Visible on website"><span></span></button>
                        </form>
                    </td>
                    <td class="td-actions">
                        <a class="icon-btn" href="<?= e(url('project.php?slug=' . rawurlencode($p['slug']))) ?>" target="_blank" rel="noopener" title="View on site"><?= icon('eye') ?></a>
                        <a class="icon-btn" href="<?= e(url('admin/project-form.php?id=' . $p['id'])) ?>" title="Edit"><?= icon('edit') ?></a>
                        <form method="post" data-confirm="Delete “<?= e($p['title']) ?>” and all <?= (int) $p['image_count'] ?> of its images? This cannot be undone.">
                            <?= csrf_field() ?><input type="hidden" name="id" value="<?= $p['id'] ?>"><input type="hidden" name="action" value="delete">
                            <button class="icon-btn danger" type="submit" title="Delete"><?= icon('trash') ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$projects): ?>
                <tr><td colspan="8"><div class="empty"><?= icon('building') ?><p><?= $q || $category || $status ? 'No projects match your filters.' : 'No projects yet.' ?></p><a class="btn btn-primary btn-sm" href="<?= e(url('admin/project-form.php')) ?>">Add your first project</a></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php admin_footer(); ?>
