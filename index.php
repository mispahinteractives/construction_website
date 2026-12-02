<?php
/**
 * CRR Enterprises — single-page website.
 * Sections: #home, #about, #services, #process, #projects, #contact.
 * (about.php, services.php, projects.php, project.php and contact.php redirect here.)
 */
require __DIR__ . '/includes/bootstrap.php';

$company = config('company');
$stats = $company['stats'];
$services = get_active_services();

// Projects + every image for them (one query) for the filterable grid and the detail pop-ups.
$projects = get_projects();
$galleries = gallery_map($projects);
$categories = get_categories();
$projectImages = project_images_map($projects);

$counts = ['all' => count($projects), 'ongoing' => 0, 'completed' => 0];
foreach ($projects as $p) {
    $counts[$p['status']] = ($counts[$p['status']] ?? 0) + 1;
    if ($p['category_slug']) {
        $counts[$p['category_slug']] = ($counts[$p['category_slug']] ?? 0) + 1;
    }
}

// Contact form state after a non-JavaScript submit (see contact.php).
$flashes = get_flashes();
$oldErrors = old('_errors', []);
$selectedService = old('service', (string) ($_GET['service'] ?? ''));
$fieldClass = fn (string $name) => isset($oldErrors[$name]) ? 'field is-invalid' : 'field';
$waText = rawurlencode('Hello ' . $company['name'] . ', I would like to discuss a construction project.');

$founder = $company['founder'] ?? null;

$page = [
    'title' => '',
    'nav' => 'home',
];
require __DIR__ . '/includes/header.php';
?>

<!-- ================= Home ================= -->
<section class="hero" id="home" aria-label="Introduction">
    <div class="container hero-grid">
        <div class="hero-content">
            <span class="hero-brand hero-pop" style="--i:0"><span><strong><?= e($company['short_name']) ?></strong> <?= e($company['brand_sub']) ?></span></span>
            <h1 class="hero-title">
                <?php
                // Each word pops in one after the other (--i = order).
                $words = [['Building', 'Your', 'Vision,'], ['Creating', 'Your', '<em>Future</em>']];
                $n = 1;
                foreach ($words as $li => $line): ?>
                    <span class="hero-title-line"><?php foreach ($line as $w): ?><span class="w" style="--i:<?= $n++ ?>"><?= $w ?></span> <?php endforeach; ?></span>
                <?php endforeach; ?>
            </h1>
            <p class="hero-lead hero-rise" style="--i:8">Quality homes, commercial buildings and interiors — designed, built and delivered on time.</p>
            <div class="hero-actions">
                <a class="btn hero-btn hero-btn-primary hero-pop" style="--i:9" href="#contact">Get a Free Quote <span class="hero-btn-icon"><?= icon('arrow-right') ?></span></a>
                <a class="btn hero-btn hero-btn-light hero-pop" style="--i:10" href="#projects"><?= icon('images') ?> View Our Projects</a>
            </div>
        </div>
        <div class="hero-figure hero-fade d1">
            <img src="<?= e(url('assets/images/hero.jpg')) ?>"
                 srcset="<?= e(url('assets/images/hero-mobile.jpg')) ?> 1200w, <?= e(url('assets/images/hero.jpg')) ?> 2400w"
                 sizes="(max-width: 900px) 92vw, 50vw"
                 alt="Our builders at work on a construction site" width="2400" height="1563" fetchpriority="high">
        </div>
    </div>

    <div class="hero-stats">
        <div class="container">
            <div class="hero-stats-inner hero-fade d3">
                <div class="hero-stat"><?= icon('award') ?><div><strong><?= years_of_experience() ?>+</strong><span>Years of experience</span></div></div>
                <div class="hero-stat"><?= icon('building') ?><div><strong><?= number_format($stats['projects']) ?>+</strong><span>Projects delivered</span></div></div>
                <div class="hero-stat"><?= icon('hard-hat') ?><div><strong><?= (int) $stats['team'] ?>+</strong><span>Skilled professionals</span></div></div>
                <div class="hero-stat"><?= icon('shield') ?><div><strong><?= (int) $stats['satisfaction'] ?>%</strong><span>Client satisfaction</span></div></div>
            </div>
        </div>
    </div>
</section>

