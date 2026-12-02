// قالب‌های پیامک: جستجوی نام، درج جاینگهدار، شمارنده‌ی بخش پیامک و پیش‌نمایش زنده
(function () {
    'use strict';
    var body = document.querySelector('[data-tpl-body]');
    var detail = document.querySelector('[data-tpl-detail]');
    if (!body || !detail) { return; }
    var sample = {};
    try { sample = JSON.parse(detail.getAttribute('data-sample') || '{}'); } catch (e) { sample = {}; }
    var count = detail.querySelector('[data-tpl-count]');
    var prev = detail.querySelector('[data-tpl-preview]');
    function parts(n) { return n === 0 ? 0 : (n <= 70 ? 1 : 1 + Math.ceil((n - 70) / 67)); }
    function refresh() {
        var t = body.value.replace(/\{(\w+)\}/g, function (m, k) { return Object.prototype.hasOwnProperty.call(sample, k) ? sample[k] : m; });
        if (prev) { prev.textContent = t; }
        if (count) { count.textContent = t.length + ' نویسه (با داده‌ی نمونه) · حدود ' + parts(t.length) + ' بخش پیامک'; }
    }
    body.addEventListener('input', refresh);
    function insert(ph) {
        var s = body.selectionStart || 0, e = body.selectionEnd || 0;
        if (s > 0 && !/\s$/.test(body.value.slice(0, s))) { ph = ' ' + ph; }
        body.value = body.value.slice(0, s) + ph + body.value.slice(e);
        body.focus(); body.selectionStart = body.selectionEnd = s + ph.length;
        refresh();
    }
    detail.querySelectorAll('[data-tpl-ph]').forEach(function (b) {
        b.addEventListener('click', function () { insert(b.getAttribute('data-tpl-ph')); });
    });
    // درج نام متغیر دلخواه (سامانه‌هایی که نام متغیر را خود کاربر تعریف می‌کند)
    detail.querySelectorAll('[data-free-insert]').forEach(function (b) {
        b.addEventListener('click', function () {
            var inp = b.parentNode.querySelector('[data-free-name]');
            var n = inp ? inp.value.trim() : '';
            if (n) { insert('{' + n + '}'); } else if (inp) { inp.focus(); }
        });
    });
    // تغییر سامانه: فقط بلوک متغیرهای همان سامانه نمایش و فعال می‌شود
    var sel = detail.querySelector('[data-prov-select]');
    function syncProv() {
        if (!sel) { return; }
        detail.querySelectorAll('[data-prov-block]').forEach(function (blk) {
            var on = blk.getAttribute('data-prov-block') === sel.value;
            blk.hidden = !on;
            blk.querySelectorAll('[data-prov-field]').forEach(function (f) { f.disabled = !on; });
        });
    }
    if (sel) { sel.addEventListener('change', syncProv); syncProv(); }
    refresh();
})();
