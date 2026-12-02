/* رابط پیشرفته: پنجره‌ی پاپ‌آپ مشاهده/ویرایش، نوار ابزار جدول (فیلتر سریع/ستون‌ها/CSV/چاپ)، چاپ (CSP-safe) */
(function () {
    'use strict';
    var D = document;
    function el(tag, cls, html) { var n = D.createElement(tag); if (cls) { n.className = cls; } if (html != null) { n.innerHTML = html; } return n; }
    function latin(s) { return String(s).replace(/[۰-۹٠-٩]/g, function (c) { return '۰۱۲۳۴۵۶۷۸۹'.indexOf(c) >= 0 ? '۰۱۲۳۴۵۶۷۸۹'.indexOf(c) : '٠١٢٣٤٥٦٧٨٩'.indexOf(c); }); }
    var ICON = {
        printer: '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M7 9V4h10v5M7 17H5a1 1 0 0 1-1-1v-6a1 1 0 0 1 1-1h14a1 1 0 0 1 1 1v6a1 1 0 0 1-1 1h-2"/><rect x="7" y="14" width="10" height="6" rx="1"/></svg>',
        max: '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/></svg>',
        x: '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>',
        cols: '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 4v16M15 4v16"/></svg>',
        dl: '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4v11M7 11l5 5 5-5M5 20h14"/></svg>',
        search: '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="11" cy="11" r="6"/><path d="M20 20l-4-4"/></svg>'
    };

    /* ---------- چاپ صفحه ---------- */
    D.addEventListener('click', function (e) {
        var b = e.target.closest ? e.target.closest('[data-print-page]') : null;
        if (b) { e.preventDefault(); window.print(); }
    });

    /* ---------- دکمه‌های ردیف: چاپ + پاپ‌آپ ---------- */
    var PRINTABLE = /^\/(orders|loans|journal|cheques|customers|merchants|settlements)\/(\d+)$/;
    var MODAL_OK = /^\/[a-z-]+\/\d+(\/edit)?$/;
    function decorate(root) {
        root.querySelectorAll('.table__actions').forEach(function (cell) {
            cell.querySelectorAll('a[href]').forEach(function (a) {
                var h = a.getAttribute('href');
                if (MODAL_OK.test(h) && !a.hasAttribute('data-modal') && !a.classList.contains('is-locked')) { a.setAttribute('data-modal', ''); }
                if (MODAL_OK.test(h) && !a.classList.contains('is-locked')) { a.classList.add(/\/edit$/.test(h) ? 'btn--edit' : 'btn--view'); }
                var m = PRINTABLE.exec(h);
                if (m && !cell.querySelector('[data-rowprint]')) {
                    var p = el('a', 'btn btn--ghost btn--sm btn--print', ICON.printer + '<span>چاپ</span>');
                    p.href = h + '/print'; p.target = '_blank'; p.rel = 'noopener'; p.setAttribute('data-rowprint', '');
                    cell.appendChild(D.createTextNode(' ')); cell.appendChild(p);
                }
            });
        });
    }


    function unify(root) { if (window.dbpUnify) { window.dbpUnify(root); } }

    /* ---------- پنجره‌ی پاپ‌آپ ---------- */
    var dlg, body, ttl, cur = '';
    function ensure() {
        if (dlg) { return; }
        dlg = el('dialog', 'mdl');
        var head = el('header', 'mdl__head');
        ttl = el('strong', 'mdl__title', '');
        var bar = el('div', 'mdl__bar');
        var bClose = el('button', 'mbtn mbtn--bad', ICON.x + '<span>بستن</span>'); bClose.type = 'button';
        var bFull = el('button', 'mbtn mbtn--ghost', ICON.max + '<span>تمام‌صفحه</span>'); bFull.type = 'button';
        var bPrint = el('button', 'mbtn mbtn--ghost', ICON.printer + '<span>چاپ</span>'); bPrint.type = 'button';
        bar.appendChild(bClose); bar.appendChild(bFull); bar.appendChild(bPrint);
        head.appendChild(bar); head.appendChild(ttl);
        body = el('div', 'mdl__body');
        dlg.appendChild(head); dlg.appendChild(body);
        D.body.appendChild(dlg);
        bClose.addEventListener('click', function () { dlg.close(); });
        bFull.addEventListener('click', function () { dlg.classList.toggle('is-full'); });
        bPrint.addEventListener('click', function () { D.body.classList.add('print-modal'); window.print(); setTimeout(function () { D.body.classList.remove('print-modal'); }, 300); });
        dlg.addEventListener('click', function (e) { if (e.target === dlg) { dlg.close(); } });
        dlg.addEventListener('close', function () { body.innerHTML = ''; cur = ''; });
        body.addEventListener('submit', function (e) {
            var f = e.target;
            if (!f || f.tagName !== 'FORM') { return; }
            if (e.defaultPrevented) { return; }
            e.preventDefault();
            var btn = f.querySelector('button[type=submit]'); if (btn) { btn.disabled = true; }
            fetch(f.getAttribute('action') || cur, { method: (f.method || 'post').toUpperCase(), body: new FormData(f), credentials: 'same-origin', headers: { 'X-Modal': '1' } })
                .then(function (r) { return r.text().then(function (t) { return { r: r, t: t }; }); })
                .then(function (x) {
                    var j = null; try { j = JSON.parse(x.t); } catch (er) { j = null; }
                    if (j && j.redirect) {
                        var path = j.redirect.split('?')[0].split('#')[0];
                        if (path === cur.split('?')[0]) { open(j.redirect); } else { location.href = j.redirect; }
                    } else { show(x.t, cur); }
                })
                .catch(function () { if (btn) { btn.disabled = false; } });
        });
    }
    function show(html, url) {
        var doc = new DOMParser().parseFromString(html, 'text/html');
        var main = doc.querySelector('main.content') || doc.body;
        ttl.textContent = (doc.title || '').split('|')[0].trim();
        body.innerHTML = main.innerHTML;
        body.scrollTop = 0;
        decorate(body); unify(body);
        if (window.dbpInitForms) { window.dbpInitForms(body); }
        body.querySelectorAll('input[data-money]').forEach(function (i) { i.value = i.value.replace(/\D/g, '').replace(/\B(?=(\d{3})+(?!\d))/g, ','); });
    }
    function open(url) {
        ensure();
        cur = url;
        ttl.textContent = 'در حال بارگذاری…'; body.innerHTML = '<p class="mdl__load">لطفاً صبر کنید…</p>';
        if (!dlg.open) { dlg.showModal(); }
        fetch(url, { credentials: 'same-origin', headers: { 'X-Modal': '1' } }).then(function (r) {
            if (r.redirected && r.url.indexOf('/login') >= 0) { location.href = r.url; return ''; }
            return r.text();
        }).then(function (t) { if (t) { show(t, url); } }).catch(function () { location.href = url; });
    }
    D.addEventListener('click', function (e) {
        var a = e.target.closest ? e.target.closest('a[data-modal]') : null;
        if (!a || e.ctrlKey || e.metaKey || e.shiftKey || e.button === 1) { return; }
        if (typeof HTMLDialogElement === 'undefined') { return; }
        e.preventDefault();
        open(a.getAttribute('href'));
    });

    /* ---------- نوار ابزار جدول ---------- */
    function cellText(td) { return latin((td.textContent || '').replace(/\s+/g, ' ').trim()); }
    function toolbar(wrap, idx) {
        var table = wrap.querySelector('table.table');
        if (!table || wrap.dataset.tools || table.querySelector('th[rowspan],th[colspan]') || table.classList.contains('tree')) { return; }
        var rows = table.tBodies[0] ? [].slice.call(table.tBodies[0].rows) : [];
        if (rows.length < 3) { return; }
        wrap.dataset.tools = '1';
        var card = wrap.closest('.card');
        var hasFilter = !!(card && card.querySelector('.filter-bar'));
        var tb = el('div', 'tbar');
        var q = el('label', 'tbar__q', ICON.search + '<input type="search" placeholder="فیلتر سریع در این صفحه…" aria-label="فیلتر سریع">');
        var input = q.querySelector('input');
        var info = el('span', 'tbar__info', '');
        var cols = el('div', 'tbar__cols');
        var cbtn = el('button', 'tbtn', ICON.cols + '<span>ستون‌ها</span>'); cbtn.type = 'button';
        var pan = el('div', 'tbar__panel'); pan.hidden = true;
        cols.appendChild(cbtn); cols.appendChild(pan);
        var heads = [].slice.call(table.tHead.rows[0].cells);
        var key = 'dbp.cols.' + location.pathname + '.' + idx;
        var hidden = {};
        try { hidden = JSON.parse(localStorage.getItem(key) || '{}'); } catch (er) { hidden = {}; }
        function apply() {
            [].slice.call(table.rows).forEach(function (r) {
                [].slice.call(r.cells).forEach(function (c, i) { c.hidden = !!hidden[i]; });
            });
            try { localStorage.setItem(key, JSON.stringify(hidden)); } catch (er) { /* ignore */ }
        }
        heads.forEach(function (h, i) {
            var t = (h.textContent || '').trim();
            if (!t || h.classList.contains('col-check')) { return; }
            var l = el('label', 'tbar__opt', '<input type="checkbox"' + (hidden[i] ? '' : ' checked') + '><span></span>');
            l.querySelector('span').textContent = t;
            l.querySelector('input').addEventListener('change', function (e) { if (e.target.checked) { delete hidden[i]; } else { hidden[i] = 1; } apply(); });
            pan.appendChild(l);
        });
        cbtn.addEventListener('click', function (e) { e.stopPropagation(); pan.hidden = !pan.hidden; });
        D.addEventListener('click', function (e) { if (!cols.contains(e.target)) { pan.hidden = true; } });
        var actions = [cols];
        if (!hasFilter) {
            var csv = el('button', 'tbtn tbtn--ok', ICON.dl + '<span>خروجی CSV</span>'); csv.type = 'button';
            csv.addEventListener('click', function () {
                var out = [];
                [heads].concat(rows.filter(function (r) { return !r.hidden; }).map(function (r) { return [].slice.call(r.cells); })).forEach(function (cells) {
                    var line = [];
                    cells.forEach(function (c, i) {
                        if (hidden[i] || c.classList.contains('col-check') || c.classList.contains('table__actions') || (c.tagName === 'TH' && !(c.textContent || '').trim())) { return; }
                        line.push('"' + cellText(c).replace(/"/g, '""') + '"');
                    });
                    out.push(line.join(','));
                });
                var blob = new Blob(['﻿' + out.join('\r\n')], { type: 'text/csv;charset=utf-8' });
                var a = D.createElement('a'); a.href = URL.createObjectURL(blob); a.download = 'table.csv'; D.body.appendChild(a); a.click(); a.remove();
            });
            actions.push(csv);
        }
        var pr = el('button', 'tbtn', ICON.printer + '<span>چاپ</span>'); pr.type = 'button';
        pr.addEventListener('click', function () { window.print(); });
        actions.push(pr);
        tb.appendChild(q);
        actions.forEach(function (a) { tb.appendChild(a); });
        tb.appendChild(info);
        wrap.parentNode.insertBefore(tb, wrap);
        input.addEventListener('input', function () {
            var v = latin(input.value).trim().toLowerCase(), n = 0;
            rows.forEach(function (r) { var ok = v === '' || latin(r.textContent).toLowerCase().indexOf(v) >= 0; r.hidden = !ok; if (ok) { n++; } });
            info.textContent = v ? n + ' ردیف' : '';
        });
        apply();
    }
    function init() {
        decorate(D); unify(D);
        D.querySelectorAll('main.content .table-wrap').forEach(toolbar);
    }
    if (D.readyState === 'loading') { D.addEventListener('DOMContentLoaded', init); } else { init(); }
})();