<!-- ================= About ================= -->
<section class="section has-scatter" id="about">
    <?php scatter_art(['worker-shovel', 'scaffolding', 'house-pink']); ?>
    <div class="container split">
        <div class="about-illustration reveal reveal-left">
            <img src="<?= e(url('assets/images/construction-team-illustration.jpg')) ?>" alt="Illustration of our construction team building a house" width="1200" height="962" loading="lazy">
        </div>
        <div class="about-text">
            <?php section_heading('About Us', 'We build with <em>quality</em> and trust', '', 'left'); ?>
            <p class="lead reveal"><?= e($company['name']) ?> is a design and build company for homes, commercial buildings and interiors. One experienced team takes care of everything, from planning to handover.</p>
            <div class="vm-mini reveal">
                <div><span class="vm-mini-icon"><?= icon('eye') ?></span><strong>Our Vision</strong><p>To be the most trusted construction partner in our region.</p></div>
                <div><span class="vm-mini-icon"><?= icon('target') ?></span><strong>Our Mission</strong><p>To deliver every project safely, on time and on budget.</p></div>
            </div>
            <?php if (!empty($founder['name'])):
                $parts = preg_split('/[\s.]+/', trim($founder['name']), -1, PREG_SPLIT_NO_EMPTY);
                $initials = strtoupper(mb_substr($parts[0], 0, 1) . (count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '')); ?>
                <div class="founder-mini reveal">
                    <?php if (!empty($founder['photo'])): ?>
                        <img class="founder-mini-photo" src="<?= e(img_src($founder['photo'])) ?>" alt="<?= e($founder['name']) ?>" loading="lazy">
                    <?php else: ?>
                        <span class="founder-mini-photo" aria-hidden="true"><?= e($initials) ?></span>
                    <?php endif; ?>
                    <div>
                        <small>Our Founder</small>
                        <strong><?= e($founder['name']) ?></strong>
                        <?php if (!empty($company['socials']['instagram'])): ?>
                            <a href="<?= e($company['socials']['instagram']) ?>" target="_blank" rel="noopener"><?= icon('instagram') ?> Follow our work</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Why choose us -->
<section class="section section-stone has-scatter" aria-label="Why choose us">
    <?php scatter_art(['excavator', 'worker-blueprint', 'ladder']); ?>
    <div class="container">
        <?php section_heading('Why Choose Us', 'Why clients <em>trust</em> us'); ?>
        <div class="why-grid why-grid-4">
            <?php
            $reasons = [
                ['award', 'Experience', 'Years of residential and commercial projects.'],
                ['wallet', 'Fair Pricing', 'Clear quotes with no hidden costs.'],
                ['clock', 'On Time', 'Careful planning keeps work on schedule.'],
                ['shield', 'Safety First', 'Safe sites and quality checks every day.'],
            ];
            foreach ($reasons as $i => [$ic, $title, $text]): ?>
                <div class="why-card reveal" data-delay="<?= $i ?>">
                    <div class="why-icon"><?= icon($ic) ?></div>
                    <h3><?= e($title) ?></h3>
                    <p><?= e($text) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ================= Services ================= -->
<section class="section has-scatter" id="services">
    <?php scatter_art(['crane-truck', 'painting-tools', 'scaffold-tower']); ?>
    <div class="container">
        <?php section_heading('Our Services', 'What we <em>do</em>'); ?>
        <div class="services-grid">
            <?php foreach ($services as $i => $s):
                $features = array_slice(array_filter(array_map('trim', explode("\n", (string) $s['features']))), 0, 4); ?>
                <article class="service-card reveal" id="<?= e($s['slug']) ?>" data-delay="<?= $i % 3 ?>">
                    <div class="service-card-media"><img src="<?= e(img_src($s['image_thumb'] ?: $s['image_url'])) ?>" alt="" loading="lazy"></div>
                    <div class="service-card-body">
                        <span class="service-card-icon"><?= icon($s['icon']) ?></span>
                        <h3><?= e($s['title']) ?></h3>
                        <p><?= e($s['summary']) ?></p>
                        <?php if ($features): ?>
                            <ul class="service-features">
                                <?php foreach ($features as $f): ?><li><?= icon('check') ?><?= e($f) ?></li><?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                        <a class="link-arrow" href="#contact" data-service="<?= e($s['title']) ?>">Get a quote <?= icon('arrow-right') ?></a>
                    </div>
                </article>
            <?php endforeach; ?>
            <?php if (!$services): ?><p class="projects-empty">Services will appear here once they are added in the admin dashboard.</p><?php endif; ?>
        </div>
    </div>
