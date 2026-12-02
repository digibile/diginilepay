// ویرایشگر مشترک فرم‌ساز و صفحه‌ساز: مدل JSON در حافظه، افزودن/ترتیب/کپی/حذف، کشیدن‌ورها کردن، واگرد/ازنو، پیش‌نمایش زنده‌ی سمت سرور.
// هیچ HTML خامی ساخته نمی‌شود (فقط createElement/textContent)؛ پیش‌نمایش را سرور (escape‌شده) می‌دهد.
(function () {
    'use strict';
    var root = document.querySelector('[data-builder]');
    if (!root) { return; }
    var kind = root.getAttribute('data-builder');
    var cfg = JSON.parse(root.querySelector('[data-config]').getAttribute('data-config'));
    var defs = cfg.defs, forms = cfg.forms || [];
    var items = Array.isArray(cfg.init) ? cfg.init : [];
    var hidden = root.querySelector('input[name="schema"]');
    var canvas = root.querySelector('[data-canvas]');
    var pane = root.querySelector('[data-preview-pane]');
    var csrf = root.querySelector('input[name="_csrf"]').value;
    var open = {}, hist = [], histAt = -1, timer = null, ptimer = null, drag = -1;
    var uid = 0;
    items.forEach(function (it) { it.__k = ++uid; });

    function el(tag, cls, text) { var n = document.createElement(tag); if (cls) { n.className = cls; } if (text !== undefined) { n.textContent = text; } return n; }
    function clone(o) { return JSON.parse(JSON.stringify(o, function (k, v) { return k === '__k' ? undefined : v; })); }
    function clean() { return items.map(function (it) { return clone(it); }); }

    function snapshot() {
        var s = JSON.stringify(clean());
        if (hist[histAt] === s) { return; }
        hist = hist.slice(0, histAt + 1); hist.push(s); if (hist.length > 60) { hist.shift(); }
        histAt = hist.length - 1; buttons();
    }
    function restore(i) {
        if (i < 0 || i >= hist.length) { return; }
        histAt = i; items = JSON.parse(hist[i]); items.forEach(function (it) { it.__k = ++uid; });
        sync(false); draw(); buttons();
    }
    function buttons() {
        var u = root.querySelector('[data-undo]'), r = root.querySelector('[data-redo]');
        if (u) { u.disabled = histAt <= 0; } if (r) { r.disabled = histAt >= hist.length - 1; }
    }
    function sync(snap) {
        hidden.value = JSON.stringify(clean());
        if (snap !== false) { clearTimeout(timer); timer = setTimeout(snapshot, 350); }
        clearTimeout(ptimer); ptimer = setTimeout(preview, 450);
    }

    function preview() {
        if (!pane) { return; }
        var fd = new FormData(); fd.append('_csrf', csrf); fd.append('schema', hidden.value);
        root.querySelectorAll('[name^="settings["]').forEach(function (i) { if (i.type === 'checkbox' ? i.checked : true) { fd.append(i.name, i.value); } });
        fetch(cfg.preview, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.ok ? r.text() : ''; }).then(function (h) { if (h) { pane.innerHTML = h; pane.querySelectorAll('input,select,textarea,button').forEach(function (i) { i.setAttribute('form', 'bld-void'); }); conditional(pane); } }).catch(function () { /* پیش‌نمایش اختیاری است */ });
    }

    function conditional(scope) {
        function val(id) { var els = scope.querySelectorAll('[name="f_' + id + '"],[name="f_' + id + '[]"]'); var out = []; els.forEach(function (e) { if ((e.type === 'checkbox' || e.type === 'radio') ? e.checked : true) { out.push(e.value); } }); return out; }
        function run() {
            scope.querySelectorAll('[data-show-if]').forEach(function (f) {
                var c; try { c = JSON.parse(f.getAttribute('data-show-if')); } catch (e) { return; }
                var v = val(c.f), filled = v.join('').trim() !== '', on = c.op === 'filled' ? filled : (c.op === 'eq' ? v.indexOf(c.v) > -1 : v.indexOf(c.v) === -1);
                f.hidden = !on;
            });
        }
        scope.addEventListener('input', run); scope.addEventListener('change', run); run();
    }

    function nextId() { var n = 1, ids = items.map(function (i) { return i.id; }); while (ids.indexOf('f' + n) > -1) { n++; } return 'f' + n; }
    function summary(it) { var t = it.label || it.text || it.title || it.heading || it.slug || (it.items && it.items[0] && (it.items[0].title || it.items[0].q || it.items[0].label)) || ''; return String(t).slice(0, 50); }

    function field(label, ctl) { var w = el('label', 'bld-f'); w.appendChild(el('span', 'bld-f__l', label)); w.appendChild(ctl); return w; }

    function control(obj, p, onchange) {
        var t = p.t, c;
        if (t === 'bool') {
            c = el('input'); c.type = 'checkbox'; c.checked = !!obj[p.k];
            c.addEventListener('change', function () { obj[p.k] = c.checked; onchange(); });
            var w = el('label', 'bld-chk'); w.appendChild(c); w.appendChild(el('span', '', p.l)); return w;
        }
        if (t === 'select') {
            c = el('select', 'input');
            Object.keys(p.c).forEach(function (k) { var o = el('option', '', p.c[k]); o.value = k; if ((obj[p.k] || Object.keys(p.c)[0]) === k) { o.selected = true; } c.appendChild(o); });
            c.addEventListener('change', function () { obj[p.k] = c.value; onchange(); });
            if (obj[p.k] === undefined) { obj[p.k] = c.value; }
            return field(p.l, c);
        }
        if (t === 'image') {
            var wrap = el('div', 'bld-img'), img = el('img', 'bld-img__pv'), st = el('small', 'hint', ''), file = el('input', 'input'); file.type = 'file'; file.accept = 'image/png,image/jpeg,image/webp';
            function show() { img.hidden = !obj[p.k]; if (obj[p.k]) { img.src = obj[p.k]; } img.alt = ''; }
            show();
            file.addEventListener('change', function () {
                if (!file.files[0]) { return; }
                var fd = new FormData(); fd.append('_csrf', csrf); fd.append('image', file.files[0]); st.textContent = 'در حال بارگذاری…';
                fetch(cfg.upload, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
                    if (j && j.ok) { obj[p.k] = j.url; st.textContent = 'بارگذاری شد.'; show(); onchange(); } else { st.textContent = (j && j.error) || 'بارگذاری ناموفق بود.'; }
                }).catch(function () { st.textContent = 'خطا در ارتباط با سرور.'; });
            });
            var rmb = el('button', 'btn btn--ghost btn--sm', 'حذف تصویر'); rmb.type = 'button';
            rmb.addEventListener('click', function () { obj[p.k] = ''; show(); onchange(); });
            wrap.appendChild(img); wrap.appendChild(file); wrap.appendChild(rmb); wrap.appendChild(st);
            return field(p.l, wrap);
        }
        if (t === 'formslug') {
            c = el('select', 'input'); var z = el('option', '', 'انتخاب کنید'); z.value = ''; c.appendChild(z);
            forms.forEach(function (f) { var o = el('option', '', f.title + ' (' + f.slug + ')'); o.value = f.slug; if (obj[p.k] === f.slug) { o.selected = true; } c.appendChild(o); });
            c.addEventListener('change', function () { obj[p.k] = c.value; onchange(); });
            return field(p.l, c);
        }
        if (t === 'lines') {
            c = el('textarea', 'input'); c.rows = 4; c.value = (obj[p.k] || []).join('\n');
            c.addEventListener('input', function () { obj[p.k] = c.value.split(/\n/).map(function (s) { return s.trim(); }).filter(Boolean); onchange(); });
            return field(p.l, c);
        }
        if (t === 'textarea') {
            c = el('textarea', 'input'); c.rows = 3; c.value = obj[p.k] || '';
            c.addEventListener('input', function () { obj[p.k] = c.value; onchange(); });
            return field(p.l, c);
        }
        c = el('input', 'input' + (t === 'url' || t === 'number' ? ' input--ltr' : '')); c.type = 'text'; c.value = obj[p.k] === undefined ? '' : obj[p.k];
        if (t === 'number') { c.inputMode = 'numeric'; }
        c.addEventListener('input', function () { obj[p.k] = c.value; onchange(); });
        return field(p.l, c);
    }

    function listControl(it, p, onchange) {
        var wrap = el('div', 'bld-list'); wrap.appendChild(el('div', 'bld-f__l', p.l));
        it[p.k] = it[p.k] || [];
        function redraw() {
            while (wrap.children.length > 1) { wrap.removeChild(wrap.lastChild); }
            it[p.k].forEach(function (row, i) {
                var box = el('div', 'bld-row');
                p.of.forEach(function (sp) { box.appendChild(control(row, sp, onchange)); });
                var rm = el('button', 'btn btn--ghost btn--sm', 'حذف مورد'); rm.type = 'button';
                rm.addEventListener('click', function () { it[p.k].splice(i, 1); redraw(); onchange(); });
                box.appendChild(rm); wrap.appendChild(box);
            });
            var add = el('button', 'btn btn--secondary btn--sm', 'افزودن مورد'); add.type = 'button';
            add.addEventListener('click', function () { var r = {}; p.of.forEach(function (sp) { r[sp.k] = sp.t === 'select' ? Object.keys(sp.c)[0] : ''; }); it[p.k].push(r); redraw(); onchange(); });
            wrap.appendChild(add);
        }
        redraw(); return wrap;
    }

    function showIf(it, idx, onchange) {
        var prev = items.slice(0, idx).filter(function (x) { return defs[x.type] && defs[x.type].input; });
        var w = el('div', 'bld-showif'); w.appendChild(el('div', 'bld-f__l', 'نمایش شرطی'));
        var cur = it.show_if || null;
        var f = el('select', 'input'), op = el('select', 'input'), v = el('input', 'input');
        var z = el('option', '', 'همیشه نمایش بده'); z.value = ''; f.appendChild(z);
        prev.forEach(function (x) { var o = el('option', '', (x.label || x.id)); o.value = x.id; if (cur && cur.field === x.id) { o.selected = true; } f.appendChild(o); });
        [['eq', 'برابر باشد با'], ['neq', 'برابر نباشد با'], ['filled', 'پر شده باشد']].forEach(function (a) { var o = el('option', '', a[1]); o.value = a[0]; if (cur && cur.op === a[0]) { o.selected = true; } op.appendChild(o); });
        v.type = 'text'; v.placeholder = 'مقدار'; v.value = cur ? cur.value : '';
        function upd() { if (!f.value) { delete it.show_if; } else { it.show_if = { field: f.value, op: op.value, value: v.value }; } v.hidden = op.value === 'filled' || !f.value; op.hidden = !f.value; onchange(); }
        [f, op].forEach(function (x) { x.addEventListener('change', upd); }); v.addEventListener('input', upd);
        v.hidden = !cur || cur.op === 'filled'; op.hidden = !cur;
        var row = el('div', 'bld-showif__row'); row.appendChild(f); row.appendChild(op); row.appendChild(v); w.appendChild(row);
        if (!prev.length) { w.appendChild(el('small', 'hint', 'برای شرط، ابتدا یک فیلد ورودی بالاتر اضافه کنید.')); }
        return w;
    }

    function card(it, idx) {
        var d = defs[it.type], box = el('div', 'bld-item' + (open[it.__k] ? ' is-open' : ''));
        box.setAttribute('data-i', idx); box.draggable = false;
        var head = el('div', 'bld-item__head');
        var handle = el('span', 'bld-handle', '⠿'); handle.setAttribute('aria-hidden', 'true'); handle.title = 'بکشید';
        handle.addEventListener('mousedown', function () { box.draggable = true; }); handle.addEventListener('touchstart', function () { /* لمسی: از دکمه‌های ↑↓ استفاده کنید */ }, { passive: true });
        var title = el('button', 'bld-item__title', d.label + (summary(it) ? ' — ' + summary(it) : '')); title.type = 'button';
        title.addEventListener('click', function () { open[it.__k] = !open[it.__k]; draw(); });
        head.appendChild(handle); head.appendChild(title);
        [['↑', 'بالا', function () { move(idx, idx - 1); }, idx === 0], ['↓', 'پایین', function () { move(idx, idx + 1); }, idx === items.length - 1], ['⧉', 'کپی', function () { dup(idx); }, false], ['✕', 'حذف', function () { rm(idx); }, false]].forEach(function (a) {
            var b = el('button', 'bld-ib', a[0]); b.type = 'button'; b.title = a[1]; b.setAttribute('aria-label', a[1]); b.disabled = a[3]; b.addEventListener('click', a[2]); head.appendChild(b);
        });
        box.appendChild(head);
        if (open[it.__k]) {
            var body = el('div', 'bld-item__body');
            var changed = function () { sync(); var t = box.querySelector('.bld-item__title'); if (t) { t.textContent = d.label + (summary(it) ? ' — ' + summary(it) : ''); } };
            d.props.forEach(function (p) {
                body.appendChild(p.t === 'list' ? listControl(it, p, changed) : (p.t === 'showif' ? showIf(it, idx, changed) : control(it, p, changed)));
            });
            if (!d.props.length) { body.appendChild(el('small', 'hint', 'این مورد تنظیمی ندارد.')); }
            box.appendChild(body);
        }
        box.addEventListener('dragstart', function (e) { drag = idx; e.dataTransfer.effectAllowed = 'move'; try { e.dataTransfer.setData('text/plain', String(idx)); } catch (x) { /* مرورگر قدیمی */ } box.classList.add('is-drag'); });
        box.addEventListener('dragend', function () { drag = -1; box.draggable = false; draw(); });
        box.addEventListener('dragover', function (e) { if (drag > -1) { e.preventDefault(); box.classList.add('is-over'); } });
        box.addEventListener('dragleave', function () { box.classList.remove('is-over'); });
        box.addEventListener('drop', function (e) { e.preventDefault(); var from = drag; drag = -1; if (from > -1 && from !== idx) { move(from, idx); } });
        return box;
    }

    function draw() {
        while (canvas.firstChild) { canvas.removeChild(canvas.firstChild); }
        if (!items.length) { canvas.appendChild(el('p', 'bld-empty', 'هنوز موردی نیست؛ از فهرست سمت راست یک مورد اضافه کنید.')); }
        items.forEach(function (it, i) { canvas.appendChild(card(it, i)); });
    }
    function move(a, b) { if (b < 0 || b >= items.length) { return; } var x = items.splice(a, 1)[0]; items.splice(b, 0, x); sync(); draw(); }
    function dup(i) { var c = clone(items[i]); if (kind === 'form') { c.id = nextId(); } c.__k = ++uid; items.splice(i + 1, 0, c); open[c.__k] = true; sync(); draw(); }
    function rm(i) { items.splice(i, 1); sync(); draw(); }
    function add(type) {
        var it = clone(defs[type].default || {}); it.type = type; if (kind === 'form') { it.id = nextId(); } it.__k = ++uid; open[it.__k] = true;
        items.push(it); sync(); draw();
        var last = canvas.lastChild; if (last && last.scrollIntoView) { last.scrollIntoView({ block: 'nearest', behavior: 'smooth' }); }
    }

    var pq = root.querySelector('[data-pal-q]');
    if (pq) {
        pq.addEventListener('input', function () {
            var q = pq.value.trim();
            root.querySelectorAll('[data-pal-name]').forEach(function (b) { b.hidden = q !== '' && b.getAttribute('data-pal-name').indexOf(q) < 0; });
            root.querySelectorAll('.bld-pal__group').forEach(function (g) { g.hidden = !g.querySelector('[data-pal-name]:not([hidden])'); });
        });
    }
    root.addEventListener('click', function (e) {
        var a = e.target.closest('[data-add]'); if (a) { add(a.getAttribute('data-add')); return; }
        if (e.target.closest('[data-undo]')) { restore(histAt - 1); return; }
        if (e.target.closest('[data-redo]')) { restore(histAt + 1); return; }
        if (e.target.closest('[data-expand]')) { var all = items.some(function (it) { return !open[it.__k]; }); items.forEach(function (it) { open[it.__k] = all; }); draw(); }
    });
    root.addEventListener('input', function (e) { if (e.target.name && e.target.name.indexOf('settings[') === 0) { clearTimeout(ptimer); ptimer = setTimeout(preview, 450); } });
    root.addEventListener('change', function (e) { if (e.target.name && e.target.name.indexOf('settings[') === 0) { clearTimeout(ptimer); ptimer = setTimeout(preview, 450); } });
    document.addEventListener('keydown', function (e) {
        if (!(e.ctrlKey || e.metaKey) || e.target.closest('input,textarea,select')) { return; }
        if (e.key === 'z' || e.key === 'Z') { e.preventDefault(); restore(e.shiftKey ? histAt + 1 : histAt - 1); } else if (e.key === 'y') { e.preventDefault(); restore(histAt + 1); }
    });
    var fm = root.tagName === 'FORM' ? root : root.querySelector('form');
    if (fm) { fm.addEventListener('submit', function () { hidden.value = JSON.stringify(clean()); }); }

    hidden.value = JSON.stringify(clean()); snapshot(); draw(); preview();
})();
