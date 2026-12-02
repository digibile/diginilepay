/* فرم‌ها: اعتبارسنجی زنده، قالب‌بندی پول، نوار عملیات چسبان، هشدار تغییرات ذخیره‌نشده، پرش بین بخش‌ها (CSP-safe) */
(function () {
    'use strict';
    var P2L = { '۰': '0', '۱': '1', '۲': '2', '۳': '3', '۴': '4', '۵': '5', '۶': '6', '۷': '7', '۸': '8', '۹': '9', '٠': '0', '١': '1', '٢': '2', '٣': '3', '٤': '4', '٥': '5', '٦': '6', '٧': '7', '٨': '8', '٩': '9' };
    function latin(s) { return String(s).replace(/[۰-۹٠-٩]/g, function (c) { return P2L[c]; }); }

    function nid(v) {
        if (!/^\d{10}$/.test(v) || /^(\d)\1{9}$/.test(v)) { return false; }
        var s = 0, i;
        for (i = 0; i < 9; i++) { s += parseInt(v.charAt(i), 10) * (10 - i); }
        var r = s % 11, c = parseInt(v.charAt(9), 10);
        return r < 2 ? c === r : c === 11 - r;
    }
    function iban(v) {
        v = v.toUpperCase().replace(/\s+/g, '');
        if (!/^IR\d{24}$/.test(v)) { return false; }
        var r = v.slice(4) + '1827' + v.slice(2, 4), rem = 0, i;
        for (i = 0; i < r.length; i++) { rem = (rem * 10 + parseInt(r.charAt(i), 10)) % 97; }
        return rem === 1;
    }
    var RULES = {
        nid: [nid, 'کد ملی معتبر نیست'],
        mobile: [function (v) { return /^09\d{9}$/.test(v); }, 'باید با 09 شروع شود و 11 رقم باشد'],
        phone: [function (v) { return /^0\d{9,10}$/.test(v); }, 'تلفن را با کد شهر وارد کنید'],
        iban: [iban, 'شبا معتبر نیست (IR و 24 رقم)'],
        postal: [function (v) { return /^\d{10}$/.test(v); }, 'کد پستی باید 10 رقم باشد'],
        economic: [function (v) { return /^\d{10,14}$/.test(v); }, 'کد اقتصادی 10 تا 14 رقم است'],
        email: [function (v) { return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v); }, 'ایمیل معتبر نیست']
    };
    function ruleFor(el) {
        var n = el.name || '';
        if (el.dataset.v) { return el.dataset.v; }
        if (/(^|_)national_code$/.test(n)) { return 'nid'; }
        if (/(^|_)mobile$/.test(n)) { return 'mobile'; }
        if (/(^|_)phone$/.test(n)) { return 'phone'; }
        if (n === 'iban') { return 'iban'; }
        if (/postal/.test(n)) { return 'postal'; }
        if (/economic/.test(n)) { return 'economic'; }
        if (el.type === 'email' || n === 'email') { return 'email'; }
        return '';
    }
    function note(el) {
        var f = el.closest('.field');
        if (!f) { return null; }
        var n = f.querySelector('.field__msg');
        if (!n) { n = document.createElement('small'); n.className = 'field__msg'; n.setAttribute('aria-live', 'polite'); f.appendChild(n); }
        return n;
    }
    function check(el) {
        var key = ruleFor(el), f = el.closest('.field');
        if (el.disabled) { return; }
        if (!key || !RULES[key] || !f) { return; }
        var v = latin(el.value).trim();
        f.classList.remove('is-ok', 'is-bad');
        var n = note(el);
        if (v === '') { n.textContent = ''; return; }
        if (RULES[key][0](v)) { f.classList.add('is-ok'); n.textContent = ''; }
        else { f.classList.add('is-bad'); n.textContent = RULES[key][1]; }
    }

    function init(form) {
        var fields = form.querySelectorAll('input.input, textarea.input, select.input');
        var snapshot = '';
        function state() {
            var o = [];
            fields.forEach(function (x) { if (!x.disabled && x.type !== 'hidden' && x.type !== 'file') { o.push(x.name + '=' + x.value); } });
            return o.join('&');
        }
        snapshot = state();
        var dirty = false, submitting = false;

        fields.forEach(function (el) {
            var key = ruleFor(el);
            if (key && RULES[key]) {
                el.addEventListener('input', function () {
                    var p = latin(el.value);
                    if (p !== el.value) { if (window.dbpSetVal) { window.dbpSetVal(el, p); } else { el.value = p; } }
                    check(el);
                });
                el.addEventListener('blur', function () { check(el); });
                if (el.value) { check(el); }
            }
            if (el.hasAttribute('data-money')) {
                var h = document.createElement('small'); h.className = 'fmoney';
                el.closest('.field') && el.closest('.field').insertBefore(h, el.closest('.field').querySelector('.field__msg'));
                var upd = function () {
                    var n = parseInt(latin(el.value).replace(/[^\d]/g, ''), 10) || 0;
                    h.textContent = n > 0 ? 'معادل ' + Math.round(n / 10).toLocaleString('en-US') + ' تومان' : '';
                };
                el.addEventListener('input', upd); upd();
            }
            if (el.tagName === 'TEXTAREA' && el.maxLength > 0 && !el.closest('.field').querySelector('.fcount')) {
                var c = document.createElement('small'); c.className = 'fcount';
                el.closest('.field') && el.closest('.field').appendChild(c);
                var u = function () { c.textContent = el.value.length + ' / ' + el.maxLength; };
                el.addEventListener('input', u); u();
            }
        });

        var bar = form.querySelector('.form__actions');
        if (bar) {
            var tag = document.createElement('span'); tag.className = 'form__dirty'; tag.hidden = true; tag.textContent = 'تغییرات ذخیره‌نشده';
            bar.insertBefore(tag, bar.firstChild);
            var refresh = function () { dirty = state() !== snapshot; tag.hidden = !dirty; bar.classList.toggle('is-dirty', dirty); };
            form.addEventListener('input', refresh); form.addEventListener('change', refresh);
        }
        window.addEventListener('beforeunload', function (e) { if (dirty && !submitting) { e.preventDefault(); e.returnValue = ''; } });

        form.addEventListener('submit', function (e) {
            if (!form.checkValidity()) { return; }
            if (submitting) { e.preventDefault(); return; }
            submitting = true;
            var b = form.querySelector('button[type=submit].btn--primary');
            if (b) { setTimeout(function () { if (e.defaultPrevented) { submitting = false; return; } b.classList.add('is-loading'); b.setAttribute('aria-busy', 'true'); b.disabled = true; }, 0); }
        });
        form.addEventListener('invalid', function (e) {
            var f = e.target.closest && e.target.closest('.field'); if (f) { f.classList.add('is-bad'); }
        }, true);

        // پرش بین بخش‌ها
        var sets = form.querySelectorAll('[data-fset], fieldset.fset');
        if (sets.length > 2) {
            var nav = document.createElement('nav'); nav.className = 'form-jump'; nav.setAttribute('aria-label', 'بخش‌های فرم');
            sets.forEach(function (s, i) {
                var lg = s.querySelector('legend, .fset__title'); if (!lg) { return; }
                s.id = s.id || 'sec' + i;
                var a = document.createElement('a'); a.href = '#' + s.id; a.textContent = lg.textContent; a.dataset.sec = s.id;
                nav.appendChild(a);
            });
            form.insertBefore(nav, form.firstChild);
            if ('IntersectionObserver' in window) {
                var io = new IntersectionObserver(function (es) {
                    es.forEach(function (en) {
                        if (en.isIntersecting) {
                            nav.querySelectorAll('a').forEach(function (a) { a.classList.toggle('is-on', a.dataset.sec === en.target.id); });
                        }
                    });
                }, { rootMargin: '-20% 0px -70% 0px' });
                sets.forEach(function (s) { io.observe(s); });
            }
        }
    }
    window.dbpInitForms = function (root) { (root || document).querySelectorAll('form.form').forEach(init); };
    window.dbpInitForms(document);
})();