</section>

<!-- How we work -->
<section class="section section-stone has-scatter" id="process">
    <?php scatter_art(['worker-carpenter', 'house-frame-small', 'worker-timber']); ?>
    <div class="container">
        <?php section_heading('How We Work', 'Simple steps, <em>solid</em> results'); ?>
        <div class="steps-grid">
            <?php
            $steps = [
                ['clipboard', 'Plan', 'We listen, design and give you a clear quote.'],
                ['hard-hat', 'Build', 'Our team builds safely and on schedule.'],
                ['check-circle', 'Finish', 'Careful finishing, checked in detail.'],
                ['key', 'Handover', 'Your project, ready on time.'],
            ];
            foreach ($steps as $i => [$ic, $title, $text]): ?>
                <div class="step-card reveal" data-delay="<?= $i ?>">
                    <span class="step-num"><?= sprintf('%02d', $i + 1) ?></span>
                    <div class="why-icon"><?= icon($ic) ?></div>
                    <h3><?= e($title) ?></h3>
                    <p><?= e($text) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ================= Projects ================= -->
<section class="section has-scatter" id="projects">
    <?php scatter_art(['house-frame', 'building-structure', 'house-white']); ?>
    <div class="container">
        <?php section_heading('Our Projects', 'Explore our <em>work</em>'); ?>

        <div class="filter-bar reveal" role="toolbar" aria-label="Filter projects">
            <button class="filter-btn is-active" type="button" data-filter="all" aria-pressed="true">All Projects <small><?= $counts['all'] ?></small></button>
            <?php foreach ($categories as $c): ?>
                <button class="filter-btn" type="button" data-filter="<?= e($c['slug']) ?>" aria-pressed="false"><?= e($c['name']) ?> <small><?= $counts[$c['slug']] ?? 0 ?></small></button>
            <?php endforeach; ?>
            <button class="filter-btn" type="button" data-filter="ongoing" aria-pressed="false">Ongoing Projects <small><?= $counts['ongoing'] ?></small></button>
            <button class="filter-btn" type="button" data-filter="completed" aria-pressed="false">Completed Projects <small><?= $counts['completed'] ?></small></button>
        </div>

        <div class="projects-grid" data-project-grid data-page-size="6" data-sync-url>
            <?php foreach ($projects as $p) project_card($p, $galleries[$p['id']] ?? []); ?>
            <div class="projects-empty" <?= $projects ? 'hidden' : '' ?>>
                <?= icon('images') ?>
                <p>No projects in this category yet. Please check back soon.</p>
            </div>
        </div>

        <div class="section-foot">
            <button class="btn btn-dark" type="button" data-load-more hidden>Load More Projects <?= icon('chevron-down') ?></button>
        </div>
    </div>

    <?php foreach ($projects as $p) project_modal_template($p, $projectImages[$p['id']] ?? []); ?>
</section>

