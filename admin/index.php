<?php
require __DIR__ . '/_init.php';
$admin = require_admin();

$stats = [
    'projects'  => (int) db_value('SELECT COUNT(*) FROM projects'),
    'ongoing'   => (int) db_value("SELECT COUNT(*) FROM projects WHERE status = 'ongoing'"),
    'completed' => (int) db_value("SELECT COUNT(*) FROM projects WHERE status = 'completed'"),
    'images'    => (int) db_value('SELECT COUNT(*) FROM project_images'),
    'services'  => (int) db_value('SELECT COUNT(*) FROM services WHERE is_active = 1'),
    'unread'    => (int) db_value('SELECT COUNT(*) FROM enquiries WHERE is_read = 0'),
    'enquiries' => (int) db_value('SELECT COUNT(*) FROM enquiries'),
];
$recentEnquiries = db_all('SELECT * FROM enquiries ORDER BY created_at DESC LIMIT 6');
$recentProjects = db_all(
    'SELECT p.id, p.title, p.slug, p.status, p.updated_at, c.name AS category_name, COALESCE(ci.thumb_url, fi.thumb_url) AS thumb
     FROM projects p
     LEFT JOIN categories c ON c.id = p.category_id
     LEFT JOIN project_images ci ON ci.id = p.cover_image_id
     LEFT JOIN project_images fi ON fi.id = (SELECT y.id FROM project_images y WHERE y.project_id = p.id ORDER BY y.sort_order, y.id LIMIT 1)
     ORDER BY p.updated_at DESC LIMIT 5'
);
$byCategory = db_all('SELECT c.name, COUNT(p.id) AS total FROM categories c LEFT JOIN projects p ON p.category_id = c.id GROUP BY c.id ORDER BY c.sort_order');
$maxCat = max(1, ...array_map(fn ($r) => (int) $r['total'], $byCategory ?: [['total' => 1]]));

admin_header('Dashboard', 'dashboard');
?>
<div class="welcome">
    <div>
        <h2>Hello, <?= e(explode(' ', $admin['name'])[0]) ?> 👋</h2>
        <p class="muted">Here's what's happening with your website today.</p>
    </div>
    <div class="welcome-actions">
        <a class="btn btn-primary" href="<?= e(url('admin/project-form.php')) ?>"><?= icon('plus') ?> Add Project</a>
        <a class="btn btn-ghost" href="<?= e(url('admin/gallery.php')) ?>"><?= icon('upload') ?> Upload Images</a>
    </div>
</div>

<div class="stat-grid">
    <a class="stat-card" href="<?= e(url('admin/projects.php')) ?>"><span class="stat-icon"><?= icon('building') ?></span><div><strong><?= $stats['projects'] ?></strong><span>Total projects</span></div></a>
    <a class="stat-card" href="<?= e(url('admin/projects.php?status=ongoing')) ?>"><span class="stat-icon is-gold"><?= icon('hard-hat') ?></span><div><strong><?= $stats['ongoing'] ?></strong><span>Ongoing</span></div></a>
    <a class="stat-card" href="<?= e(url('admin/projects.php?status=completed')) ?>"><span class="stat-icon is-green"><?= icon('check-circle') ?></span><div><strong><?= $stats['completed'] ?></strong><span>Completed</span></div></a>
    <a class="stat-card" href="<?= e(url('admin/gallery.php')) ?>"><span class="stat-icon"><?= icon('images') ?></span><div><strong><?= $stats['images'] ?></strong><span>Gallery images</span></div></a>
    <a class="stat-card" href="<?= e(url('admin/services.php')) ?>"><span class="stat-icon"><?= icon('layers') ?></span><div><strong><?= $stats['services'] ?></strong><span>Active services</span></div></a>
    <a class="stat-card" href="<?= e(url('admin/enquiries.php?filter=unread')) ?>"><span class="stat-icon is-red"><?= icon('inbox') ?></span><div><strong><?= $stats['unread'] ?></strong><span>Unread enquiries</span></div></a>
</div>

<div class="dash-grid">
    <section class="panel">
        <div class="panel-head">
            <h2>Latest enquiries</h2>
            <a class="link" href="<?= e(url('admin/enquiries.php')) ?>">View all <?= icon('arrow-right') ?></a>
        </div>
        <?php if ($recentEnquiries): ?>
            <ul class="enquiry-mini">
                <?php foreach ($recentEnquiries as $q): ?>
                    <li class="<?= $q['is_read'] ? '' : 'is-unread' ?>">
                        <a href="<?= e(url('admin/enquiries.php?view=' . $q['id'])) ?>">
                            <span class="avatar-sm"><?= e(strtoupper(mb_substr($q['name'], 0, 1))) ?></span>
                            <div>
                                <strong><?= e($q['name']) ?></strong>
                                <span><?= e($q['service'] ?: 'General enquiry') ?> · <?= e(excerpt($q['message'], 60)) ?></span>
                            </div>
                            <time datetime="<?= e($q['created_at']) ?>"><?= e(time_ago($q['created_at'])) ?></time>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <div class="empty"><?= icon('inbox') ?><p>No enquiries yet. Messages sent from the contact form will appear here.</p></div>
        <?php endif; ?>
    </section>

    <section class="panel">
        <div class="panel-head"><h2>Projects by category</h2></div>
        <ul class="bar-list">
            <?php foreach ($byCategory as $c): ?>
                <li>
                    <span><?= e($c['name']) ?></span>
                    <span class="bar"><i style="width:<?= round($c['total'] / $maxCat * 100) ?>%"></i></span>
                    <b><?= (int) $c['total'] ?></b>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section class="panel span-2">
        <div class="panel-head">
            <h2>Recently updated projects</h2>
            <a class="link" href="<?= e(url('admin/projects.php')) ?>">Manage projects <?= icon('arrow-right') ?></a>
        </div>
        <div class="table-wrap">
            <table class="table">
                <tbody>
                <?php foreach ($recentProjects as $p): ?>
                    <tr>
                        <td class="td-thumb"><img src="<?= e(img_src($p['thumb'])) ?>" alt="" loading="lazy"></td>
                        <td><strong><?= e($p['title']) ?></strong><small><?= e($p['category_name'] ?: 'Uncategorised') ?></small></td>
                        <td><span class="badge badge-<?= e($p['status']) ?>"><?= e(status_label($p['status'])) ?></span></td>
                        <td class="muted nowrap"><?= e(time_ago($p['updated_at'])) ?></td>
                        <td class="td-actions"><a class="icon-btn" href="<?= e(url('admin/project-form.php?id=' . $p['id'])) ?>" title="Edit"><?= icon('edit') ?></a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$recentProjects): ?><tr><td colspan="5" class="empty">No projects yet.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?php admin_footer(); ?>
