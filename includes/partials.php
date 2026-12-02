<?php
/**
 * Reusable front-end components.
 */

/** Inner-page hero banner with breadcrumb. */
function page_banner(string $title, string $subtitle, string $image, array $crumbs = [], ?string $art = null): void
{
    ?>
    <section class="page-banner">
        <div class="page-banner-bg" style="background-image:url('<?= e(img_src($image)) ?>')"></div>
        <div class="container page-banner-inner">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <a href="<?= e(url()) ?>">Home</a>
                <?php foreach ($crumbs as $label => $href): ?>
                    <span aria-hidden="true">/</span>
                    <?php if ($href): ?><a href="<?= e(url($href)) ?>"><?= e($label) ?></a><?php else: ?><span aria-current="page"><?= e($label) ?></span><?php endif; ?>
                <?php endforeach; ?>
            </nav>
            <h1 class="reveal"><?= e($title) ?></h1>
            <?php if ($subtitle): ?><p class="reveal" data-delay="1"><?= e($subtitle) ?></p><?php endif; ?>
            <?php if ($art): ?><img class="page-banner-art" src="<?= e(url('assets/images/illustrations/' . $art . '.png')) ?>" alt="" aria-hidden="true"><?php endif; ?>
        </div>
    </section>
    <?php
}

/** Section heading block. */
function section_heading(string $eyebrow, string $title, string $text = '', string $align = 'center', bool $light = false): void
{
    ?>
    <div class="section-heading <?= $align === 'left' ? 'is-left' : '' ?> <?= $light ? 'is-light' : '' ?> reveal">
        <span class="eyebrow"><?= e($eyebrow) ?></span>
        <h2><?= $title /* may contain <em> accent; callers pass trusted strings */ ?></h2>
        <?php if ($text): ?><p><?= e($text) ?></p><?php endif; ?>
    </div>
    <?php
}

/**
 * Portfolio card. $gallery (optional) = list of ['src','thumb','caption'] for quick view.
 */
function project_card(array $p, array $gallery = [], string $extraClass = ''): void
{
    // Single-page site: the card opens the project's pop-up (see project_modal_template()).
    $href = url('?project=' . rawurlencode($p['slug'])) . '#projects';
    $filters = trim(($p['category_slug'] ?? '') . ' ' . $p['status']);
    ?>
    <article class="project-card reveal <?= e($extraClass) ?>" data-filters="<?= e($filters) ?>" data-project="<?= e($p['slug']) ?>">
        <a class="project-card-media" href="<?= e($href) ?>" aria-label="<?= e($p['title']) ?>">
            <img src="<?= e(img_src($p['cover_thumb'] ?? null)) ?>" alt="<?= e($p['title']) ?>" loading="lazy" decoding="async">
        </a>
        <span class="status-badge status-<?= e($p['status']) ?>"><?= e(status_label($p['status'])) ?></span>
        <?php if ($gallery): ?>
            <button class="project-quickview" type="button" aria-label="Preview photos of <?= e($p['title']) ?>"
                data-gallery='<?= e(json_encode($gallery, JSON_UNESCAPED_SLASHES)) ?>'><?= icon('maximize') ?></button>
        <?php endif; ?>
        <div class="project-card-body">
            <span class="project-card-cat"><?= e($p['category_name'] ?? 'Project') ?></span>
            <h3><a href="<?= e($href) ?>"><?= e($p['title']) ?></a></h3>
            <p class="project-card-loc"><?= icon('map-pin') ?><?= e($p['location']) ?></p>
            <a class="project-card-link" href="<?= e($href) ?>" tabindex="-1" aria-hidden="true"><?= icon('arrow-up-right') ?></a>
        </div>
    </article>
    <?php
}

