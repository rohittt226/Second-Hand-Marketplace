/* =====================================================================
   ReMarket - client-side behaviour
   Navigation, toasts, form validation, filters, image preview, etc.
   ===================================================================== */
document.addEventListener('DOMContentLoaded', function () {
    'use strict';

    /* ------------------------------------------------------------------
     * 1. Responsive navigation menu
     * ---------------------------------------------------------------- */
    var navToggle = document.getElementById('navToggle');
    var mainNav = document.getElementById('mainNav');
    if (navToggle && mainNav) {
        navToggle.addEventListener('click', function () {
            var open = mainNav.classList.toggle('open');
            navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            navToggle.innerHTML = open ? '<i class="fa-solid fa-xmark"></i>' : '<i class="fa-solid fa-bars"></i>';
        });
        document.addEventListener('click', function (e) {
            if (mainNav.classList.contains('open') && !mainNav.contains(e.target) && !navToggle.contains(e.target)) {
                navToggle.click();
            }
        });
    }

    /* ------------------------------------------------------------------
     * 2. Toast notifications (auto dismiss + close button)
     * ---------------------------------------------------------------- */
    function dismissToast(toast) {
        toast.classList.add('is-hiding');
        setTimeout(function () { toast.remove(); }, 320);
    }
    document.querySelectorAll('.toast').forEach(function (toast) {
        var timer = setTimeout(function () { dismissToast(toast); }, 6000);
        toast.querySelector('.toast-close').addEventListener('click', function () {
            clearTimeout(timer);
            dismissToast(toast);
        });
    });

    /** Show a toast from JavaScript. */
    window.showToast = function (message, type) {
        var stack = document.getElementById('toastStack');
        if (!stack) { return; }
        type = type || 'info';
        var icons = { success: 'fa-circle-check', error: 'fa-circle-exclamation', warning: 'fa-triangle-exclamation', info: 'fa-circle-info' };
        var el = document.createElement('div');
        el.className = 'toast toast-' + type;
        el.setAttribute('role', 'alert');
        el.innerHTML = '<i class="fa-solid ' + (icons[type] || icons.info) + '"></i><span></span>' +
            '<button type="button" class="toast-close" aria-label="Dismiss">&times;</button>';
        el.querySelector('span').textContent = message;
        el.querySelector('.toast-close').addEventListener('click', function () { dismissToast(el); });
        stack.appendChild(el);
        setTimeout(function () { dismissToast(el); }, 5000);
    };

    /* ------------------------------------------------------------------
     * 3. Form validation
     *    Add data-validate to a <form>, and data-rules="required|email|..."
     *    to each field. Supported rules:
     *    required, email, mobile, password, price, minlen:N, maxlen:N,
     *    match:#selector, image
     * ---------------------------------------------------------------- */
    var validators = {
        required: function (v, el) {
            if (el.type === 'file') { return true; }
            return v.trim() !== '' || 'This field is required.';
        },
        email: function (v) {
            return v === '' || /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v.trim()) || 'Enter a valid email address.';
        },
        mobile: function (v) {
            var clean = v.replace(/[\s\-()]/g, '').replace(/^(\+91|91|0)(?=\d{10}$)/, '');
            return v === '' || /^[6-9]\d{9}$/.test(clean) || 'Enter a valid 10-digit mobile number.';
        },
        password: function (v) {
            return v === '' || (v.length >= 8 && v.length <= 72 && /[A-Za-z]/.test(v) && /\d/.test(v)) ||
                'Use 8+ characters with at least one letter and one number.';
        },
        price: function (v) {
            if (v === '') { return true; }
            var n = Number(v);
            return (!isNaN(n) && n > 0 && n <= 99999999) || 'Enter a valid price greater than 0.';
        },
        minlen: function (v, el, arg) {
            return v.trim() === '' || v.trim().length >= Number(arg) || 'Please enter at least ' + arg + ' characters.';
        },
        maxlen: function (v, el, arg) {
            return v.trim().length <= Number(arg) || 'Please keep it under ' + arg + ' characters.';
        },
        match: function (v, el, arg) {
            var other = document.querySelector(arg);
            return !other || v === other.value || 'Passwords do not match.';
        },
        image: function (v, el) {
            if (!el.files || !el.files.length) { return true; }
            var f = el.files[0];
            if (['image/jpeg', 'image/png', 'image/gif', 'image/webp'].indexOf(f.type) === -1) {
                return 'Only JPG, PNG, GIF or WEBP images are allowed.';
            }
            return f.size <= 5 * 1024 * 1024 || 'Image must be 5 MB or smaller.';
        }
    };

    function errorBoxFor(field) {
        var group = field.closest('.form-group') || field.parentNode;
        var box = group.querySelector('.field-error:not(.server)');
        if (!box) {
            box = document.createElement('div');
            box.className = 'field-error';
            group.appendChild(box);
        }
        return box;
    }

    function setFieldState(field, message) {
        var group = field.closest('.form-group') || field.parentNode;
        var serverErr = group.querySelector('.field-error.server');
        var box = errorBoxFor(field);
        if (message) {
            field.classList.add('is-invalid');
            field.setAttribute('aria-invalid', 'true');
            box.textContent = message;
            box.classList.add('show');
            if (serverErr) { serverErr.style.display = 'none'; }
        } else {
            field.classList.remove('is-invalid');
            field.removeAttribute('aria-invalid');
            box.classList.remove('show');
            box.textContent = '';
            if (serverErr) { serverErr.style.display = 'none'; }
        }
    }

    function validateField(field) {
        var rules = (field.getAttribute('data-rules') || '').split('|').filter(Boolean);
        var value = field.type === 'file' ? '' : (field.value || '');
        var radioGroup = null;

        if (field.type === 'radio') {
            radioGroup = field.form.querySelectorAll('input[type=radio][name="' + field.name + '"]');
            var checked = false;
            radioGroup.forEach(function (r) { if (r.checked) { checked = true; } });
            var wrap = field.closest('.radio-cards');
            if (rules.indexOf('required') !== -1 && !checked) {
                if (wrap) { wrap.classList.add('is-invalid'); }
                showGroupError(wrap, 'Please select an option.');
                return false;
            }
            if (wrap) { wrap.classList.remove('is-invalid'); }
            showGroupError(wrap, '');
            return true;
        }

        for (var i = 0; i < rules.length; i++) {
            var parts = rules[i].split(':');
            var name = parts.shift();
            var arg = parts.join(':');
            var fn = validators[name];
            if (!fn) { continue; }
            var result = fn(value, field, arg);
            if (result !== true) {
                setFieldState(field, result);
                return false;
            }
        }
        setFieldState(field, '');
        return true;
    }

    function showGroupError(wrap, message) {
        if (!wrap) { return; }
        var group = wrap.closest('.form-group') || wrap.parentNode;
        var box = group.querySelector('.field-error:not(.server)');
        if (!box) {
            box = document.createElement('div');
            box.className = 'field-error';
            group.appendChild(box);
        }
        var serverErr = group.querySelector('.field-error.server');
        if (serverErr) { serverErr.style.display = 'none'; }
        box.textContent = message;
        box.classList.toggle('show', !!message);
    }

    document.querySelectorAll('form[data-validate]').forEach(function (form) {
        form.setAttribute('novalidate', 'novalidate');
        var fields = form.querySelectorAll('[data-rules]');

        fields.forEach(function (field) {
            var evt = (field.tagName === 'SELECT' || field.type === 'file' || field.type === 'radio') ? 'change' : 'blur';
            field.addEventListener(evt, function () { validateField(field); });
            if (field.type !== 'file' && field.type !== 'radio') {
                field.addEventListener('input', function () {
                    if (field.classList.contains('is-invalid')) { validateField(field); }
                    // keep confirm-password in sync
                    if (field.id === 'password') {
                        var c = form.querySelector('#confirm_password');
                        if (c && c.value) { validateField(c); }
                    }
                });
            }
        });

        form.addEventListener('submit', function (e) {
            var firstBad = null;
            var seenRadios = {};
            fields.forEach(function (field) {
                if (field.type === 'radio') {
                    if (seenRadios[field.name]) { return; }
                    seenRadios[field.name] = true;
                }
                if (!validateField(field) && !firstBad) { firstBad = field; }
            });
            if (firstBad) {
                e.preventDefault();
                firstBad.scrollIntoView({ behavior: 'smooth', block: 'center' });
                if (firstBad.focus) { firstBad.focus({ preventScroll: true }); }
                window.showToast('Please fix the highlighted fields.', 'error');
                return;
            }
            var btn = form.querySelector('button[type=submit].js-loading');
            if (btn) {
                btn.classList.add('is-loading');
                btn.setAttribute('aria-busy', 'true');
                setTimeout(function () { btn.disabled = true; }, 0);
            }
        });
    });

    /* ------------------------------------------------------------------
     * 4. Show / hide password
     * ---------------------------------------------------------------- */
    document.querySelectorAll('.toggle-pass').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = btn.parentNode.querySelector('input');
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.innerHTML = show ? '<i class="fa-regular fa-eye-slash"></i>' : '<i class="fa-regular fa-eye"></i>';
            btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        });
    });

    /* ------------------------------------------------------------------
     * 5. Confirm before destructive actions (e.g. delete an ad)
     * ---------------------------------------------------------------- */
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (!window.confirm(form.getAttribute('data-confirm'))) { e.preventDefault(); }
        });
    });

    /* ------------------------------------------------------------------
     * 6. Image upload: preview + drag highlight
     * ---------------------------------------------------------------- */
    var fileInput = document.getElementById('image');
    var preview = document.getElementById('imagePreview');
    if (fileInput && preview) {
        var dropzone = fileInput.closest('.dropzone');
        fileInput.addEventListener('change', function () {
            var file = fileInput.files && fileInput.files[0];
            var img = preview.querySelector('img');
            if (file && /^image\//.test(file.type)) {
                var reader = new FileReader();
                reader.onload = function (ev) { img.src = ev.target.result; preview.classList.add('show'); };
                reader.readAsDataURL(file);
            } else {
                img.removeAttribute('src');
                preview.classList.remove('show');
            }
        });
        if (dropzone) {
            ['dragenter', 'dragover'].forEach(function (n) {
                dropzone.addEventListener(n, function () { dropzone.classList.add('is-drag'); });
            });
            ['dragleave', 'drop'].forEach(function (n) {
                dropzone.addEventListener(n, function () { dropzone.classList.remove('is-drag'); });
            });
        }
    }

    /* ------------------------------------------------------------------
     * 7. Character counters on textareas
     * ---------------------------------------------------------------- */
    document.querySelectorAll('textarea[data-counter]').forEach(function (ta) {
        var max = Number(ta.getAttribute('data-counter'));
        var counter = document.createElement('div');
        counter.className = 'char-count';
        ta.parentNode.insertBefore(counter, ta.nextSibling);
        function update() { counter.textContent = ta.value.length + ' / ' + max; }
        ta.addEventListener('input', update);
        update();
    });

    /* ------------------------------------------------------------------
     * 8. Listings: auto-submit filters, price range check, view toggle
     * ---------------------------------------------------------------- */
    var filterForm = document.getElementById('filterForm');
    if (filterForm) {
        filterForm.querySelectorAll('select').forEach(function (s) {
            s.addEventListener('change', function () { filterForm.submit(); });
        });
        // selects outside the form that belong to it (sort dropdown)
        document.querySelectorAll('select[form="filterForm"]').forEach(function (s) {
            s.addEventListener('change', function () { filterForm.submit(); });
        });
        filterForm.addEventListener('submit', function (e) {
            var min = filterForm.querySelector('[name=min]');
            var max = filterForm.querySelector('[name=max]');
            if (min && max && min.value !== '' && max.value !== '' && Number(min.value) > Number(max.value)) {
                e.preventDefault();
                window.showToast('Minimum price cannot be greater than maximum price.', 'error');
                max.focus();
            }
        });
    }

    var filterToggle = document.getElementById('filterToggle');
    var filters = document.getElementById('filters');
    if (filterToggle && filters) {
        filterToggle.addEventListener('click', function () { filters.classList.toggle('open'); });
    }

    var grid = document.getElementById('adGrid');
    var viewBtns = document.querySelectorAll('.view-toggle button');
    if (grid && viewBtns.length) {
        function setView(mode) {
            grid.classList.toggle('is-list', mode === 'list');
            viewBtns.forEach(function (b) { b.classList.toggle('active', b.getAttribute('data-view') === mode); });
            try { localStorage.setItem('remarket_view', mode); } catch (err) { /* storage unavailable */ }
        }
        viewBtns.forEach(function (b) {
            b.addEventListener('click', function () { setView(b.getAttribute('data-view')); });
        });
        var saved = null;
        try { saved = localStorage.getItem('remarket_view'); } catch (err) { /* ignore */ }
        if (saved === 'list') { setView('list'); }
    }

    /* ------------------------------------------------------------------
     * 9. Reveal seller contact number (ad details page)
     * ---------------------------------------------------------------- */
    var revealBtn = document.getElementById('revealContact');
    if (revealBtn) {
        revealBtn.addEventListener('click', function () {
            var target = document.getElementById('contactNumber');
            if (!target) { return; }
            target.innerHTML = '<a href="tel:' + target.getAttribute('data-number') + '">' + target.getAttribute('data-number') + '</a>';
            revealBtn.style.display = 'none';
            var callBtn = document.getElementById('callSeller');
            if (callBtn) { callBtn.style.display = 'inline-flex'; }
        });
    }

    /* ------------------------------------------------------------------
     * 10. Chat: scroll to latest message, auto-grow reply box
     * ---------------------------------------------------------------- */
    var chat = document.getElementById('chatBody');
    if (chat) { chat.scrollTop = chat.scrollHeight; }
    var chatText = document.querySelector('.chat-form textarea');
    if (chatText) {
        chatText.addEventListener('input', function () {
            chatText.style.height = 'auto';
            chatText.style.height = Math.min(chatText.scrollHeight, 160) + 'px';
        });
    }

    /* ------------------------------------------------------------------
     * 10b. Product photos: swap in a placeholder if an image fails to load
     * ---------------------------------------------------------------- */
    function imageFallback(img) {
        if (!img || img.getAttribute('data-failed')) { return; }
        img.setAttribute('data-failed', '1');
        var ph = document.createElement('div');
        ph.className = 'ph ' + (img.className || '');
        ph.style.setProperty('--h', img.getAttribute('data-fallback-hue') || '170');
        ph.setAttribute('role', 'img');
        ph.setAttribute('aria-label', img.getAttribute('alt') || 'Photo unavailable');
        ph.innerHTML = '<i class="fa-solid ' + (img.getAttribute('data-fallback-icon') || 'fa-image') + '"></i>';
        if (img.parentNode) { img.parentNode.replaceChild(ph, img); }
    }
    // "error" does not bubble, so listen in the capture phase for every image on the page
    document.addEventListener('error', function (e) {
        if (e.target && e.target.tagName === 'IMG' && e.target.hasAttribute('data-fallback-icon')) { imageFallback(e.target); }
    }, true);
    // images that already failed before this script ran
    document.querySelectorAll('img[data-fallback-icon]').forEach(function (img) {
        if (img.complete && img.naturalWidth === 0 && img.getAttribute('src')) { imageFallback(img); }
    });

    /* ------------------------------------------------------------------
     * 10c. Favourites (heart buttons) - kept in this browser only
     * ---------------------------------------------------------------- */
    function readFavs() {
        try {
            var list = JSON.parse(localStorage.getItem('remarket_favs') || '[]');
            return Array.isArray(list) ? list.map(String) : [];
        } catch (err) { return []; }
    }
    function writeFavs(list) {
        try { localStorage.setItem('remarket_favs', JSON.stringify(list)); return true; } catch (err) { return false; }
    }
    function paintFav(btn, on) {
        btn.classList.toggle('is-fav', on);
        btn.setAttribute('aria-pressed', on ? 'true' : 'false');
        btn.setAttribute('title', on ? 'Remove from favourites' : 'Save to favourites');
        var icon = btn.querySelector('i');
        if (icon) { icon.className = on ? 'fa-solid fa-heart' : 'fa-regular fa-heart'; }
    }
    var favs = readFavs();
    document.querySelectorAll('.fav-btn[data-fav-id]').forEach(function (btn) {
        paintFav(btn, favs.indexOf(btn.getAttribute('data-fav-id')) !== -1);
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            var id = btn.getAttribute('data-fav-id');
            var list = readFavs();
            var idx = list.indexOf(id);
            if (idx === -1) { list.push(id); } else { list.splice(idx, 1); }
            if (!writeFavs(list)) { window.showToast('Could not save favourites in this browser.', 'warning'); return; }
            document.querySelectorAll('.fav-btn[data-fav-id="' + id + '"]').forEach(function (b) {
                paintFav(b, idx === -1);
            });
            btn.classList.remove('pop'); void btn.offsetWidth; btn.classList.add('pop');
            window.showToast(idx === -1 ? 'Saved to your favourites.' : 'Removed from favourites.', 'success');
        });
    });

    /* ------------------------------------------------------------------
     * 11. Scroll reveal animation
     * ---------------------------------------------------------------- */
    var revealEls = document.querySelectorAll('.reveal');
    if ('IntersectionObserver' in window && revealEls.length) {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (en) {
                if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); }
            });
        }, { threshold: 0.12 });
        revealEls.forEach(function (el) { io.observe(el); });
    } else {
        revealEls.forEach(function (el) { el.classList.add('in'); });
    }
});
