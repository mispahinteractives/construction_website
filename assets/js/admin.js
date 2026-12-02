/* ==========================================================================
   CRR Enterprises — admin dashboard interactions
   ========================================================================== */
(function () {
    'use strict';
    const $ = (s, c = document) => c.querySelector(s);
    const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));

    /* ---------- Sidebar (mobile) ---------- */
    $$('[data-sidebar-toggle]').forEach((b) => b.addEventListener('click', () => document.body.classList.toggle('sidebar-open')));
    $$('[data-sidebar-close]').forEach((b) => b.addEventListener('click', () => document.body.classList.remove('sidebar-open')));

    /* ---------- Auto-hide success alerts ---------- */
    $$('.alert-success[data-dismissible]').forEach((a) => setTimeout(() => {
        a.style.transition = 'opacity .4s, transform .4s';
        a.style.opacity = '0';
        a.style.transform = 'translateY(-6px)';
        setTimeout(() => a.remove(), 400);
    }, 5000));

    /* ---------- Auto-submit filters ---------- */
    $$('[data-autosubmit]').forEach((el) => el.addEventListener('change', () => el.form.submit()));

    /* ---------- Password visibility ---------- */
    $$('[data-password-toggle]').forEach((btn) => btn.addEventListener('click', () => {
        const input = btn.parentElement.querySelector('input');
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    }));

    /* ---------- Confirm dialog ---------- */
    const modal = $('#confirmModal');
    function confirmDialog(message) {
        if (!modal) return Promise.resolve(window.confirm(message));
        return new Promise((resolve) => {
            $('[data-confirm-text]', modal).textContent = message;
            modal.hidden = false;
            const ok = $('[data-confirm-ok]', modal);
            const cancel = $('[data-confirm-cancel]', modal);
            ok.focus();
            const done = (result) => {
                modal.hidden = true;
                ok.removeEventListener('click', onOk);
                cancel.removeEventListener('click', onCancel);
                document.removeEventListener('keydown', onKey);
                resolve(result);
            };
            const onOk = () => done(true);
            const onCancel = () => done(false);
            const onKey = (e) => { if (e.key === 'Escape') done(false); };
            ok.addEventListener('click', onOk);
            cancel.addEventListener('click', onCancel);
            document.addEventListener('keydown', onKey);
        });
    }
    // Forms that always need confirmation
    $$('form[data-confirm]').forEach((form) => form.addEventListener('submit', async (e) => {
        if (form.dataset.confirmed) return;
        e.preventDefault();
        if (await confirmDialog(form.dataset.confirm)) {
            form.dataset.confirmed = '1';
            form.requestSubmit ? form.requestSubmit() : form.submit();
        }
    }));
    // Individual buttons that need confirmation (button may target another form via form="")
    $$('[data-confirm-button]').forEach((btn) => btn.addEventListener('click', async (e) => {
        if (btn.dataset.confirmed) { delete btn.dataset.confirmed; return; }
        e.preventDefault();
        if (await confirmDialog(btn.dataset.confirmButton)) {
            btn.dataset.confirmed = '1';
            btn.click();
        }
    }));

    /* ---------- New category ---------- */
    $$('[data-new-category]').forEach((select) => {
        const input = select.parentElement.querySelector('.new-category-input');
        const sync = () => {
            const isNew = select.value === '__new';
            input.hidden = !isNew;
            input.required = isNew;
            if (isNew) input.focus(); else input.value = '';
        };
        select.addEventListener('change', sync);
    });

    /* ---------- Character counters ---------- */
    $$('textarea[data-counter][maxlength]').forEach((ta) => {
        const hint = document.createElement('div');
        hint.className = 'counter-hint';
        ta.insertAdjacentElement('afterend', hint);
        const update = () => { hint.textContent = ta.value.length + ' / ' + ta.maxLength; };
        ta.addEventListener('input', update);
        update();
    });

    /* ---------- Basic client-side validation ---------- */
    $$('form[data-validate]').forEach((form) => form.addEventListener('submit', (e) => {
        let firstInvalid = null;
        $$('input[required], select[required], textarea[required]', form).forEach((input) => {
            if (input.type === 'file' || input.hidden || input.disabled) return;
            const field = input.closest('.field');
            let msg = '';
            const v = input.value.trim();
            if (!v) msg = 'This field is required.';
            else if (input.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v)) msg = 'Please enter a valid e-mail address.';
            else if (input.minLength > 0 && v.length < input.minLength) msg = 'Must be at least ' + input.minLength + ' characters.';
            if (!field) return;
            let err = field.querySelector('.field-error');
            if (msg) {
                if (!err) { err = document.createElement('span'); err.className = 'field-error'; field.appendChild(err); }
                err.textContent = msg;
                field.classList.add('is-invalid');
                firstInvalid = firstInvalid || input;
            } else {
                field.classList.remove('is-invalid');
                if (err) err.textContent = '';
            }
        });
        const fileReq = $('input[type=file][required]', form);
        if (fileReq && !fileReq.files.length) {
            e.preventDefault();
            alertInline(fileReq.closest('.dropzone'), 'Please choose at least one image.');
            return;
        }
        if (firstInvalid) {
            e.preventDefault();
            firstInvalid.focus();
            return;
        }
        if (form.dataset.busy === '1') { e.preventDefault(); return; }
        const submit = e.submitter && e.submitter.dataset.submitLabel ? e.submitter : $('[data-submit-label]', form);
        if (submit && !e.defaultPrevented) {
            setTimeout(() => {
                submit.disabled = true;
                submit.textContent = submit.dataset.submitLabel;
            }, 0);
        }
    }));
    function alertInline(container, msg) {
        if (!container) return;
        let s = $('.dropzone-status', container);
        if (!s) { s = document.createElement('div'); s.className = 'dropzone-status'; container.appendChild(s); }
        s.textContent = msg;
        s.style.color = '#d64545';
    }

    /* ---------- Drop zones with previews and in-browser downscaling ---------- */
    const MAX_DIMENSION = 2400;          // pixels; server resizes further
    const RESIZE_ABOVE_BYTES = 1.5e6;    // only touch files larger than this or larger than MAX_DIMENSION
    const MAX_FILES = 20;                // PHP max_file_uploads default

    async function downscale(file) {
        if (!/^image\/(jpeg|png|webp)$/.test(file.type)) return file;
        let bitmap;
        try {
            bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
        } catch (err) {
            return file;
        }
        const scale = Math.min(1, MAX_DIMENSION / Math.max(bitmap.width, bitmap.height));
        if (scale === 1 && file.size <= RESIZE_ABOVE_BYTES) { bitmap.close && bitmap.close(); return file; }
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(bitmap.width * scale);
        canvas.height = Math.round(bitmap.height * scale);
        const ctx = canvas.getContext('2d');
        ctx.fillStyle = '#fff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        bitmap.close && bitmap.close();
        const blob = await new Promise((r) => canvas.toBlob(r, 'image/jpeg', 0.9));
        if (!blob || blob.size >= file.size) return file;
        return new File([blob], file.name.replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg', lastModified: Date.now() });
    }

    $$('[data-dropzone]').forEach((zone) => {
        const input = $('input[type=file]', zone);
        const previews = $('.dropzone-previews', zone);
        const form = input.form;
        let files = [];
        const canAssign = typeof DataTransfer !== 'undefined';

        function sync() {
            if (canAssign) {
                const dt = new DataTransfer();
                files.forEach((f) => dt.items.add(f));
                input.files = dt.files;
            }
            render();
        }
        function render() {
            previews.innerHTML = '';
            files.forEach((f, i) => {
                const fig = document.createElement('figure');
                const img = document.createElement('img');
                img.alt = '';
                img.src = URL.createObjectURL(f);
                img.onload = () => URL.revokeObjectURL(img.src);
                const cap = document.createElement('figcaption');
                cap.textContent = f.name;
                fig.append(img, cap);
                if (canAssign) {
                    const rm = document.createElement('button');
                    rm.type = 'button';
                    rm.className = 'remove';
                    rm.setAttribute('aria-label', 'Remove ' + f.name);
                    rm.textContent = '×';
                    rm.addEventListener('click', () => { files.splice(i, 1); sync(); status(''); });
                    fig.appendChild(rm);
                }
                previews.appendChild(fig);
            });
            const current = $('.current-image', zone);
            if (current) current.style.display = files.length ? 'none' : '';
        }
        function status(msg, isError) {
            let s = $('.dropzone-status', zone);
            if (!s) { s = document.createElement('div'); s.className = 'dropzone-status'; zone.appendChild(s); }
            s.textContent = msg;
            s.style.color = isError ? '#d64545' : '';
        }
        async function add(list) {
            const incoming = Array.from(list).filter((f) => f.type.startsWith('image/'));
            if (!incoming.length) { status('Please choose image files (JPG, PNG, GIF).', true); return; }
            const single = !input.multiple;
            if (single) files = [];
            if (form) form.dataset.busy = '1';
            status('Optimizing ' + incoming.length + ' image' + (incoming.length > 1 ? 's' : '') + '…');
            for (const f of incoming) {
                files.push(canAssign ? await downscale(f) : f);
                if (single) break;
            }
            let warn = '';
            if (files.length > MAX_FILES) {
                files = files.slice(0, MAX_FILES);
                warn = 'Only the first ' + MAX_FILES + ' images will be uploaded at once. Upload the rest afterwards.';
            }
            if (form) form.dataset.busy = '';
            sync();
            const total = files.reduce((s, f) => s + f.size, 0);
            status(warn || (files.length + ' image' + (files.length !== 1 ? 's' : '') + ' ready · ' + (total / 1048576).toFixed(1) + ' MB'), !!warn);
        }

        input.addEventListener('change', () => {
            if (!canAssign) { files = Array.from(input.files); render(); return; }
            const chosen = Array.from(input.files);
            // Selecting via the dialog replaces input.files, so merge with what we already have.
            const prior = files.slice();
            files = input.multiple ? prior : [];
            add(chosen);
        });
        ['dragenter', 'dragover'].forEach((ev) => zone.addEventListener(ev, (e) => { e.preventDefault(); zone.classList.add('is-over'); }));
        ['dragleave', 'drop'].forEach((ev) => zone.addEventListener(ev, (e) => { e.preventDefault(); zone.classList.remove('is-over'); }));
        zone.addEventListener('drop', (e) => { if (e.dataTransfer && e.dataTransfer.files.length) add(e.dataTransfer.files); });
    });

    /* ---------- Drag-to-reorder (image cards and table rows) ---------- */
    function sortable(container, itemSelector, onChange) {
        let dragging = null;
        container.addEventListener('dragstart', (e) => {
            const item = e.target.closest(itemSelector);
            if (!item || ['INPUT', 'SELECT', 'TEXTAREA'].includes(document.activeElement.tagName) && item.contains(document.activeElement)) return;
            dragging = item;
            item.classList.add('is-dragging');
            e.dataTransfer.effectAllowed = 'move';
            e.dataTransfer.setData('text/plain', '');
        });
        container.addEventListener('dragover', (e) => {
            if (!dragging) return;
            e.preventDefault();
            const target = e.target.closest(itemSelector);
            if (!target || target === dragging) return;
            const rect = target.getBoundingClientRect();
            const horizontal = getComputedStyle(container).display === 'grid';
            const after = horizontal ? (e.clientX - rect.left) > rect.width / 2 : (e.clientY - rect.top) > rect.height / 2;
            target.parentNode.insertBefore(dragging, after ? target.nextSibling : target);
        });
        container.addEventListener('dragend', () => {
            if (!dragging) return;
            dragging.classList.remove('is-dragging');
            dragging = null;
            $$(itemSelector, container).forEach((el, i) => {
                const input = $('[data-sort-input]', el);
                if (input) input.value = i + 1;
            });
            onChange && onChange();
        });
    }
    $$('[data-sortable]').forEach((grid) => sortable(grid, '.image-item'));
    $$('[data-sortable-rows]').forEach((tbody) => sortable(tbody, 'tr', () => {
        const save = $('[data-reorder-save]');
        if (save) save.hidden = false;
    }));

    /* ---------- Mark images for deletion / selection ---------- */
    $$('.delete-check input').forEach((cb) => cb.addEventListener('change', () => cb.closest('.image-item').classList.toggle('has-delete', cb.checked)));
    $$('.select-check input').forEach((cb) => cb.addEventListener('change', () => cb.closest('.image-item').classList.toggle('is-selected', cb.checked)));
    $$('[data-select-all]').forEach((all) => all.addEventListener('change', () => {
        $$('input[type=checkbox][name="selected[]"], input[type=checkbox][name="ids[]"]', all.form).forEach((cb) => {
            cb.checked = all.checked;
            cb.dispatchEvent(new Event('change'));
        });
    }));
})();
