// تنظیمات ارتباطات: کپی آدرس‌ها و ساخت کلید تصادفی (کلید فقط در مرورگر ساخته می‌شود و تا «ذخیره» به سرور نمی‌رود)
(function () {
    'use strict';
    document.addEventListener('click', function (e) {
        var c = e.target.closest('[data-copy]');
        if (c) {
            var src = c.parentNode.querySelector('[data-copy-src]');
            if (!src) { return; }
            var done = function () { c.textContent = 'کپی شد'; setTimeout(function () { c.textContent = 'کپی'; }, 1500); };
            var fallback = function () {
                var r = document.createRange(); r.selectNodeContents(src);
                var s = window.getSelection(); s.removeAllRanges(); s.addRange(r);
                try { document.execCommand('copy'); done(); } catch (err) { /* کاربر دستی کپی کند */ }
            };
            if (navigator.clipboard && navigator.clipboard.writeText) { navigator.clipboard.writeText(src.textContent.trim()).then(done, fallback); } else { fallback(); }
            return;
        }
        var g = e.target.closest('[data-gen]');
        if (g) {
            var id = g.getAttribute('data-gen'), input = document.getElementById(id);
            if (!input || !window.crypto || !crypto.getRandomValues) { return; }
            var a = new Uint8Array(20); crypto.getRandomValues(a);
            input.type = 'text';
            input.value = Array.prototype.map.call(a, function (x) { return ('0' + x.toString(16)).slice(-2); }).join('');
            input.select();
            var note = document.querySelector('[data-gen-note="' + id + '"]');
            if (note) { note.hidden = false; }
        }
    });
})();
