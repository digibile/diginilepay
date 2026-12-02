(function () {
    'use strict';

    // کپی متن یک فیلد
    document.addEventListener('click', function (e) {
        var b = e.target.closest ? e.target.closest('[data-copy]') : null;
        if (!b) { return; }
        var el = document.querySelector(b.getAttribute('data-copy'));
        if (!el) { return; }
        el.select();
        var done = function () { var t = b.querySelector('span'); if (t) { var old = t.textContent; t.textContent = 'کپی شد'; setTimeout(function () { t.textContent = old; }, 1500); } };
        if (navigator.clipboard && navigator.clipboard.writeText) { navigator.clipboard.writeText(el.value).then(done, function () { document.execCommand('copy'); done(); }); }
        else { document.execCommand('copy'); done(); }
    });

    // کپچا: دریافت تصویر جدید
    document.addEventListener('click', function (e) {
        var b = e.target.closest ? e.target.closest('[data-captcha-refresh]') : null;
        if (!b) { return; }
        var box = b.closest('.captcha');
        var img = box && box.querySelector('[data-captcha-img]');
        var inp = box && box.querySelector('.captcha__input');
        if (img) { img.src = img.getAttribute('data-captcha-src') + '&r=' + Math.random().toString(36).slice(2, 8); }
        if (inp) { inp.value = ''; inp.focus(); }
    });

    // چشمی رمز/کد: هر input[type=password] و input[data-eye] یک دکمه‌ی نمایش/پنهان می‌گیرد
    (function () {
        var ON = '<svg class="eye__on" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>';
        var OFF = '<svg class="eye__off" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3l18 18M10.6 5.2A10 10 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.2 4M6.5 6.6C3.7 8.4 2 12 2 12s3.6 7 10 7a9.6 9.6 0 0 0 4.2-1M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>';
        document.querySelectorAll('input[type="password"], input[data-eye]').forEach(function (inp) {
            if (inp.closest('.eye')) { return; }
            var w = document.createElement('span'); w.className = 'eye';
            inp.parentNode.insertBefore(w, inp); w.appendChild(inp);
            var b = document.createElement('button'); b.type = 'button'; b.className = 'eye__btn';
            b.setAttribute('aria-label', 'نمایش یا پنهان‌کردن'); b.setAttribute('title', 'نمایش / پنهان'); b.innerHTML = ON + OFF;
            w.appendChild(b);
            b.addEventListener('click', function () {
                var show = inp.getAttribute('type') === 'password';
                inp.setAttribute('type', show ? 'text' : 'password');
                w.classList.toggle('is-shown', show);
                inp.focus();
            });
        });
    })();

    // دکمه‌ی بازگشت: اگر از همین سایت آمده‌ایم یک گام به عقب، وگرنه لینک جایگزین (href)
    document.addEventListener('click', function (e) {
        var a = e.target.closest ? e.target.closest('[data-back]') : null;
        if (!a) { return; }
        var ref = document.referrer || '';
        if (window.history.length > 1 && ref.indexOf(location.origin) === 0 && ref !== location.href) {
            e.preventDefault();
            window.history.back();
        }
    });

    // شمارش معکوس «ارسال دوباره‌ی کد»؛ بدون JS لینک بلافاصله فعال است (محدودیت واقعی سمت سرور است)
    (function () {
        var a = document.querySelector('[data-countdown]');
        if (!a) { return; }
        var left = parseInt(a.getAttribute('data-countdown'), 10) || 0;
        var lab = a.querySelector('[data-countdown-label]');
        var fa = function (n) { return String(n); };
        if (left <= 0 || !lab) { return; }
        var t = setInterval(function () {
            left -= 1;
            if (left <= 0) { clearInterval(t); a.classList.remove('is-wait'); if (a.tagName === 'BUTTON') { a.disabled = false; lab.textContent = 'ارسال دوباره‌ی کد'; } else { lab.textContent = 'ارسال دوباره‌ی کد / تغییر شماره'; } return; }
            lab.textContent = 'ارسال دوباره تا ' + fa(left) + ' ثانیه';
        }, 1000);
    })();

    // نمایشگر قدرت رمز (فقط راهنما؛ اعتبارسنجی واقعی سمت سرور است)
    (function () {
        var inp = document.querySelector('input[data-strength]'); var bar = document.querySelector('[data-strength-bar]');
        if (!inp || !bar) { return; }
        var fill = bar.querySelector('i'); var txt = bar.querySelector('span');
        inp.addEventListener('input', function () {
            var v = inp.value; var sc = 0;
            if (v.length >= 10) { sc++; } if (/[A-Za-z]/.test(v) && /\d/.test(v)) { sc++; } if (/[A-Z]/.test(v) && /[a-z]/.test(v)) { sc++; } if (/[^A-Za-z0-9]/.test(v) || v.length >= 14) { sc++; }
            bar.hidden = v.length === 0; fill.style.width = (sc * 25) + '%'; bar.setAttribute('data-level', String(sc));
            txt.textContent = ['خیلی ضعیف', 'ضعیف', 'متوسط', 'خوب', 'قوی'][sc];
        });
    })();


    // تب‌های کلاینتی: <form data-tabs> با دکمه‌های [data-tab] و پنل‌های [data-pane]؛ بدون JS همه‌ی پنل‌ها دیده می‌شوند
    (function () {
        document.querySelectorAll('[data-tabs]').forEach(function (box) {
            var btns = box.querySelectorAll('[data-tab]');
            var panes = box.querySelectorAll('[data-pane]');
            function open(name) {
                btns.forEach(function (b) { b.classList.toggle('is-active', b.getAttribute('data-tab') === name); b.setAttribute('aria-selected', b.getAttribute('data-tab') === name ? 'true' : 'false'); });
                panes.forEach(function (p) { p.hidden = p.getAttribute('data-pane') !== name; });
            }
            btns.forEach(function (b) { b.addEventListener('click', function () {
                open(b.getAttribute('data-tab'));
                var ti = box.querySelector('[data-tab-input]');
                if (ti) { ti.value = b.getAttribute('data-tab'); }
            }); });
            box.addEventListener('invalid', function (e) {
                var pane = e.target.closest && e.target.closest('[data-pane]');
                if (pane) { open(pane.getAttribute('data-pane')); }
            }, true);
        });
    })();

    // نمایش شرطی فیلدها: [data-show-key][data-show-vals] فقط وقتی کنترل هم‌نام یکی از مقدارها را دارد دیده می‌شود
    (function () {
        document.querySelectorAll('[data-show-key]').forEach(function (el) {
            var form = el.closest('form') || document;
            var ctl = form.querySelector('[name="' + el.getAttribute('data-show-key') + '"]');
            if (!ctl) { return; }
            var vals = el.getAttribute('data-show-vals').split(',');
            function upd() {
                var v = ctl.type === 'checkbox' ? (ctl.checked ? '1' : '0') : ctl.value;
                el.hidden = vals.indexOf(v) === -1;
            }
            ctl.addEventListener('change', upd);
            upd();
        });
    })();

    // دکمه‌های یکدست: رنگ بر اساس برچسب؛ در پنل مدیریت همه‌ی دکمه‌های غیراصلی گرد و آیکون‌دار می‌شوند (برچسب = tooltip)
    (function () {
        var D = document;
        var SV = function (d) { return '<svg class="icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + d + '</svg>'; };
        var ICO = {
            ok: SV('<path d="M5 12.5l4.5 4.5L19 7.5"/>'), edit: SV('<path d="M4 20h4L19 9l-4-4L4 16v4z"/><path d="M13.5 6.5l4 4"/>'),
            view: SV('<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>'),
            print: SV('<path d="M7 9V4h10v5M7 17H5a1 1 0 0 1-1-1v-6a1 1 0 0 1 1-1h14a1 1 0 0 1 1 1v6a1 1 0 0 1-1 1h-2"/><rect x="7" y="14" width="10" height="6" rx="1"/>'),
            bad: SV('<path d="M6 6l12 12M18 6L6 18"/>'), warn: SV('<path d="M12 4l9 16H3z"/><path d="M12 10v4M12 17.5v.1"/>')
        };
        var TONES = [
            ['bad', /حذف|^رد|ابطال|لغو|مسدود|فسخ|بستن|خروج/],
            ['edit', /ویرایش|اصلاح/],
            ['print', /چاپ|csv|excel|دانلود|خروجی|بازگشت|انصراف/i],
            ['view', /مشاهده|جزئیات|پرونده|نمایش|باز کردن|اقساط|تضامین|مشخصات/],
            ['ok', /تأیید|تایید|پرداخت|ثبت|ذخیره|دریافت|ارسال|تسویه|فعال|ایجاد|افزودن|جدید|اعمال|اجرا|صدور/],
            ['warn', /پیگیری|یادداشت|هشدار|تعلیق|معوق/]
        ];
        function tone(label) { for (var i = 0; i < TONES.length; i++) { if (TONES[i][1].test(label)) { return TONES[i][0]; } } return ''; }
        var ADMIN = !!D.querySelector('.shell');
        function hasFields(f) { return !!(f && f.querySelector('input:not([type=hidden]):not([type=checkbox]):not([type=radio]),select,textarea')); }
        function unify(root) {
            root.querySelectorAll('.btn:not(.btn--primary):not(.btn--icon):not(.btn--block):not([data-tone]):not(.rbtn):not(.rb-auto)').forEach(function (b) {
                if (b.closest('dialog.mdl') && b.classList.contains('mbtn')) { return; }
                if (b.closest('[data-keep-label], .topup-form')) { return; }
                var span = b.querySelector('span');
                var label = (b.getAttribute('title') || (span ? span.textContent : b.textContent) || '').replace(/\s+/g, ' ').trim();
                var t = tone(label);
                if (t) { b.setAttribute('data-tone', t); }
                var td = b.closest('td');
                var inForm = hasFields(b.closest('form'));
                var round = false;
                if (td) { round = !td.querySelector('input:not([type=hidden]):not([type=checkbox]),select,textarea') && !b.closest('details'); }
                else if (ADMIN) { round = !inForm && !b.closest('details') && !b.closest('.filter-bar') && label.length > 0; }
                if (!round) { return; }
                if (!b.querySelector('svg')) {
                    var ic = ICO[t || 'view'];
                    if (!ic) { return; }
                    b.insertAdjacentHTML('afterbegin', ic);
                }
                if (!span) { var sp = D.createElement('span'); sp.textContent = label; b.appendChild(sp); Array.prototype.slice.call(b.childNodes).forEach(function (n) { if (n.nodeType === 3 && n.textContent.trim() === label) { b.removeChild(n); } }); }
                b.classList.add('rb-auto'); if (!b.getAttribute('title')) { b.setAttribute('title', label); } b.setAttribute('aria-label', label);
                if (!t) { b.setAttribute('data-tone', 'view'); }
            });
        }
        window.dbpUnify = unify;
        if (D.readyState === 'loading') { D.addEventListener('DOMContentLoaded', function () { unify(D); }); } else { unify(D); }
    })();

    // تأیید عملیات حساس
    document.addEventListener('submit', function (e) {
        var form = e.target;
        var msg = form.getAttribute('data-confirm');
        if (msg && !window.confirm(msg)) {
            e.preventDefault();
            return;
        }
        // حالت Loading و جلوگیری از ثبت دوباره
        var btn = form.querySelector('button[type="submit"]');
        if (btn && !e.defaultPrevented) {
            setTimeout(function () {
                btn.classList.add('is-loading');
                btn.disabled = true;
            }, 0);
        }
    });

    // قالب‌بندی مبلغ هنگام تایپ (سرور فقط ارقام را می‌خواند)
    document.querySelectorAll('input[data-money]').forEach(function (input) {
        var fmt = function () {
            var digits = input.value.replace(/\D/g, '');
            var nv = digits ? digits.replace(/\B(?=(\d{3})+(?!\d))/g, ',') : '';
            if (window.dbpSetVal) { window.dbpSetVal(input, nv); } else { input.value = nv; }
        };
        input.addEventListener('input', fmt);
        fmt();
    });

    // بستن خودکار پیام‌های موفقیت
    document.querySelectorAll('.notice--success').forEach(function (n) {
        setTimeout(function () {
            n.classList.add('is-hidden');
            setTimeout(function () { n.remove(); }, 400);
        }, 5000);
    });

    // انتخاب گروهی ردیف‌ها (چک‌باکس‌های [data-bulk] و [data-check-all])
    var bulkCount = document.querySelector('[data-bulk-count]');
    var boxes = document.querySelectorAll('input[data-bulk]');
    function refreshBulk() {
        var n = 0;
        boxes.forEach(function (b) { if (b.checked) { n++; } });
        if (bulkCount) {
            bulkCount.textContent = n.toLocaleString('en-US') + ' مورد انتخاب شد';
            var bar = bulkCount.closest('.bulk-bar');
            if (bar) { bar.classList.toggle('is-active', n > 0); }
        }
    }
    boxes.forEach(function (b) { b.addEventListener('change', refreshBulk); });
    document.querySelectorAll('input[data-check-all]').forEach(function (all) {
        all.addEventListener('change', function () {
            boxes.forEach(function (b) { b.checked = all.checked; });
            refreshBulk();
        });
    });

    // برچسب ستون برای نمایش کارتی جدول‌ها در موبایل
    document.querySelectorAll('table.table--stack').forEach(function (t) {
        var heads = Array.prototype.map.call(t.querySelectorAll('thead th'), function (th) { return th.textContent.replace(/[▲▼]/g, '').trim(); });
        t.querySelectorAll('tbody tr').forEach(function (tr) {
            Array.prototype.forEach.call(tr.children, function (td, i) { if (td.tagName === 'TD') { td.setAttribute('data-label', heads[i] || ''); } });
        });
    });

    // منوی موبایل: بازشدن، بستن با پس‌زمینه/دکمه/Esc/انتخاب لینک
    var toggle = document.getElementById('sidebarToggle');
    var sidebar = document.getElementById('sidebar');
    function setNav(open) {
        document.body.classList.toggle('nav-open', open);
        if (toggle) { toggle.setAttribute('aria-expanded', open ? 'true' : 'false'); }
        if (open && sidebar) {
            var a = sidebar.querySelector('.sidebar__link.is-active') || sidebar.querySelector('.sidebar__link');
            if (a && a.scrollIntoView) { a.scrollIntoView({ block: 'center' }); }
        }
    }
    if (toggle && sidebar) {
        toggle.addEventListener('click', function () { setNav(!document.body.classList.contains('nav-open')); });
        document.querySelectorAll('[data-nav-close]').forEach(function (el) { el.addEventListener('click', function () { setNav(false); }); });
        sidebar.addEventListener('click', function (e) { if (e.target.closest && e.target.closest('a')) { setNav(false); } });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { setNav(false); } });
        window.matchMedia('(min-width: 901px)').addEventListener('change', function (m) { if (m.matches) { setNav(false); } });
        window.addEventListener('pageshow', function () { setNav(false); });
    }

    // گروه‌های سایدبار: آکاردئون (یک گروه باز) + پاپ‌آپ در حالت جمع‌شده
    (function () {
        var groups = document.querySelectorAll('.sidebar__group');
        if (!groups.length) { return; }
        var root = document.documentElement;
        var collapsed = function () { return root.classList.contains('sb-collapsed') && window.matchMedia('(min-width: 901px)').matches; };
        var closePop = function () { groups.forEach(function (g) { g.classList.remove('is-pop'); }); };
        groups.forEach(function (g) {
            var btn = g.querySelector('.sidebar__toggle');
            var sub = g.querySelector('.sidebar__sub');
            btn.addEventListener('click', function (e) {
                e.stopPropagation();
                if (collapsed()) {
                    var was = g.classList.contains('is-pop');
                    closePop();
                    if (!was) {
                        var r = btn.getBoundingClientRect();
                        g.classList.add('is-pop');
                        sub.style.top = Math.max(8, Math.min(r.top, window.innerHeight - sub.offsetHeight - 8)) + 'px';
                    }
                    return;
                }
                var open = !g.classList.contains('is-open');
                groups.forEach(function (o) { o.classList.remove('is-open'); o.querySelector('.sidebar__toggle').setAttribute('aria-expanded', 'false'); });
                g.classList.toggle('is-open', open);
                btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
        });
        document.addEventListener('click', function (e) { if (!e.target.closest || !e.target.closest('.sidebar__sub')) { closePop(); } });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closePop(); } });
        window.addEventListener('resize', closePop);
    })();

    // انتخاب قالب آماده: متن گزینه در فیلد هدف درج می‌شود
    document.querySelectorAll('[data-fill-target]').forEach(function (sel) {
        sel.addEventListener('change', function () {
            var t = document.querySelector(sel.getAttribute('data-fill-target'));
            if (t && sel.value) { t.value = sel.value; t.dispatchEvent(new Event('input', { bubbles: true })); }
            var idT = sel.getAttribute('data-id-target');
            var idEl = idT ? document.querySelector(idT) : null;
            if (idEl) { var o = sel.options[sel.selectedIndex]; idEl.value = (o && o.getAttribute('data-tpl')) || ''; }
        });
    });

    // پوسته‌ی روشن/تیره (چند دکمه ممکن است باشد)
    document.querySelectorAll('[data-theme-toggle]').forEach(function (themeBtn) {
        themeBtn.addEventListener('click', function () {
            var root = document.documentElement;
            var cur = root.getAttribute('data-theme') || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            var next = cur === 'dark' ? 'light' : 'dark';
            root.setAttribute('data-theme', next);
            try { localStorage.setItem('dbp-theme', next); } catch (e) { /* ignore */ }
        });
    });

    // جمع‌کردن سایدبار به آیکن (دسکتاپ)
    (function () {
        var b = document.querySelector('[data-sidebar-collapse]');
        if (!b) { return; }
        var root = document.documentElement;
        var sync = function () {
            var on = root.classList.contains('sb-collapsed');
            b.setAttribute('aria-pressed', on ? 'true' : 'false');
            b.setAttribute('title', on ? 'باز‌کردن منو' : 'جمع‌کردن منو');
        };
        sync();
        b.addEventListener('click', function () {
            var on = root.classList.toggle('sb-collapsed');
            try { localStorage.setItem('dbp-sb', on ? '1' : '0'); } catch (e) { /* ignore */ }
            sync();
        });
    })();

    // منوی کاربر
    (function () {
        var wrap = document.querySelector('[data-umenu]');
        if (!wrap) { return; }
        var btn = wrap.querySelector('[data-umenu-btn]');
        var panel = wrap.querySelector('.umenu__panel');
        var set = function (open) { panel.hidden = !open; btn.setAttribute('aria-expanded', open ? 'true' : 'false'); };
        btn.addEventListener('click', function (e) { e.stopPropagation(); set(panel.hidden); });
        document.addEventListener('click', function (e) { if (!wrap.contains(e.target)) { set(false); } });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !panel.hidden) { set(false); btn.focus(); } });
    })();

    // جست‌وجوی سریع منو (Ctrl/Cmd+K یا «/»)
    (function () {
        var box = document.getElementById('cmdk');
        var input = document.getElementById('cmdkInput');
        var list = document.getElementById('cmdkList');
        var empty = document.getElementById('cmdkEmpty');
        if (!box || !input || !list) { return; }
        var items = Array.prototype.map.call(document.querySelectorAll('.sidebar__link'), function (a) {
            return { t: (a.getAttribute('title') || a.textContent).trim(), u: a.getAttribute('href'), g: a.getAttribute('data-group') || '' };
        });
        var sel = 0, lastFocus = null;
        var norm = function (x) { return x.replace(/[يى]/g, 'ی').replace(/ك/g, 'ک').replace(/[\u200c\s]+/g, ' ').toLowerCase(); };
        function render() {
            var q = norm(input.value.trim());
            var rows = items.filter(function (it) { return q === '' || norm(it.t).indexOf(q) !== -1 || norm(it.g).indexOf(q) !== -1; });
            list.innerHTML = '';
            rows.slice(0, 12).forEach(function (it, i) {
                var li = document.createElement('li'); li.className = 'cmdk__item' + (i === 0 ? ' is-sel' : ''); li.setAttribute('role', 'option');
                var a = document.createElement('a'); a.href = it.u; a.textContent = it.t;
                var s = document.createElement('small'); s.textContent = it.g; a.appendChild(s);
                li.appendChild(a); list.appendChild(li);
            });
            sel = 0; empty.hidden = rows.length > 0;
        }
        function open() { lastFocus = document.activeElement; box.hidden = false; input.value = ''; render(); input.focus(); }
        function close() { if (box.hidden) { return; } box.hidden = true; if (lastFocus && lastFocus.focus) { lastFocus.focus(); } }
        function move(d) {
            var els = list.children; if (!els.length) { return; }
            els[sel].classList.remove('is-sel'); sel = (sel + d + els.length) % els.length;
            els[sel].classList.add('is-sel'); els[sel].scrollIntoView({ block: 'nearest' });
        }
        document.querySelectorAll('[data-cmdk-open]').forEach(function (b) { b.addEventListener('click', open); });
        input.addEventListener('input', render);
        box.addEventListener('click', function (e) { if (e.target === box) { close(); } });
        document.addEventListener('keydown', function (e) {
            if ((e.ctrlKey || e.metaKey) && (e.key === 'k' || e.key === 'K')) { e.preventDefault(); if (box.hidden) { open(); } else { close(); } return; }
            if (box.hidden) { return; }
            if (e.key === 'Escape') { close(); }
            else if (e.key === 'ArrowDown') { e.preventDefault(); move(1); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); move(-1); }
            else if (e.key === 'Enter') { var a = list.children[sel] && list.children[sel].querySelector('a'); if (a) { e.preventDefault(); location.href = a.getAttribute('href'); } }
            else if (e.key === 'Tab') { e.preventDefault(); input.focus(); }
        });
    })();

    // مقادیر پویای نمودارها بدون style درون‌خطی: data-w (درصد عرض) و data-h
    document.querySelectorAll('[data-w]').forEach(function (el) { el.style.setProperty('--w', el.getAttribute('data-w') + '%'); });

    // دستیار نوشتن: متن را از /ai/generate می‌گیرد و فقط داخل فیلد مقصد می‌گذارد (چیزی ذخیره یا ارسال نمی‌شود)
    (function () {
        var undoStore = new WeakMap();
        document.addEventListener('click', function (e) {
            var run = e.target.closest ? e.target.closest('[data-ai-run]') : null;
            var undo = e.target.closest ? e.target.closest('[data-ai-undo]') : null;
            var box = (run || undo) && (run || undo).closest('[data-ai]');
            if (!box) { return; }
            var target = document.querySelector(box.getAttribute('data-ai-target'));
            var status = box.querySelector('.ai__status');
            var say = function (msg, cls) { status.textContent = msg; status.className = 'ai__status' + (cls ? ' ' + cls : ''); };
            if (!target) { return; }
            if (undo) {
                if (undoStore.has(box)) { target.value = undoStore.get(box); target.dispatchEvent(new Event('input', { bubbles: true })); undo.hidden = true; say('متن قبلی برگردانده شد.', ''); }
                return;
            }
            if (box.classList.contains('is-busy')) { return; }
            var form = target.closest('form');
            var csrf = (form && form.querySelector('input[name="_csrf"]')) || document.querySelector('input[name="_csrf"]');
            var fd = new FormData();
            fd.append('_csrf', csrf ? csrf.value : '');
            fd.append('purpose', box.getAttribute('data-ai-purpose'));
            fd.append('mode', run.getAttribute('data-ai-run'));
            fd.append('instruction', box.querySelector('.ai__brief').value);
            fd.append('current', target.value);
            fd.append('context', box.getAttribute('data-ai-context') || '');
            fd.append('placeholders', box.getAttribute('data-ai-placeholders') || '');
            fd.append('label', box.getAttribute('data-ai-label') || '');
            fd.append('max', box.getAttribute('data-ai-max') || '0');
            box.classList.add('is-busy'); say('در حال نوشتن…', '');
            fetch('/ai/generate', { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.json().catch(function () { return { ok: false, error: 'پاسخ نامعتبر از سرور.' }; }); })
                .then(function (j) {
                    if (!j.ok) { say(j.error || 'خطا در تولید متن.', 'is-error'); return; }
                    undoStore.set(box, target.value);
                    var max = parseInt(target.getAttribute('maxlength') || '0', 10);
                    target.value = max > 0 ? j.text.slice(0, max) : j.text;
                    target.dispatchEvent(new Event('input', { bubbles: true }));
                    box.querySelector('[data-ai-undo]').hidden = false;
                    say('متن پیشنهادی در فیلد قرار گرفت؛ مرور و در صورت نیاز ویرایش کنید، سپس ذخیره کنید. (باقی‌مانده‌ی امروز: ' + j.remaining + ')', 'is-ok');
                })
                .catch(function () { say('ارتباط با سرور برقرار نشد.', 'is-error'); })
                .then(function () { box.classList.remove('is-busy'); });
        });
    })();
    document.addEventListener('focusin', function (e) {
        if (e.target && e.target.hasAttribute && e.target.hasAttribute('data-select-all') && e.target.select) { e.target.select(); }
    });
    document.addEventListener('click', function (e) {
        var b = e.target.closest ? e.target.closest('[data-print]') : null;
        if (b) { window.print(); }
    });
})();
