/* کادرها: دکمه‌ی پاک‌کردن (×)، حفظ جای مکان‌نما هنگام پاکسازی ارقام، کیبورد مناسب موبایل، و بازگردانی دکمه‌های «در حال ارسال» (CSP-safe) */
(function () {
    'use strict';
    var D = document;
    var SKIP_TYPES = /^(password|hidden|file|checkbox|radio|color|range|date|datetime-local|time|month|week|submit|button|reset|image)$/;

    // مقدار جدید را می‌گذارد و مکان‌نما را بر اساس «تعداد نویسه‌های معنی‌دار» قبل از آن حفظ می‌کند
    function setKeep(el, nv) {
        if (el.value === nv) { return; }
        var pos = el.selectionStart, sig = 0, i;
        var focused = D.activeElement === el;
        if (focused && pos !== null) {
            for (i = 0; i < pos; i++) { if (/[0-9۰-۹٠-٩A-Za-z]/.test(el.value.charAt(i))) { sig++; } }
        }
        el.value = nv;
        if (focused && pos !== null) {
            var n = 0, p = nv.length;
            if (sig === 0) { p = 0; } else { for (i = 0; i < nv.length; i++) { if (/[0-9A-Za-z]/.test(nv.charAt(i))) { n++; if (n === sig) { p = i + 1; break; } } } }
            try { el.setSelectionRange(p, p); } catch (e) { /* type=email/number */ }
        }
    }
    window.dbpSetVal = setKeep;

    function eligible(el) {
        if (!el || el.tagName !== 'INPUT') { return false; }
        var t = (el.getAttribute('type') || 'text').toLowerCase();
        if (SKIP_TYPES.test(t) || el.readOnly || el.disabled || el.hasAttribute('data-noclear')) { return false; }
        if (el.closest('.captcha, .fb-search, [data-noclear]')) { return false; }
        return true;
    }

    // کیبورد مناسب موبایل
    function keyboard(el) {
        if (el.hasAttribute('inputmode')) { return; }
        var n = (el.name || '') + ' ' + (el.getAttribute('data-v') || '');
        if (/mobile|phone|tel/i.test(n)) { el.setAttribute('inputmode', 'tel'); }
        else if (el.hasAttribute('data-money') || el.hasAttribute('data-digits') || /national_code|postal|economic|amount|price|otp|captcha|code\b|nid|iban_/i.test(n)) { el.setAttribute('inputmode', 'numeric'); }
        else if (el.type === 'email') { el.setAttribute('inputmode', 'email'); }
        if (/mobile|phone|national_code|postal|otp|captcha|iban/i.test(n) && !el.hasAttribute('autocomplete')) { el.setAttribute('autocomplete', /mobile|phone/.test(n) ? 'tel' : 'off'); }
    }

    var P2L = { '۰': '0', '۱': '1', '۲': '2', '۳': '3', '۴': '4', '۵': '5', '۶': '6', '۷': '7', '۸': '8', '۹': '9', '٠': '0', '١': '1', '٢': '2', '٣': '3', '٤': '4', '٥': '5', '٦': '6', '٧': '7', '٨': '8', '٩': '9' };
    function digitsOnly(v) { return String(v).replace(/[۰-۹٠-٩]/g, function (c) { return P2L[c]; }).replace(/\D+/g, ''); }
    // فیلدهای فقط‌رقمی: ارقام فارسی ← لاتین و حذف هر نویسه‌ی غیررقم، بدون پریدن مکان‌نما
    function strict(el) {
        if (el.__dg || el.type === 'password' || el.type === 'number') { return; }
        var n = (el.name || '');
        if (!(el.hasAttribute('data-digits') || /(^|_)(mobile|phone|national_code|postal_code|postal|economic_code|otp|captcha)$/.test(n))) { return; }
        el.__dg = true;
        el.addEventListener('input', function () {
            var c = digitsOnly(el.value);
            if (el.maxLength > 0) { c = c.slice(0, el.maxLength); }
            setKeep(el, c);
        });
        if (el.value) { var c0 = digitsOnly(el.value); if (el.maxLength > 0) { c0 = c0.slice(0, el.maxLength); } if (c0 !== el.value) { el.value = c0; } }
    }

    function attach(el) {
        if (el.tagName === 'INPUT') { strict(el); }
        if (el.__clr || !eligible(el)) { return; }
        el.__clr = true;
        keyboard(el);
        var host = el.parentElement;
        if (!host) { return; }
        if (getComputedStyle(host).position === 'static') { host.classList.add('ifx-host'); }
        var b = D.createElement('button');
        b.type = 'button'; b.className = 'ifx-clear'; b.tabIndex = -1; b.hidden = true;
        b.setAttribute('aria-label', 'پاک‌کردن کادر'); b.title = 'پاک‌کردن';
        b.innerHTML = '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>';
        el.insertAdjacentElement('afterend', b);
        el.classList.add('has-clear');
        function place() {
            var rtl = getComputedStyle(el).direction === 'rtl';
            var top = el.offsetTop + (el.offsetHeight - 28) / 2;
            b.style.top = Math.max(0, top) + 'px';
            if (rtl) { b.style.left = (el.offsetLeft + 8) + 'px'; b.style.right = 'auto'; }
            else { b.style.left = (el.offsetLeft + el.offsetWidth - 36) + 'px'; b.style.right = 'auto'; }
        }
        function sync() { var show = el.value !== '' && !el.disabled && !el.readOnly; b.hidden = !show; if (show) { place(); } }
        el.addEventListener('input', sync); el.addEventListener('change', sync); el.addEventListener('focus', sync);
        W.addEventListener('resize', function () { if (!b.hidden) { place(); } });
        // pointerdown تا کادر فوکوس را از دست ندهد و در موبایل با یک لمس کار کند
        b.addEventListener('pointerdown', function (e) { e.preventDefault(); });
        b.addEventListener('click', function (e) {
            e.preventDefault();
            el.value = '';
            el.dispatchEvent(new Event('input', { bubbles: true }));
            el.dispatchEvent(new Event('change', { bubbles: true }));
            try { el.focus(); } catch (er) { /* ignore */ }
            sync();
        });
        sync();
        // کادرهایی که بعداً با اسکریپت مقدار می‌گیرند
        setTimeout(sync, 300);
    }
    var W = window;
    function scan(root) { (root || D).querySelectorAll('input').forEach(attach); }
    if (D.readyState === 'loading') { D.addEventListener('DOMContentLoaded', function () { scan(); }); } else { scan(); }
    // محتوای پویا (مودال‌ها و ...)
    if (W.MutationObserver) {
        var t = null;
        new MutationObserver(function () { clearTimeout(t); t = setTimeout(function () { scan(); }, 80); }).observe(D.documentElement, { childList: true, subtree: true });
    }

    // برگشت با دکمه‌ی «بازگشت» مرورگر/موبایل (bfcache): دکمه‌ها نباید «در حال ارسال» و قفل بمانند
    function reset() {
        D.querySelectorAll('.btn.is-loading, button[aria-busy="true"]').forEach(function (b) { b.classList.remove('is-loading'); b.removeAttribute('aria-busy'); b.disabled = false; });
    }
    W.addEventListener('pageshow', function (e) { if (e.persisted) { reset(); } });
    // پشتیبان: اگر ارسال بیش از ۲۰ ثانیه طول کشید (شبکه ضعیف/خطا)، دکمه را آزاد کن
    D.addEventListener('submit', function (e) {
        if (e.defaultPrevented) { return; }
        setTimeout(function () { reset(); }, 20000);
    });
})();