/** Map of project_id => quick-view gallery for a list of projects (one query). */
function gallery_map(array $projects): array
{
    if (!$projects) {
        return [];
    }
    $ids = array_map(fn ($p) => (int) $p['id'], $projects);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $rows = db_all("SELECT project_id, url, thumb_url, caption FROM project_images
                    WHERE project_id IN ($placeholders) AND kind = 'gallery' ORDER BY sort_order, id", $ids);
    $titles = array_column($projects, 'title', 'id');
    $map = [];
    foreach ($rows as $r) {
        $map[$r['project_id']][] = [
            'src'     => img_src($r['url']),
            'thumb'   => img_src($r['thumb_url']),
            'caption' => $titles[$r['project_id']] . ($r['caption'] ? ' — ' . $r['caption'] : ''),
        ];
    }
    return $map;
}

/** All images (gallery, before, after) for a list of projects, grouped by project id (one query). */
function project_images_map(array $projects): array
{
    if (!$projects) {
        return [];
    }
    $ids = array_map(fn ($p) => (int) $p['id'], $projects);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $map = [];
    foreach (db_all("SELECT * FROM project_images WHERE project_id IN ($placeholders) ORDER BY sort_order, id", $ids) as $r) {
        $map[$r['project_id']][] = $r;
    }
    return $map;
}

/**
 * Project details for the single-page pop-up, rendered into an inert <template>.
 * Gallery, overview, key facts, before/after slider and a quote button.
 */
function project_modal_template(array $project, array $images): void
{
    $gallery = array_values(array_filter($images, fn ($i) => $i['kind'] === 'gallery'));
    $before = array_values(array_filter($images, fn ($i) => $i['kind'] === 'before'));
    $after = array_values(array_filter($images, fn ($i) => $i['kind'] === 'after'));
    if ($project['cover_image_id']) {
        usort($gallery, fn ($a, $b) => ((int) ($b['id'] == $project['cover_image_id'])) <=> ((int) ($a['id'] == $project['cover_image_id'])));
    }
    $viewer = $gallery ?: array_merge($after, $before);
    $items = array_map(fn ($i) => [
        'src' => img_src($i['url']),
        'thumb' => img_src($i['thumb_url']),
        'caption' => $i['caption'] ?: $project['title'],
    ], $viewer);
    $pairs = [];
    for ($i = 0, $n = min(count($before), count($after)); $i < $n; $i++) {
        $pairs[] = [$before[$i], $after[$i]];
    }
    $facts = array_filter([
        ['tag', 'Category', $project['category_name'] ?? ''],
        ['layers', 'Type', $project['project_type'] ?? ''],
        ['map-pin', 'Location', $project['location'] ?? ''],
        [$project['status'] === 'ongoing' ? 'hard-hat' : 'check-circle', 'Status', status_label($project['status'])],
        ['user', 'Client', $project['client'] ?? ''],
        ['calendar', $project['status'] === 'ongoing' ? 'Expected' : 'Completed', $project['year'] ? (string) (int) $project['year'] : ''],
        ['area', 'Size', $project['area'] ?? ''],
    ], fn ($f) => $f[2] !== '' && $f[2] !== null);
    ?>
    <template id="project-tpl-<?= e($project['slug']) ?>">
        <div class="pm-grid">
            <div class="pm-media">
                <?php if ($items): ?>
                    <div class="gallery" data-gallery-viewer data-items='<?= e(json_encode($items, JSON_UNESCAPED_SLASHES)) ?>'>
                        <div class="gallery-main" tabindex="0" role="button" aria-label="Open image viewer">
                            <img src="<?= e($items[0]['src']) ?>" alt="<?= e($items[0]['caption']) ?>">
                            <span class="gallery-main-zoom"><?= icon('maximize') ?> <?= count($items) ?> photo<?= count($items) > 1 ? 's' : '' ?></span>
                            <?php if (count($items) > 1): ?>
                                <button type="button" class="gallery-main-nav prev" aria-label="Previous photo"><?= icon('chevron-left') ?></button>
                                <button type="button" class="gallery-main-nav next" aria-label="Next photo"><?= icon('chevron-right') ?></button>
                            <?php endif; ?>
                        </div>
                        <?php if (count($items) > 1): ?>
                            <div class="gallery-thumbs">
                                <?php foreach ($items as $i => $it): ?>
                                    <button type="button" class="<?= $i === 0 ? 'is-active' : '' ?>" aria-label="Show photo <?= $i + 1 ?>"><img src="<?= e($it['thumb']) ?>" alt="" loading="lazy"></button>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="gallery-main"><img src="<?= e(img_src(null)) ?>" alt=""></div>
                <?php endif; ?>
            </div>

            <div class="pm-body">
                <span class="project-card-cat"><?= e($project['category_name'] ?? 'Project') ?></span>
                <h2 class="pm-title"><?= e($project['title']) ?></h2>
                <ul class="pm-facts">
                    <?php foreach ($facts as [$ic, $label, $value]): ?>
                        <li><?= icon($ic) ?><div><small><?= e($label) ?></small><strong><?= e($value) ?></strong></div></li>
                    <?php endforeach; ?>
                </ul>
                <?php if ($project['summary']): ?><p class="lead"><?= e($project['summary']) ?></p><?php endif; ?>
                <?= nl2p($project['description']) ?>
                <a class="btn btn-primary" href="#contact" data-pm-close>Plan a similar project <?= icon('arrow-right') ?></a>
            </div>
        </div>

        <?php if ($pairs): ?>
            <div class="pm-compare">
                <h3>Before &amp; after</h3>
                <p>Drag the slider to compare.</p>
                <div class="compare-pairs">
                    <?php foreach ($pairs as [$b, $a]): ?>
                        <div class="compare">
                            <img src="<?= e(img_src($a['url'])) ?>" alt="<?= e($a['caption'] ?: 'After') ?>" loading="lazy">
                            <img class="compare-before" src="<?= e(img_src($b['url'])) ?>" alt="<?= e($b['caption'] ?: 'Before') ?>" loading="lazy">
                            <span class="compare-label before">Before</span>
                            <span class="compare-label after">After</span>
                            <span class="compare-handle"></span>
                            <input type="range" min="0" max="100" value="50" aria-label="Before and after comparison slider">
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </template>
    <?php
}

/**
 * Small construction illustrations scattered in the side margins of a section,
 * each with a random size, tilt and position (different on every page load).
 * Files: assets/images/illustrations/<name>.png
 */
function scatter_art(array $names): void
{
    if (!$names) {
        return;
    }
    $sides = mt_rand(0, 1) ? ['left', 'right'] : ['right', 'left'];
    $bySide = ['left' => [], 'right' => []];
    foreach (array_values($names) as $i => $name) {
        $bySide[$sides[$i % 2]][] = $name;
    }
    echo '<div class="scatter" aria-hidden="true">';
    foreach ($bySide as $side => $list) {
        $n = count($list);
        foreach ($list as $k => $name) {
            // Spread items on the same side into separate vertical bands so they never stack.
            $bandTop = 6 + (80 / max($n, 1)) * $k;
            $bandSize = 80 / max($n, 1);
            $style = sprintf(
                '--x:%.1f%%;--y:%.1f%%;--r:%ddeg;--s:%dpx;--d:-%.1fs',
                mt_rand(4, 30) / 10,                                   // 0.4–3% from the edge
                $bandTop + mt_rand(0, (int) max(0, $bandSize - 22)),   // somewhere inside its band
                mt_rand(0, 1) ? mt_rand(6, 24) : -mt_rand(6, 24),      // tilt
                mt_rand(62, 98),                                       // size
                mt_rand(0, 20) / 10                                    // when it pops within the 2 s cycle
            );
            printf(
                '<img class="scatter-item is-%s" src="%s" alt="" loading="lazy" decoding="async" style="%s">',
                $side,
                e(url('assets/images/illustrations/' . $name . '.png')),
                $style
            );
        }
    }
    echo '</div>';
}
