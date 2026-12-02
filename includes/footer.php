<?php
$company = config('company');
$footerServices = array_slice(get_active_services(), 0, 7);
$socialLabels = ['facebook' => 'Facebook', 'instagram' => 'Instagram', 'linkedin' => 'LinkedIn', 'youtube' => 'YouTube', 'x' => 'X'];
$waText = rawurlencode('Hello ' . $company['name'] . ', I would like to discuss a construction project.');
?>
</main>

<footer class="site-footer">
    <div class="footer-cta">
        <img class="footer-cta-crane" src="<?= e(url('assets/images/crane.png')) ?>" alt="" width="900" height="955" loading="lazy">
        <div class="container footer-cta-inner">
            <div>
                <span class="eyebrow">Let's build together</span>
                <h2>Have a project in mind? Let's talk.</h2>
            </div>
            <div class="footer-cta-actions">
                <a class="btn btn-primary" href="<?= e(url('#contact')) ?>">Get a Free Quote <?= icon('arrow-right') ?></a>
                <a class="btn btn-outline-light" href="tel:<?= e($company['phone_href']) ?>"><?= icon('phone') ?> <?= e($company['phone']) ?></a>
            </div>
        </div>
    </div>

    <div class="container footer-grid">
        <div class="footer-col footer-about">
            <a class="brand brand-light" href="<?= e(url()) ?>">
                <?= brand_logo(true, 'dark') ?>
            </a>
            <p><?= e($company['description']) ?></p>
            <div class="socials">
                <?php foreach ($company['socials'] as $network => $link): if (!$link) continue; ?>
                    <a href="<?= e($link) ?>" aria-label="<?= e($socialLabels[$network] ?? $network) ?>" target="_blank" rel="noopener"><?= icon($network === 'x' ? 'x-brand' : $network) ?></a>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="footer-col">
            <h3>Quick Links</h3>
            <ul class="footer-links">
                <li><a href="<?= e(url('#home')) ?>">Home</a></li>
                <li><a href="<?= e(url('#about')) ?>">About Us</a></li>
                <li><a href="<?= e(url('#services')) ?>">Our Services</a></li>
                <li><a href="<?= e(url('#projects')) ?>">Projects</a></li>
                <li><a href="<?= e(url('#contact')) ?>">Contact Us</a></li>
                <li><a href="<?= e(url('#contact')) ?>">Request a Quote</a></li>
            </ul>
        </div>

        <div class="footer-col">
            <h3>Services</h3>
            <ul class="footer-links">
                <?php foreach ($footerServices as $s): ?>
                    <li><a href="<?= e(url('#' . $s['slug'])) ?>"><?= e($s['title']) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>

        <div class="footer-col">
            <h3>Contact</h3>
            <ul class="footer-contact">
                <li><?= icon('map-pin') ?><span><?= e($company['address']) ?></span></li>
                <li><?= icon('phone') ?><a href="tel:<?= e($company['phone_href']) ?>"><?= e($company['phone']) ?></a></li>
                <li><?= icon('mail') ?><a href="mailto:<?= e($company['email']) ?>"><?= e($company['email']) ?></a></li>
                <li><?= icon('clock') ?><span><?= e($company['hours']) ?></span></li>
            </ul>
        </div>
    </div>

    <div class="footer-bottom">
        <div class="container footer-bottom-inner">
            <p>&copy; <?= date('Y') ?> <?= e($company['name']) ?>. All rights reserved.</p>
            <p>Licensed &amp; insured general contractor</p>
        </div>
    </div>
</footer>

<a class="whatsapp-float" href="https://wa.me/<?= e($company['whatsapp']) ?>?text=<?= $waText ?>" target="_blank" rel="noopener" aria-label="Chat with us on WhatsApp">
    <?= icon('whatsapp') ?><span>Chat with us</span>
</a>
<button class="back-to-top" id="backToTop" aria-label="Back to top"><?= icon('arrow-up') ?></button>

<div class="lightbox" id="lightbox" role="dialog" aria-modal="true" aria-label="Image viewer" hidden>
    <button class="lb-close" data-lb-close aria-label="Close"><?= icon('x') ?></button>
    <button class="lb-nav lb-prev" data-lb-prev aria-label="Previous image"><?= icon('chevron-left') ?></button>
    <figure class="lb-stage">
        <img class="lb-img" alt="">
        <figcaption class="lb-caption"><span class="lb-title"></span><span class="lb-count"></span></figcaption>
    </figure>
    <button class="lb-nav lb-next" data-lb-next aria-label="Next image"><?= icon('chevron-right') ?></button>
    <div class="lb-thumbs"></div>
</div>

<script src="<?= asset('js/main.js') ?>" defer></script>
</body>
</html>
