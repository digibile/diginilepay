/* اعتبارسنجی سمت کاربر برای فرم‌های data-guard: فقط‌عدد بودن، خطای قرمز کنار هر کادر، بدون پاک شدن مقدارها؛ تایمر اعتبار کد (CSP-safe) */
(function () {
    'use strict';
    var P = { '۰': '0', '۱': '1', '۲': '2', '۳': '3', '۴': '4', '۵': '5', '۶': '6', '۷': '7', '۸': '8', '۹': '9', '٠': '0', '١': '1', '٢': '2', '٣': '3', '٤': '4', '٥': '5', '٦': '6', '٧': '7', '٨': '8', '٩': '9' };
    function latin(s) { return String(s).replace(/[۰-۹٠-٩]/g, function (c) { return P[c]; }); }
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
        nid: [nid, 'کد ملی معتبر نیست (۱۰ رقم، فقط عدد).'],
        mobile: [function (v) { return /^09\d{9}$/.test(v); }, 'شماره موبایل باید با 09 شروع شود و 11 رقم باشد.'],
        phone: [function (v) { return /^0\d{9,10}$/.test(v); }, 'تلفن را با کد شهر وارد کنید.'],
        postal: [function (v) { return /^\d{10}$/.test(v); }, 'کد پستی باید 10 رقم باشد.'],
        iban: [iban, 'شبا معتبر نیست (IR و 24 رقم).'],
        email: [function (v) { return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v); }, 'ایمیل معتبر نیست.'],
        code: [function (v) { return /^\d{6}$/.test(v); }, 'کد باید ۶ رقم باشد.'],
        pass: [function (v) { return v.length >= 8 && /[A-Za-z]/.test(v) && /\d/.test(v); }, 'رمز باید حداقل 8 نویسه و شامل حرف و عدد باشد.']
    };
    var DIGIT_RULES = { nid: 1, mobile: 1, phone: 1, postal: 1, code: 1 };

    function field(el) { return el.closest('.field'); }
    function msg(el) {
        var f = field(el); if (!f) { return null; }
        var n = f.querySelector('.field__msg');
        if (!n) { n = document.createElement('small'); n.className = 'field__msg'; n.setAttribute('aria-live', 'polite'); f.appendChild(n); }
        return n;
    }
    function mark(el, text) {
        var f = field(el), n = msg(el); if (!f) { return; }
        f.classList.toggle('is-bad', text !== ''); f.classList.remove('is-ok');
        if (n) { n.textContent = text; }
        if (text !== '') { el.setAttribute('aria-invalid', 'true'); } else { el.removeAttribute('aria-invalid'); }
    }
    /** @return string پیام خطا یا '' */
    function problem(el, form) {
        if (el.disabled || el.type === 'hidden') { return ''; }
        var v = el.type === 'checkbox' ? (el.checked ? '1' : '') : (el.type === 'password' ? el.value : latin(el.value).trim());
        if (el.required && v === '') { return el.getAttribute('data-msg-required') || 'این کادر را پر کنید.'; }
        if (v === '') { return ''; }
        var key = el.getAttribute('data-v');
        if (key && RULES[key] && !RULES[key][0](v)) { return RULES[key][1]; }
        var same = el.getAttribute('data-same');
        if (same) { var o = form.querySelector('[name="' + same + '"]'); if (o && o.value !== el.value) { return 'رمز عبور و تکرار آن یکسان نیست.'; } }
        if (el.minLength > 0 && v.length < el.minLength && el.type !== 'checkbox') { return 'حداقل ' + el.minLength + ' نویسه لازم است.'; }
        return '';
    }

    function initForm(form) {
        var els = Array.prototype.slice.call(form.querySelectorAll('input.input, select.input, textarea.input, input[type=checkbox][required]'));
        els.forEach(function (el) {
            var key = el.getAttribute('data-v');
            var digits = el.hasAttribute('data-digits') || (key && DIGIT_RULES[key] && el.type !== 'password');
            if (digits) {
                el.addEventListener('input', function () {
                    var c = latin(el.value).replace(/\D+/g, '');
                    if (el.maxLength > 0) { c = c.slice(0, el.maxLength); }
                    if (c !== el.value) { if (window.dbpSetVal) { window.dbpSetVal(el, c); } else { el.value = c; } }
                });
                // چسباندن (paste) آزاد است؛ متن چسبانده‌شده تمیز می‌شود (ارقام فارسی ← لاتین، حذف فاصله و نویسه‌ی اضافه)
                el.addEventListener('paste', function (e) {
                    var t = (e.clipboardData || window.clipboardData);
                    if (!t) { return; }
                    var c = latin(t.getData('text')).replace(/\D+/g, '');
                    e.preventDefault();
                    var s = el.selectionStart || 0, en = el.selectionEnd || 0;
                    var nv = el.value.slice(0, s) + c + el.value.slice(en);
                    el.value = el.maxLength > 0 ? nv.slice(0, el.maxLength) : nv;
                    el.dispatchEvent(new Event('input', { bubbles: true }));
                });
            }
            var live = function () { var f = field(el); if (f && f.classList.contains('is-bad')) { mark(el, problem(el, form)); } };
            el.addEventListener('input', live); el.addEventListener('change', live);
            el.addEventListener('blur', function () { if (el.value !== '') { mark(el, problem(el, form)); } });
        });
        form.addEventListener('submit', function (e) {
            var first = null;
            els.forEach(function (el) {
                var p = problem(el, form);
                mark(el, p);
                if (p !== '' && !first) { first = el; }
            });
            if (first) { e.preventDefault(); first.focus(); if (first.scrollIntoView) { first.scrollIntoView({ block: 'center', behavior: 'smooth' }); } }
        });
        // خطاهای رندرشده از سرور: روی اولین کادر قرمز برو
        var bad = form.querySelector('.field.is-bad .input, .field.is-bad input');
        if (bad && !bad.value) { try { bad.focus(); } catch (e) { /* ignore */ } } else if (bad) { try { bad.focus(); bad.select && bad.select(); } catch (e2) { /* ignore */ } }
    }
    document.querySelectorAll('form[data-guard]').forEach(initForm);

    // تایمر «اعتبار کد» (۵ دقیقه) — جدا از شمارنده‌ی «ارسال دوباره» (۶۰ ثانیه)
    var t = document.querySelector('[data-expire]');
    if (t) {
        var left = parseInt(t.getAttribute('data-expire'), 10) || 0, lab = t.querySelector('[data-expire-label]');
        if (left > 0 && lab) {
            var iv = setInterval(function () {
                left -= 1;
                if (left <= 0) { clearInterval(iv); t.innerHTML = '<b class="reg-timer__off">کد منقضی شد؛ «ارسال دوباره‌ی کد» را بزنید.</b>'; return; }
                var m = Math.floor(left / 60), s = left % 60;
                lab.textContent = m + ':' + (s < 10 ? '0' : '') + s;
            }, 1000);
        }
    }
})();
