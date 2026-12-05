// نمای فهرستی/کارتی: [data-lv] ظرف؛ [data-lv-item] ردیف/کارت (data-status اختیاری)؛ ابزارها: [data-lv-filter] [data-lv-status] [data-lv-mode]
(function () {
    'use strict';
    function norm(s) { return String(s || '').toLowerCase().replace(/[يى]/g, 'ی').replace(/ك/g, 'ک').replace(/[۰-۹]/g, function (d) { return String(d.charCodeAt(0) - 1776); }).replace(/[٠-٩]/g, function (d) { return String(d.charCodeAt(0) - 1632); }); }
    document.querySelectorAll('[data-lv]').forEach(function (root) {
        var key = 'lv:' + (root.getAttribute('data-lv') || location.pathname);
        var q = root.querySelector('[data-lv-filter]'), st = root.querySelector('[data-lv-status]');
        var items = root.querySelectorAll('[data-lv-item]'), cnt = root.querySelector('[data-lv-count]');
        var btns = root.querySelectorAll('[data-lv-mode]');
        function mode(m) {
            root.classList.toggle('lv--cards', m === 'cards'); root.classList.toggle('lv--list', m !== 'cards');
            btns.forEach(function (b) { var on = b.getAttribute('data-lv-mode') === m; b.classList.toggle('is-on', on); b.setAttribute('aria-pressed', on ? 'true' : 'false'); });
            try { localStorage.setItem(key, m); } catch (e) { /* ممنوع/خالی */ }
        }
        var saved = 'list'; try { saved = localStorage.getItem(key) || 'list'; } catch (e) { /* noop */ }
        mode(saved === 'cards' ? 'cards' : 'list');
        btns.forEach(function (b) { b.addEventListener('click', function () { mode(b.getAttribute('data-lv-mode')); }); });
        function apply() {
            var t = q ? norm(q.value.trim()) : '', s = st ? st.value : '', shown = {};
            items.forEach(function (it) {
                var ok = (!t || norm(it.textContent).indexOf(t) > -1) && (!s || it.getAttribute('data-status') === s);
                it.hidden = !ok;
                if (ok) { var g = it.parentNode.closest('[data-lv-pane]') ; var k = g ? g.getAttribute('data-lv-pane') : 'x'; shown[k] = (shown[k] || 0) + 1; }
            });
            if (cnt) { var n = 0; items.forEach(function (it) { if (!it.hidden && it.closest('.lv-table')) { n++; } }); cnt.textContent = n + ' مورد'; }
        }
        if (q) { q.addEventListener('input', apply); }
        if (st) { st.addEventListener('change', apply); }
        apply();
    });
})();
