// ویرایشگر پیشرفته‌ی قرارداد: درج جاینگهدار/بند در نشانگر (با حفظ undo)، کتابخانه‌ی بندها، یافتن/جایگزینی، پیش‌نمایش زنده و مقایسه با نسخه‌ی فعال.
(function () {
    'use strict';
    var root = document.querySelector('[data-ct]');
    if (!root) { return; }
    var cfg = {};
    try { cfg = JSON.parse(root.getAttribute('data-ct')); } catch (e) { return; }
    var ta = root.querySelector('#ct_body'), pv = root.querySelector('[data-ct-preview]');
    var cnt = root.querySelector('[data-ct-count]'), diff = root.querySelector('[data-ct-diff]'), warn = root.querySelector('[data-ct-warn]');
    var CLAUSES = {
        'late': ['جریمه‌ی تأخیر', 'در صورت تأخیر در پرداخت هر قسط، تسهیلات‌گیرنده متعهد است جریمه‌ی تأخیر را طبق نرخ اعلام‌شده در مقررات شرکت و از تاریخ سررسید تا روز پرداخت بپردازد.'],
        'accel': ['حال‌شدن اقساط', 'در صورت عدم پرداخت دو قسط متوالی، کل مانده‌ی تسهیلات پس از ابلاغ اخطار کتبی یا پیامکی، حال و قابل مطالبه می‌شود.'],
        'early': ['تسویه‌ی زودهنگام', 'تسهیلات‌گیرنده می‌تواند در هر زمان مانده‌ی تسهیلات را تسویه کند؛ در این صورت سود اقساط آینده محاسبه نمی‌شود.'],
        'guarantor': ['ضامن', 'ضامن با امضای این قرارداد، پرداخت کامل اقساط و متعلقات آن را در صورت قصور تسهیلات‌گیرنده تعهد می‌کند.'],
        'notice': ['نشانی و ابلاغ', 'نشانی و شماره‌ی تماس طرفین همان است که در این قرارداد درج شده و ابلاغ پیامکی به شماره‌ی {mobile} ابلاغ قانونی محسوب می‌شود.'],
        'dispute': ['حل اختلاف', 'اختلافات ناشی از این قرارداد ابتدا از راه مذاکره و در صورت عدم توافق از طریق مراجع صالح قضایی حل‌وفصل می‌شود.'],
        'privacy': ['حریم خصوصی', 'اطلاعات هویتی و مالی تسهیلات‌گیرنده صرفاً برای اعتبارسنجی، اجرای این قرارداد و الزامات قانونی نگهداری و استفاده می‌شود.'],
        'copies': ['نسخه‌ها', 'این قرارداد در دو نسخه‌ی هم‌اعتبار تنظیم و پس از امضا، یک نسخه به هر طرف تحویل می‌شود.']
    };
    var SIGN = '\n\nامضای تسهیلات‌دهنده                                  امضای تسهیلات‌گیرنده\n';
    var RULE = '\n────────────────────────────────────────\n';
    var lib = root.querySelector('[data-ct-lib]');
    Object.keys(CLAUSES).forEach(function (k) { var o = document.createElement('option'); o.value = k; o.textContent = CLAUSES[k][0]; lib.appendChild(o); });

    function fa(n) { return String(n); } // سامانه ارقام لاتین نمایش می‌دهد
    function insert(text) {
        ta.focus();
        var ok = false;
        try { ok = document.execCommand('insertText', false, text); } catch (e) { ok = false; }
        if (!ok) { var s = ta.selectionStart, e2 = ta.selectionEnd; ta.setRangeText(text, s, e2, 'end'); ta.dispatchEvent(new Event('input', { bubbles: true })); }
    }
    function render(body) {
        return body.replace(/\{(\w+)\}/g, function (m, k) { return Object.prototype.hasOwnProperty.call(cfg.sample, k) ? cfg.sample[k] : m; });
    }
    function lines(s) { return s.replace(/\r/g, '').split('\n').map(function (x) { return x.trim(); }).filter(Boolean); }
    function update() {
        var v = ta.value;
        pv.textContent = render(v);
        cnt.textContent = fa(v.length) + ' از ' + fa(cfg.max) + ' نویسه';
        var bad = [], seen = {}, m, re = /\{(\w+)\}/g;
        while ((m = re.exec(v)) !== null) { if (!cfg.labels[m[1]] && !seen[m[1]]) { seen[m[1]] = 1; bad.push('{' + m[1] + '}'); } }
        var miss = ['customer_name', 'principal', 'installments'].filter(function (k) { return v.indexOf('{' + k + '}') < 0; });
        var msg = [];
        if (bad.length) { msg.push('جاینگهدار نامعتبر (ذخیره نمی‌شود): ' + bad.join('، ')); }
        if (miss.length) { msg.push('پیشنهاد: ' + miss.map(function (k) { return '{' + k + '}'; }).join('، ') + ' در متن نیست.'); }
        warn.hidden = !msg.length; warn.textContent = msg.join(' — ');
        var a = lines(cfg.active), b = lines(v), as = {}, bs = {};
        a.forEach(function (x) { as[x] = 1; }); b.forEach(function (x) { bs[x] = 1; });
        var add = b.filter(function (x) { return !as[x]; }).length, del = a.filter(function (x) { return !bs[x]; }).length;
        diff.textContent = (add || del) ? ('نسبت به نسخه‌ی فعال: ' + fa(add) + ' خط افزوده، ' + fa(del) + ' خط حذف‌شده') : 'بدون تغییر نسبت به نسخه‌ی فعال';
    }
    ta.addEventListener('input', update);
    root.querySelectorAll('[data-ct-ph]').forEach(function (b) { b.addEventListener('click', function () { insert('{' + b.getAttribute('data-ct-ph') + '}'); }); });
    function nextNo() { var n = 0, m, re = /^\s*(\d{1,2})[.)]/gm; while ((m = re.exec(ta.value.replace(/[۰-۹]/g, function (d) { return d.charCodeAt(0) - 1776; }))) !== null) { n = Math.max(n, +m[1]); } return n + 1; }
    lib.addEventListener('change', function () { var c = CLAUSES[lib.value]; if (c) { insert('\n' + nextNo() + '. ' + c[1] + '\n'); } lib.value = ''; });
    var found = root.querySelector('[data-ct-found]');
    var find = root.querySelector('[data-ct-find]'), repl = root.querySelector('[data-ct-repl]');
    find.addEventListener('input', function () { var f = find.value; found.textContent = f ? (ta.value.split(f).length - 1) + ' مورد' : ''; });
    root.addEventListener('click', function (e) {
        var b = e.target.closest ? e.target.closest('[data-ct-act]') : null;
        if (b) {
            var act = b.getAttribute('data-ct-act');
            if (act === 'clause') { insert('\n' + nextNo() + '. '); }
            else if (act === 'rule') { insert(RULE); }
            else if (act === 'sign') { insert(SIGN); }
            else if (act === 'reset') { ta.focus(); ta.select(); if (!document.execCommand('insertText', false, cfg.active)) { ta.value = cfg.active; } update(); }
            else if (act === 'replace') {
                var f = find.value; if (!f) { return; }
                var n = ta.value.split(f).length - 1;
                if (n) { ta.focus(); ta.select(); if (!document.execCommand('insertText', false, ta.value.split(f).join(repl.value))) { ta.value = ta.value.split(f).join(repl.value); } update(); }
                found.textContent = n + ' مورد جایگزین شد';
            }
            return;
        }
        var l = e.target.closest ? e.target.closest('[data-ct-load]') : null;
        if (l) {
            var t = document.querySelector('template[data-ct-body="' + l.getAttribute('data-ct-load') + '"]');
            if (t) { ta.focus(); ta.select(); var txt = t.content.textContent; if (!document.execCommand('insertText', false, txt)) { ta.value = txt; } update(); ta.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
        }
    });
    update();
})();
