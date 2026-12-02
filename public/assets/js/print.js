/* صفحه‌ی چاپ: دکمه‌های چاپ/بستن (CSP-safe) */
(function () {
    'use strict';
    document.addEventListener('click', function (e) {
        var t = e.target.closest ? e.target.closest('[data-print],[data-close]') : null;
        if (!t) { return; }
        if (t.hasAttribute('data-print')) { window.print(); } else if (window.history.length > 1) { window.history.back(); } else { window.close(); }
    });
    if (/[?&]auto=1\b/.test(location.search)) { setTimeout(function () { window.print(); }, 400); }
})();
