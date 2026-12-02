<?php
require __DIR__ . '/_init.php';
require_admin();

if (is_post()) {
    require_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $service = $id ? db_row('SELECT * FROM services WHERE id = ?', [$id]) : null;

    if ($action === 'reorder') {
        foreach ((array) ($_POST['order'] ?? []) as $sid => $pos) {
            db_exec('UPDATE services SET sort_order = ? WHERE id = ?', [(int) $pos, (int) $sid]);
        }
        flash('success', 'Service order saved.');
    } elseif ($service && $action === 'toggle') {
        db_exec('UPDATE services SET is_active = 1 - is_active WHERE id = ?', [$id]);
        flash('success', '“' . $service['title'] . '” is now ' . ($service['is_active'] ? 'hidden' : 'visible') . '.');
    } elseif ($service && $action === 'delete') {
        Storage::delete($service['image_storage'], $service['image_key'], $service['image_thumb']);
        db_exec('DELETE FROM services WHERE id = ?', [$id]);
        flash('success', '“' . $service['title'] . '” was deleted.');
    }
    redirect('admin/services.php');
}

$services = db_all('SELECT * FROM services ORDER BY sort_order, title');
admin_header('Services', 'services');
?>
<div class="toolbar">
    <p class="muted" style="margin:0">Services appear on the home page, the Services page, the footer and the contact form. Drag rows to reorder.</p>
    <a class="btn btn-primary" href="<?= e(url('admin/service-form.php')) ?>"><?= icon('plus') ?> Add Service</a>
</div>

<section class="panel">
    <form method="post" id="reorderForm">
        <?= csrf_field() ?><input type="hidden" name="action" value="reorder">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th></th><th></th><th>Service</th><th>Icon</th><th>Visible</th><th class="td-actions">Actions</th></tr></thead>
                <tbody data-sortable-rows>
                <?php foreach ($services as $i => $s): ?>
                    <tr draggable="true">
                        <td class="drag-handle" title="Drag to reorder">⋮⋮<input type="hidden" name="order[<?= $s['id'] ?>]" value="<?= $i + 1 ?>" data-sort-input></td>
                        <td class="td-thumb"><img src="<?= e(img_src($s['image_thumb'] ?: $s['image_url'])) ?>" alt="" loading="lazy"></td>
                        <td><a href="<?= e(url('admin/service-form.php?id=' . $s['id'])) ?>"><strong><?= e($s['title']) ?></strong></a><small><?= e(excerpt($s['summary'], 90)) ?></small></td>
                        <td><span class="icon-preview"><?= icon($s['icon']) ?></span></td>
                        <td><button class="toggle <?= $s['is_active'] ? 'on' : '' ?>" type="submit" form="toggle-<?= $s['id'] ?>" aria-label="Toggle visibility"><span></span></button></td>
                        <td class="td-actions">
                            <a class="icon-btn" href="<?= e(url('admin/service-form.php?id=' . $s['id'])) ?>" title="Edit"><?= icon('edit') ?></a>
                            <button class="icon-btn danger" type="submit" form="delete-<?= $s['id'] ?>" title="Delete" data-confirm-button="Delete the service “<?= e($s['title']) ?>”?"><?= icon('trash') ?></button>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$services): ?><tr><td colspan="6"><div class="empty"><?= icon('layers') ?><p>No services yet.</p></div></td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if (count($services) > 1): ?>
            <div class="panel-foot" data-reorder-save hidden><button class="btn btn-primary btn-sm" type="submit"><?= icon('check') ?> Save new order</button></div>
        <?php endif; ?>
    </form>
</section>
<?php foreach ($services as $s): ?>
    <form method="post" id="toggle-<?= $s['id'] ?>" hidden><?= csrf_field() ?><input type="hidden" name="id" value="<?= $s['id'] ?>"><input type="hidden" name="action" value="toggle"></form>
    <form method="post" id="delete-<?= $s['id'] ?>" hidden><?= csrf_field() ?><input type="hidden" name="id" value="<?= $s['id'] ?>"><input type="hidden" name="action" value="delete"></form>
<?php endforeach; ?>
<?php admin_footer(); ?>
