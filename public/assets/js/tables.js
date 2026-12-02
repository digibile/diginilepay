/* جدول‌ها: رفتارهای پیشرفته (CSP-safe) — انتخاب سطر، کلیک ردیف، نوار فیلتر، سایه‌ی اسکرول */
(function () {
    'use strict';

    var INTERACTIVE = 'a, button, input, select, textarea, label, summary, details, form, [data-no-row-click]';

    function bulkBoxes() { return Array.prototype.slice.call(document.querySelectorAll('input[data-bulk]')); }

    // ---------- انتخاب سطرها ----------
    function refreshSelection() {
        var boxes = bulkBoxes(), n = 0;
        boxes.forEach(function (b) {
            if (b.checked) { n++; }
            var tr = b.closest('tr');
            if (tr) { tr.classList.toggle('is-selected', b.checked); }
        });
        document.querySelectorAll('input[data-check-all]').forEach(function (all) {
            all.checked = boxes.length > 0 && n === boxes.length;
            all.indeterminate = n > 0 && n < boxes.length;
        });
        document.querySelectorAll('[data-bulk-count]').forEach(function (c) {
            c.textContent = n.toLocaleString('en-US') + ' مورد انتخاب شد';
            var bar = c.closest('.bulk-bar');
            if (bar) { bar.classList.toggle('is-active', n > 0); }
        });
    }
    document.addEventListener('change', function (e) {
        var t = e.target;
        if (!t || !t.matches) { return; }
        if (t.matches('input[data-check-all]')) {
            bulkBoxes().forEach(function (b) { b.checked = t.checked; });
            refreshSelection();
        } else if (t.matches('input[data-bulk]')) {
            refreshSelection();
        } else if (t.matches('select[data-autosubmit]') && t.form) {
            if (t.form.requestSubmit) { t.form.requestSubmit(); } else { t.form.submit(); }
        }
    });
    document.addEventListener('click', function (e) {
        var clr = e.target.closest ? e.target.closest('[data-bulk-clear]') : null;
        if (clr) {
            bulkBoxes().forEach(function (b) { b.checked = false; });
            refreshSelection();
        }
    });

    // ---------- کلیک روی ردیف: رفتن به لینک اول ----------
    document.addEventListener('click', function (e) {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) { return; }
        var tr = e.target.closest ? e.target.closest('.table tbody tr') : null;
        if (!tr || e.target.closest(INTERACTIVE)) { return; }
        if (window.getSelection && String(window.getSelection()).length > 0) { return; }
        var a = tr.querySelector('td a[href]:not([href^="#"]):not([target="_blank"]):not([download])');
        if (a) { window.location.href = a.href; }
    });

    function prepRows(t) {
        var tbody = t.tBodies[0];
        if (!tbody) { return; }
        Array.prototype.forEach.call(tbody.rows, function (tr) {
            if (tr.querySelector('td a[href]:not([href^="#"]):not([target="_blank"])')) { tr.classList.add('is-link'); }
        });
    }

    // ---------- سرستون: وضعیت مرتب‌سازی از نشانگر ▲▼ ----------
    function prepSort(t) {
        Array.prototype.forEach.call(t.querySelectorAll('thead th'), function (th) {
            var a = th.querySelector('a.sort-link');
            if (!a) { return; }
            var m = /[▲▼]/.exec(a.textContent);
            if (!m) { return; }
            th.setAttribute('aria-sort', m[0] === '▲' ? 'ascending' : 'descending');
            Array.prototype.forEach.call(a.childNodes, function (n) {
                if (n.nodeType === 3) { n.nodeValue = n.nodeValue.replace(/\s*[▲▼]/g, ''); }
            });
        });
    }

    // ---------- هم‌ترازی ستون‌های عددی: سلول‌های مبلغ/عدد ----------
    function prepNumeric(t) {
        var heads = t.querySelectorAll('thead th');
        Array.prototype.forEach.call(heads, function (th, i) {
            var cells = t.querySelectorAll('tbody tr > :nth-child(' + (i + 1) + ')');
            if (!cells.length) { return; }
            var numeric = true, any = false;
            Array.prototype.forEach.call(cells, function (c) {
                var tx = c.textContent.trim();
                if (tx === '' || tx === '—' || tx === '-') { return; }
                any = true;
                if (!/^[#\d.,٫٬\s]+(ریال|تومان|%|ماه|روز|عدد|مورد)?$/.test(tx) || c.querySelector('a, .badge') || c.classList.contains('ltr') && !c.classList.contains('num')) { numeric = false; }
            });
            if (any && numeric && !/تاریخ|موبایل|کد|شماره|نام|سررسید/.test(th.textContent)) {
                th.classList.add('num');
                Array.prototype.forEach.call(cells, function (c) { if (!c.classList.contains('table__actions')) { c.classList.add('num'); } });
            }
        });
    }

    // ---------- قاب جدول: اسکرول افقی، سایه‌ی هدر ----------
    function watchWrap(w) {
        var table = w.querySelector('table');
        if (!table) { return; }
        function measure() {
            var fits = w.scrollWidth <= w.clientWidth + 1;
            w.classList.toggle('is-fit', fits);
            w.classList.toggle('is-scrolled', !fits && w.scrollLeft !== 0);
        }
        w.addEventListener('scroll', measure, { passive: true });
        window.addEventListener('resize', measure);
        if (window.ResizeObserver) { new ResizeObserver(measure).observe(table); }
        measure();
    }

    // ---------- نوار فیلتر ----------
    function initFilterBar(form) {
        var toggle = form.querySelector('[data-filter-toggle]');
        var panel = toggle ? document.getElementById(toggle.getAttribute('aria-controls')) : null;
        if (toggle && panel) {
            toggle.addEventListener('click', function () {
                var open = !panel.classList.contains('is-open');
                panel.classList.toggle('is-open', open);
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
        }
    }
    document.addEventListener('keydown', function (e) {
        if (e.key !== '/' || e.ctrlKey || e.metaKey || e.altKey) { return; }
        var t = e.target;
        if (t && (t.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(t.tagName))) { return; }
        var s = document.querySelector('[data-filter-search]');
        if (s) { e.preventDefault(); s.focus(); s.select(); }
    });

    function init() {
        document.querySelectorAll('.table').forEach(function (t) { prepSort(t); prepRows(t); prepNumeric(t); });
        document.querySelectorAll('.table-wrap').forEach(watchWrap);
        document.querySelectorAll('[data-filter-bar]').forEach(initFilterBar);
        refreshSelection();
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
})();