<!-- ================= Contact ================= -->
<section class="section section-stone has-scatter" id="contact">
    <?php scatter_art(['worker-ladder', 'house-frame-workers']); ?>
    <div class="container">
        <?php section_heading('Contact Us', 'Let\'s talk about your <em>project</em>'); ?>

        <div class="contact-cards">
            <div class="contact-card reveal"><div class="why-icon"><?= icon('map-pin') ?></div><h3>Visit our office</h3><p><?= e($company['address']) ?></p></div>
            <div class="contact-card reveal" data-delay="1"><div class="why-icon"><?= icon('phone') ?></div><h3>Call us</h3><a href="tel:<?= e($company['phone_href']) ?>"><?= e($company['phone']) ?></a></div>
            <div class="contact-card reveal" data-delay="2"><div class="why-icon"><?= icon('mail') ?></div><h3>E-mail us</h3><a href="mailto:<?= e($company['email']) ?>"><?= e($company['email']) ?></a></div>
            <div class="contact-card reveal" data-delay="3"><div class="why-icon"><?= icon('clock') ?></div><h3>Working hours</h3><p><?= e($company['hours']) ?></p></div>
        </div>

        <div class="contact-layout">
            <div class="form-card reveal" id="quote">
                <h2>Request a free quote</h2>
                <p>Send us a message and we will reply within one business day.</p>

                <form id="contactForm" action="<?= e(url('contact.php')) ?>" method="post" novalidate>
                    <?= csrf_field() ?>
                    <?php $alert = $flashes[0] ?? null; ?>
                    <div class="form-alert <?= $alert ? e($alert['type']) : '' ?>" role="status" aria-live="polite" <?= $alert ? '' : 'hidden' ?>><?= $alert ? e($alert['message']) : '' ?></div>

                    <div class="hp-field" aria-hidden="true">
                        <label>Leave this field empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                    </div>

                    <div class="form-grid">
                        <div class="<?= $fieldClass('name') ?>">
                            <label for="cf-name">Full name <span class="req">*</span></label>
                            <input id="cf-name" name="name" type="text" autocomplete="name" maxlength="120" required value="<?= e(old('name')) ?>" placeholder="John Smith">
                            <div class="field-error"><?= e($oldErrors['name'] ?? '') ?></div>
                        </div>
                        <div class="<?= $fieldClass('email') ?>">
                            <label for="cf-email">E-mail address <span class="req">*</span></label>
                            <input id="cf-email" name="email" type="email" autocomplete="email" maxlength="190" required value="<?= e(old('email')) ?>" placeholder="john@example.com">
                            <div class="field-error"><?= e($oldErrors['email'] ?? '') ?></div>
                        </div>
                        <div class="<?= $fieldClass('phone') ?>">
                            <label for="cf-phone">Phone number <span class="req">*</span></label>
                            <input id="cf-phone" name="phone" type="tel" autocomplete="tel" maxlength="40" required value="<?= e(old('phone')) ?>" placeholder="+1 555 000 0000">
                            <div class="field-error"><?= e($oldErrors['phone'] ?? '') ?></div>
                        </div>
                        <div class="field">
                            <label for="cf-service">Service of interest</label>
                            <select id="cf-service" name="service">
                                <option value="">Select a service (optional)</option>
                                <?php foreach ($services as $s): ?>
                                    <option <?= $selectedService === $s['title'] ? 'selected' : '' ?>><?= e($s['title']) ?></option>
                                <?php endforeach; ?>
                                <option <?= $selectedService === 'Other' ? 'selected' : '' ?>>Other</option>
                            </select>
                        </div>
                        <div class="<?= $fieldClass('message') ?> full">
                            <label for="cf-message">Your message <span class="req">*</span></label>
                            <textarea id="cf-message" name="message" maxlength="3000" required placeholder="Tell us about your project: type, location, size, timeline and budget…"><?= e(old('message')) ?></textarea>
                            <div class="field-error"><?= e($oldErrors['message'] ?? '') ?></div>
                        </div>
                    </div>
                    <div class="form-foot">
                        <small><?= icon('lock') ?> Your details are kept private and never shared.</small>
                        <button class="btn btn-primary" type="submit">Send Message <?= icon('send') ?></button>
                    </div>
                </form>
            </div>

            <div class="contact-map reveal">
                <div class="map-wrap">
                    <iframe title="Map showing our office location" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
                        src="https://www.google.com/maps?q=<?= rawurlencode($company['map_query']) ?>&amp;output=embed"></iframe>
                </div>
                <a class="btn btn-whatsapp btn-block" href="https://wa.me/<?= e($company['whatsapp']) ?>?text=<?= $waText ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?> Chat on WhatsApp</a>
            </div>
        </div>
    </div>
</section>

<!-- Project details pop-up (filled from the <template> of the clicked project) -->
<div class="project-modal" id="projectModal" role="dialog" aria-modal="true" aria-label="Project details" hidden>
    <div class="pm-backdrop" data-pm-close></div>
    <div class="pm-dialog">
        <button class="pm-close" type="button" data-pm-close aria-label="Close"><?= icon('x') ?></button>
        <div class="pm-content"></div>
    </div>
</div>

<?php
clear_old();
require __DIR__ . '/includes/footer.php';
