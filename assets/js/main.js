/* ==========================================================================
   CRR Enterprises — public site interactions (no dependencies)
   ========================================================================== */
(function () {
    'use strict';

    const $ = (sel, ctx = document) => ctx.querySelector(sel);
    const $$ = (sel, ctx = document) => Array.from(ctx.querySelectorAll(sel));
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* ---------- Parallax background ---------- */
    const parallaxEls = $$('[data-parallax]');
    function parallax() {
        if (reduceMotion || !parallaxEls.length) return;
        const vh = window.innerHeight;
        parallaxEls.forEach((el) => {
            const rect = el.parentElement.getBoundingClientRect();
            if (rect.bottom < 0 || rect.top > vh) return;
            const offset = (rect.top + rect.height / 2 - vh / 2) * -0.15;
            el.style.transform = 'translate3d(0,' + offset.toFixed(1) + 'px,0)';
        });
    }

    /* ---------- Sticky header ---------- */
    const header = $('#siteHeader');
    const backToTop = $('#backToTop');
    let ticking = false;
    function onScroll() {
        const y = window.scrollY;
        if (header) header.classList.toggle('is-sticky', y > 160);
        if (backToTop) backToTop.classList.toggle('is-visible', y > 700);
        parallax(y);
        ticking = false;
    }
    window.addEventListener('scroll', () => {
        if (!ticking) { requestAnimationFrame(onScroll); ticking = true; }
    }, { passive: true });
    onScroll();
    if (backToTop) backToTop.addEventListener('click', () => window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' }));

    /* ---------- Mobile navigation ---------- */
    const toggle = $('#navToggle');
    const nav = $('#mainNav');
    if (toggle && nav) {
        const backdrop = document.createElement('div');
        backdrop.className = 'nav-backdrop';
        document.body.appendChild(backdrop);
        const setOpen = (open) => {
            document.body.classList.toggle('nav-open', open);
            toggle.setAttribute('aria-expanded', String(open));
            toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
        };
        toggle.addEventListener('click', () => setOpen(!document.body.classList.contains('nav-open')));
        backdrop.addEventListener('click', () => setOpen(false));
        $$('a', nav).forEach((a) => a.addEventListener('click', () => setOpen(false)));
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') setOpen(false); });
        window.addEventListener('resize', () => { if (window.innerWidth > 1080) setOpen(false); });
    }

    /* ---------- Reveal on scroll & counters ---------- */
    const revealEls = $$('.reveal');
    const counters = $$('[data-count]');
    if ('IntersectionObserver' in window) {
        const io = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('is-visible');
                io.unobserve(entry.target);
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
        revealEls.forEach((el) => io.observe(el));

        const co = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                animateCount(entry.target);
                co.unobserve(entry.target);
            });
        }, { threshold: 0.5 });
        counters.forEach((el) => co.observe(el));
    } else {
        revealEls.forEach((el) => el.classList.add('is-visible'));
        counters.forEach((el) => { el.firstChild.nodeValue = el.dataset.count; });
    }

    function animateCount(el) {
        const target = parseInt(el.dataset.count, 10) || 0;
        const textNode = el.firstChild;
        if (reduceMotion) { textNode.nodeValue = target.toLocaleString(); return; }
        const duration = 1800;
        const start = performance.now();
        const step = (now) => {
            const p = Math.min((now - start) / duration, 1);
            const eased = 1 - Math.pow(1 - p, 3);
            textNode.nodeValue = Math.round(target * eased).toLocaleString();
            if (p < 1) requestAnimationFrame(step);
        };
        requestAnimationFrame(step);
    }

    /* ---------- Lightbox ---------- */
    const Lightbox = (function () {
        const box = $('#lightbox');
        if (!box) return { open() {} };
        const img = $('.lb-img', box);
        const title = $('.lb-title', box);
        const count = $('.lb-count', box);
        const thumbs = $('.lb-thumbs', box);
        let items = [];
        let index = 0;
        let lastFocus = null;

        function render() {
            const item = items[index];
            img.classList.add('is-loading');
            const pre = new Image();
            pre.onload = pre.onerror = () => {
                img.src = item.src;
                img.alt = item.caption || '';
                img.classList.remove('is-loading');
            };
            pre.src = item.src;
            title.textContent = item.caption || '';
            count.textContent = (index + 1) + ' / ' + items.length;
            $$('button', thumbs).forEach((b, i) => b.classList.toggle('is-active', i === index));
            const active = thumbs.children[index];
            if (active) active.scrollIntoView({ block: 'nearest', inline: 'center' });
            const multi = items.length > 1;
            $('[data-lb-prev]', box).hidden = !multi;
            $('[data-lb-next]', box).hidden = !multi;
            // Preload neighbours
            if (multi) [index + 1, index - 1].forEach((i) => { new Image().src = items[(i + items.length) % items.length].src; });
        }
        function open(list, start) {
            if (!list || !list.length) return;
            items = list;
            index = start || 0;
            lastFocus = document.activeElement;
            thumbs.innerHTML = '';
            if (items.length > 1) {
                items.forEach((it, i) => {
                    const b = document.createElement('button');
                    b.type = 'button';
                    b.setAttribute('aria-label', 'Image ' + (i + 1));
                    b.innerHTML = '<img alt="" loading="lazy">';
                    b.firstChild.src = it.thumb || it.src;
                    b.addEventListener('click', () => { index = i; render(); });
                    thumbs.appendChild(b);
                });
            }
            box.hidden = false;
            document.body.style.overflow = 'hidden';
            requestAnimationFrame(() => box.classList.add('is-open'));
            render();
            $('[data-lb-close]', box).focus();
        }
        function close() {
            box.classList.remove('is-open');
            document.body.style.overflow = document.querySelector('.project-modal:not([hidden])') ? 'hidden' : '';
            setTimeout(() => { box.hidden = true; img.src = ''; }, 300);
            if (lastFocus) lastFocus.focus();
        }
        const move = (d) => { index = (index + d + items.length) % items.length; render(); };

        $('[data-lb-close]', box).addEventListener('click', close);
        $('[data-lb-prev]', box).addEventListener('click', () => move(-1));
        $('[data-lb-next]', box).addEventListener('click', () => move(1));
        box.addEventListener('click', (e) => { if (e.target === box || e.target.classList.contains('lb-stage')) close(); });
        document.addEventListener('keydown', (e) => {
            if (box.hidden) return;
            if (e.key === 'Escape') close();
            if (e.key === 'ArrowLeft') move(-1);
            if (e.key === 'ArrowRight') move(1);
        });
        let touchX = null;
        box.addEventListener('touchstart', (e) => { touchX = e.touches[0].clientX; }, { passive: true });
        box.addEventListener('touchend', (e) => {
            if (touchX === null) return;
            const dx = e.changedTouches[0].clientX - touchX;
            if (Math.abs(dx) > 50) move(dx < 0 ? 1 : -1);
            touchX = null;
        });
        return { open };
    })();
    window.Lightbox = Lightbox;

    // Quick-view buttons on project cards
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-gallery]');
        if (!btn) return;
        e.preventDefault();
        try { Lightbox.open(JSON.parse(btn.dataset.gallery), 0); } catch (err) { /* ignore malformed */ }
    });

    /* ---------- Project filter + load more ---------- */
    const grid = $('[data-project-grid]');
    if (grid) {
        const cards = $$('.project-card', grid);
        const buttons = $$('[data-filter]');
        const loadMore = $('[data-load-more]');
        const empty = $('.projects-empty', grid);
        const pageSize = parseInt(grid.dataset.pageSize || '0', 10);
        let visibleLimit = pageSize || Infinity;
        let active = 'all';

        function apply(animate) {
            const matches = cards.filter((c) => active === 'all' || c.dataset.filters.split(' ').includes(active));
            cards.forEach((c) => c.classList.add('is-hidden'));
            matches.forEach((c, i) => {
                if (i >= visibleLimit) return;
                c.classList.remove('is-hidden');
                c.classList.add('is-visible');
                if (animate) {
                    c.classList.remove('is-entering');
                    void c.offsetWidth;
                    c.style.animationDelay = Math.min(i, 8) * 60 + 'ms';
                    c.classList.add('is-entering');
                }
            });
            if (empty) empty.hidden = matches.length > 0;
            if (loadMore) loadMore.hidden = matches.length <= visibleLimit;
            buttons.forEach((b) => {
                const on = b.dataset.filter === active;
                b.classList.toggle('is-active', on);
                b.setAttribute('aria-pressed', String(on));
            });
        }
        buttons.forEach((b) => b.addEventListener('click', () => {
            active = b.dataset.filter;
            visibleLimit = pageSize || Infinity;
            apply(true);
            if (grid.dataset.syncUrl !== undefined) {
                const url = new URL(window.location);
                if (active === 'all') url.searchParams.delete('filter'); else url.searchParams.set('filter', active);
                history.replaceState(null, '', url);
            }
        }));
        if (loadMore) loadMore.addEventListener('click', () => { visibleLimit += pageSize; apply(true); });
        const initial = new URLSearchParams(window.location.search).get('filter');
        if (initial && buttons.some((b) => b.dataset.filter === initial)) active = initial;
        apply(false);
    }

    /* ---------- Project gallery (inside the project pop-up) ---------- */
    function initGallery(gallery) {
        const items = JSON.parse(gallery.dataset.items || '[]');
        if (!items.length) return;
        const mainImg = $('.gallery-main img', gallery);
        const thumbBtns = $$('.gallery-thumbs button', gallery);
        let idx = 0;
        const show = (i) => {
            idx = (i + items.length) % items.length;
            mainImg.classList.add('is-fading');
            setTimeout(() => {
                mainImg.src = items[idx].src;
                mainImg.alt = items[idx].caption || '';
                mainImg.onload = () => mainImg.classList.remove('is-fading');
            }, 180);
            thumbBtns.forEach((b, j) => b.classList.toggle('is-active', j === idx));
        };
        thumbBtns.forEach((b, i) => b.addEventListener('click', () => show(i)));
        const prev = $('.gallery-main-nav.prev', gallery);
        const next = $('.gallery-main-nav.next', gallery);
        if (prev) prev.addEventListener('click', (e) => { e.stopPropagation(); show(idx - 1); });
        if (next) next.addEventListener('click', (e) => { e.stopPropagation(); show(idx + 1); });
        $('.gallery-main', gallery).addEventListener('click', () => Lightbox.open(items, idx));
        $('.gallery-main', gallery).addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); Lightbox.open(items, idx); }
        });
    }

    /* ---------- Before / after comparison ---------- */
    function initCompare(ctx) {
        $$('.compare', ctx).forEach((wrap) => {
            const range = $('input[type=range]', wrap);
            if (!range) return;
            const update = () => wrap.style.setProperty('--pos', range.value + '%');
            range.addEventListener('input', update);
            update();
        });
    }

    /* ---------- Project details pop-up ---------- */
    const modal = $('#projectModal');
    if (modal) {
        const content = $('.pm-content', modal);
        let lastFocus = null;
        const setUrl = (slug) => {
            const u = new URL(window.location);
            if (slug) u.searchParams.set('project', slug); else u.searchParams.delete('project');
            history.replaceState(null, '', u);
        };
        const openProject = (slug) => {
            const tpl = document.getElementById('project-tpl-' + slug);
            if (!tpl) return false;
            lastFocus = document.activeElement;
            content.innerHTML = '';
            content.appendChild(tpl.content.cloneNode(true));
            $$('[data-gallery-viewer]', content).forEach(initGallery);
            initCompare(content);
            const title = $('.pm-title', content);
            if (title) { title.id = 'pmTitle'; modal.setAttribute('aria-labelledby', 'pmTitle'); }
            modal.hidden = false;
            document.body.style.overflow = 'hidden';
            requestAnimationFrame(() => modal.classList.add('is-open'));
            $('.pm-dialog', modal).scrollTop = 0;
            $('.pm-close', modal).focus();
            setUrl(slug);
            return true;
        };
        const closeProject = () => {
            if (modal.hidden) return;
            modal.classList.remove('is-open');
            document.body.style.overflow = '';
            setUrl(null);
            setTimeout(() => { modal.hidden = true; content.innerHTML = ''; }, 300);
            if (lastFocus && document.contains(lastFocus)) lastFocus.focus({ preventScroll: true });
        };
        document.addEventListener('click', (e) => {
            const link = e.target.closest('.project-card a');
            if (link && !e.target.closest('[data-gallery]')) {
                const card = link.closest('[data-project]');
                if (card && openProject(card.dataset.project)) e.preventDefault();
                return;
            }
            if (e.target.closest('[data-pm-close]')) {
                const anchor = e.target.closest('a[href^="#"]');
                if (!anchor) e.preventDefault();
                closeProject();
            }
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !modal.hidden && $('#lightbox').hidden) closeProject();
            if (e.key === 'Tab' && !modal.hidden) {
                // keep keyboard focus inside the pop-up
                const f = $$('a[href], button:not([disabled]), input, [tabindex]:not([tabindex="-1"])', modal).filter((el) => el.offsetParent !== null);
                if (!f.length) return;
                if (e.shiftKey && document.activeElement === f[0]) { e.preventDefault(); f[f.length - 1].focus(); }
                else if (!e.shiftKey && document.activeElement === f[f.length - 1]) { e.preventDefault(); f[0].focus(); }
            }
        });
        const initialProject = new URLSearchParams(window.location.search).get('project');
        if (initialProject) openProject(initialProject);
    }

    /* ---------- "Get a quote" links pick the service in the contact form ---------- */
    document.addEventListener('click', (e) => {
        const link = e.target.closest('[data-service]');
        if (!link) return;
        const select = $('#cf-service');
        if (select) select.value = link.dataset.service;
    });

    /* ---------- Highlight the menu item of the section in view ---------- */
    const navLinks = $$('.main-nav a[data-section]');
    const spySections = navLinks.map((a) => document.getElementById(a.dataset.section)).filter(Boolean);
    if (spySections.length && 'IntersectionObserver' in window) {
        const setActive = (id) => navLinks.forEach((a) => {
            const on = a.dataset.section === id;
            a.classList.toggle('active', on);
            if (on) a.setAttribute('aria-current', 'true'); else a.removeAttribute('aria-current');
        });
        const spy = new IntersectionObserver((entries) => {
            entries.forEach((entry) => { if (entry.isIntersecting) setActive(entry.target.id); });
        }, { rootMargin: '-45% 0px -50% 0px' });
        spySections.forEach((sec) => spy.observe(sec));
    }

    /* ---------- Static index.html: new random tilt/size/position for the illustrations on every visit ---------- */
    if (document.documentElement.hasAttribute('data-static')) {
        const rnd = (min, max) => min + Math.random() * (max - min);
        $$('.scatter-item').forEach((img) => {
            const y = parseFloat(img.style.getPropertyValue('--y')) || 20;
            img.style.setProperty('--x', rnd(0.4, 3).toFixed(1) + '%');
            img.style.setProperty('--y', Math.min(86, Math.max(4, y + rnd(-6, 6))).toFixed(1) + '%');
            img.style.setProperty('--r', ((Math.random() < 0.5 ? -1 : 1) * rnd(6, 24)).toFixed(0) + 'deg');
            img.style.setProperty('--s', rnd(62, 98).toFixed(0) + 'px');
        });
    }

    /* ---------- Contact form validation & AJAX submit ---------- */
    const form = $('#contactForm');
    if (form) {
        const alertBox = $('.form-alert', form);
        const submit = $('button[type=submit]', form);
        const rules = {
            name: (v) => v.length < 2 ? 'Please enter your full name.' : v.length > 120 ? 'Name is too long.' : '',
            email: (v) => !v ? 'Please enter your e-mail address.' : !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v) ? 'Please enter a valid e-mail address.' : '',
            phone: (v) => !v ? 'Please enter your phone number.' : (!/^[+()\d\s.-]+$/.test(v) || v.replace(/\D/g, '').length < 7 || v.replace(/\D/g, '').length > 15) ? 'Please enter a valid phone number.' : '',
            message: (v) => v.length < 10 ? 'Please tell us a little more (at least 10 characters).' : v.length > 3000 ? 'Message is too long (max 3000 characters).' : '',
        };
        const validateField = (input) => {
            const rule = rules[input.name];
            if (!rule) return true;
            const msg = rule(input.value.trim());
            const field = input.closest('.field');
            field.classList.toggle('is-invalid', !!msg);
            field.classList.toggle('is-valid', !msg);
            const err = $('.field-error', field);
            if (err) err.textContent = msg;
            input.setAttribute('aria-invalid', msg ? 'true' : 'false');
            return !msg;
        };
        $$('input, textarea', form).forEach((input) => {
            input.addEventListener('blur', () => { if (input.value.trim() !== '') validateField(input); });
            input.addEventListener('input', () => { if (input.closest('.field.is-invalid')) validateField(input); });
        });
        const showAlert = (type, html) => {
            alertBox.className = 'form-alert ' + type;
            alertBox.innerHTML = html;
            alertBox.hidden = false;
            alertBox.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'center' });
        };

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const inputs = $$('input[name], textarea[name]', form).filter((i) => rules[i.name]);
            const results = inputs.map(validateField);
            if (results.includes(false)) {
                const first = $('.field.is-invalid input, .field.is-invalid textarea', form);
                if (first) first.focus();
                return;
            }
            // Static index.html (no PHP): open the visitor's e-mail app with the message filled in.
            if (form.dataset.mailto) {
                const v = (n) => (form.elements[n] ? form.elements[n].value.trim() : '');
                const body = 'Name: ' + v('name') + '\nE-mail: ' + v('email') + '\nPhone: ' + v('phone') +
                    '\nService: ' + (v('service') || '-') + '\n\n' + v('message');
                window.location.href = 'mailto:' + form.dataset.mailto +
                    '?subject=' + encodeURIComponent('Quote request from ' + v('name')) +
                    '&body=' + encodeURIComponent(body);
                showAlert('success', 'Your e-mail app has opened with your message. Please press <strong>Send</strong> there, or chat with us on WhatsApp.');
                return;
            }
            const label = submit.innerHTML;
            submit.disabled = true;
            submit.innerHTML = '<span class="spinner"></span> Sending…';
            try {
                const res = await fetch(form.action, {
                    method: 'POST',
                    body: new FormData(form),
                    headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
                    credentials: 'same-origin',
                });
                const data = await res.json().catch(() => ({}));
                if (res.ok && data.ok) {
                    form.reset();
                    $$('.field', form).forEach((f) => f.classList.remove('is-valid', 'is-invalid'));
                    showAlert('success', data.message);
                } else {
                    if (data.errors) {
                        Object.entries(data.errors).forEach(([name, msg]) => {
                            const input = form.elements[name];
                            if (!input) return;
                            const field = input.closest('.field');
                            field.classList.add('is-invalid');
                            $('.field-error', field).textContent = msg;
                        });
                    }
                    showAlert('error', data.message || 'Sorry, something went wrong. Please try again or call us.');
                }
            } catch (err) {
                showAlert('error', 'We could not reach the server. Please check your connection and try again.');
            } finally {
                submit.disabled = false;
                submit.innerHTML = label;
            }
        });
    }
})();
