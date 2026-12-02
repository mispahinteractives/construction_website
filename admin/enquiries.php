<?php
require __DIR__ . '/_init.php';
require_admin();

$filter = in_array($_GET['filter'] ?? '', ['unread', 'read'], true) ? $_GET['filter'] : '';
$q = trim((string) ($_GET['q'] ?? ''));
$viewId = (int) ($_GET['view'] ?? 0);

/* ---------- Actions ---------- */
if (is_post()) {
    require_csrf();
    $action = $_POST['action'] ?? '';
    $ids = array_map('intval', (array) ($_POST['ids'] ?? []));
    if (!empty($_POST['id'])) {
        $ids[] = (int) $_POST['id'];
    }
    $ids = array_values(array_unique(array_filter($ids)));
    if ($ids) {
        $in = implode(',', array_fill(0, count($ids), '?'));
        switch ($action) {
            case 'mark_read':   db_exec("UPDATE enquiries SET is_read = 1 WHERE id IN ($in)", $ids); flash('success', 'Marked as read.'); break;
            case 'mark_unread': db_exec("UPDATE enquiries SET is_read = 0 WHERE id IN ($in)", $ids); flash('success', 'Marked as unread.'); break;
            case 'delete':      db_exec("DELETE FROM enquiries WHERE id IN ($in)", $ids); flash('success', count($ids) . ' enquir' . (count($ids) > 1 ? 'ies' : 'y') . ' deleted.'); break;
        }
    } else {
        flash('error', 'No enquiries were selected.');
    }
    $back = $action === 'delete' ? 'admin/enquiries.php' : ('admin/enquiries.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
    redirect($back);
}

/* ---------- Filters ---------- */
$where = [];
$params = [];
if ($filter === 'unread') $where[] = 'is_read = 0';
if ($filter === 'read') $where[] = 'is_read = 1';
if ($q !== '') {
    $where[] = '(name LIKE ? OR email LIKE ? OR phone LIKE ? OR message LIKE ?)';
    array_push($params, "%{$q}%", "%{$q}%", "%{$q}%", "%{$q}%");
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

/* ---------- CSV export ---------- */
if (($_GET['export'] ?? '') === 'csv') {
    $rows = db_all('SELECT created_at, name, email, phone, service, message, is_read FROM enquiries' . $whereSql . ' ORDER BY created_at DESC', $params);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="enquiries-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Date', 'Name', 'E-mail', 'Phone', 'Service', 'Message', 'Read']);
    foreach ($rows as $r) {
        // Prefix cells that start with formula characters so spreadsheets don't execute them.
        $r = array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v, $r);
        $r['is_read'] = $r['is_read'] ? 'Yes' : 'No';
        fputcsv($out, $r);
    }
    fclose($out);
    exit;
}

$view = null;
if ($viewId) {
    $view = db_row('SELECT * FROM enquiries WHERE id = ?', [$viewId]);
    if ($view && !$view['is_read']) {
        db_exec('UPDATE enquiries SET is_read = 1 WHERE id = ?', [$viewId]);
        $view['is_read'] = 1;
    }
}

$perPage = 25;
$total = (int) db_value('SELECT COUNT(*) FROM enquiries' . $whereSql, $params);
$pages = max(1, (int) ceil($total / $perPage));
$pageNo = min(max(1, (int) ($_GET['page'] ?? 1)), $pages);
$enquiries = db_all('SELECT * FROM enquiries' . $whereSql . ' ORDER BY created_at DESC LIMIT ' . $perPage . ' OFFSET ' . (($pageNo - 1) * $perPage), $params);
$counts = db_row('SELECT COUNT(*) AS total, COALESCE(SUM(is_read = 0), 0) AS unread FROM enquiries');
$qs = fn (array $extra) => http_build_query(array_filter(['filter' => $filter ?: null, 'q' => $q ?: null] + $extra));

admin_header('Contact Enquiries', 'enquiries');
?>
<div class="toolbar">
    <div class="tabs">
        <a href="?<?= e(http_build_query(array_filter(['q' => $q ?: null]))) ?>" class="<?= $filter === '' ? 'active' : '' ?>">All <b><?= (int) $counts['total'] ?></b></a>
        <a href="?<?= e(http_build_query(array_filter(['filter' => 'unread', 'q' => $q ?: null]))) ?>" class="<?= $filter === 'unread' ? 'active' : '' ?>">Unread <b><?= (int) $counts['unread'] ?></b></a>
        <a href="?<?= e(http_build_query(array_filter(['filter' => 'read', 'q' => $q ?: null]))) ?>" class="<?= $filter === 'read' ? 'active' : '' ?>">Read</a>
    </div>
    <form class="filters" method="get">
        <?php if ($filter): ?><input type="hidden" name="filter" value="<?= e($filter) ?>"><?php endif; ?>
        <label class="search"><?= icon('search') ?><input type="search" name="q" value="<?= e($q) ?>" placeholder="Search enquiries…"></label>
        <a class="btn btn-ghost btn-sm" href="?<?= e($qs(['export' => 'csv'])) ?>"><?= icon('download') ?> Export CSV</a>
    </form>
</div>

<div class="enquiry-layout <?= $view ? 'has-view' : '' ?>">
    <section class="panel">
        <?php if ($enquiries): ?>
        <form method="post" id="enquiryBulk">
            <?= csrf_field() ?>
            <div class="bulk-bar">
                <label class="check"><input type="checkbox" data-select-all> Select all</label>
                <div class="bulk-actions">
                    <button class="btn btn-ghost btn-sm" name="action" value="mark_read" type="submit">Mark read</button>
                    <button class="btn btn-ghost btn-sm" name="action" value="mark_unread" type="submit">Mark unread</button>
                    <button class="btn btn-danger btn-sm" name="action" value="delete" type="submit" data-confirm-button="Delete the selected enquiries?"><?= icon('trash') ?> Delete</button>
                </div>
            </div>
            <ul class="enquiry-list">
                <?php foreach ($enquiries as $en): ?>
                    <li class="<?= $en['is_read'] ? '' : 'is-unread' ?> <?= $view && (int) $view['id'] === (int) $en['id'] ? 'is-active' : '' ?>">
                        <input type="checkbox" name="ids[]" value="<?= $en['id'] ?>" aria-label="Select enquiry from <?= e($en['name']) ?>">
                        <a href="?<?= e($qs(['view' => $en['id'], 'page' => $pageNo > 1 ? $pageNo : null])) ?>">
                            <span class="avatar-sm"><?= e(strtoupper(mb_substr($en['name'], 0, 1))) ?></span>
                            <div>
                                <strong><?= e($en['name']) ?></strong>
                                <span class="muted"><?= e($en['service'] ?: 'General enquiry') ?></span>
                                <p><?= e(excerpt($en['message'], 110)) ?></p>
                            </div>
                            <time datetime="<?= e($en['created_at']) ?>"><?= e(time_ago($en['created_at'])) ?></time>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </form>
        <?php if ($pages > 1): ?>
            <nav class="pagination"><?php for ($i = 1; $i <= $pages; $i++): ?><a href="?<?= e($qs(['page' => $i])) ?>" class="<?= $i === $pageNo ? 'active' : '' ?>"><?= $i ?></a><?php endfor; ?></nav>
        <?php endif; ?>
        <?php else: ?>
            <div class="empty"><?= icon('inbox') ?><p><?= $q || $filter ? 'No enquiries match your filters.' : 'No enquiries yet. Messages from the website contact form will appear here.' ?></p></div>
        <?php endif; ?>
    </section>

    <?php if ($view): ?>
    <section class="panel enquiry-view">
        <div class="panel-head">
            <h2><?= e($view['name']) ?></h2>
            <a class="icon-btn" href="?<?= e($qs([])) ?>" title="Close"><?= icon('x') ?></a>
        </div>
        <ul class="detail-list">
            <li><?= icon('mail') ?><a href="mailto:<?= e($view['email']) ?>"><?= e($view['email']) ?></a></li>
            <li><?= icon('phone') ?><a href="tel:<?= e(preg_replace('/[^\d+]/', '', $view['phone'])) ?>"><?= e($view['phone']) ?></a></li>
            <li><?= icon('layers') ?><span><?= e($view['service'] ?: 'General enquiry') ?></span></li>
            <li><?= icon('calendar') ?><span><?= e(date('M j, Y \a\t g:i A', strtotime($view['created_at']))) ?></span></li>
        </ul>
        <div class="message-body"><?= nl2br(e($view['message'])) ?></div>
        <div class="enquiry-actions">
            <a class="btn btn-primary btn-sm" href="mailto:<?= e($view['email']) ?>?subject=<?= rawurlencode('Re: Your enquiry to ' . config('company.name')) ?>"><?= icon('mail') ?> Reply by e-mail</a>
            <?php $wa = preg_replace('/\D/', '', $view['phone']); if (strlen($wa) >= 7): ?>
                <a class="btn btn-whatsapp btn-sm" href="https://wa.me/<?= e($wa) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?> WhatsApp</a>
            <?php endif; ?>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $view['id'] ?>">
                <button class="btn btn-ghost btn-sm" name="action" value="mark_unread" type="submit">Mark unread</button></form>
            <form method="post" data-confirm="Delete this enquiry from <?= e($view['name']) ?>?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $view['id'] ?>"><input type="hidden" name="action" value="delete">
                <button class="btn btn-danger btn-sm" type="submit"><?= icon('trash') ?> Delete</button></form>
        </div>
    </section>
    <?php endif; ?>
</div>
<?php admin_footer(); ?>
