// آپلود تکه‌ای فایل ورودی داده: مستقل از upload_max_filesize/post_max_size هاست و بدون سقف حجم از سوی برنامه
(function () {
    'use strict';
    var form = document.querySelector('form[data-ex-chunk]');
    if (!form || !window.fetch || !window.FormData || !File.prototype.slice) { return; }
    var chunkSize = parseInt(form.getAttribute('data-ex-chunk'), 10) || 524288;
    var maxBytes = parseInt(form.getAttribute('data-ex-max'), 10) || 104857600;
    var input = form.querySelector('input[type=file]');
    var bar = form.querySelector('[data-ex-bar]');
    var status = form.querySelector('[data-ex-status]');
    var btn = form.querySelector('button[type=submit]');
    var csrf = form.querySelector('input[name="_csrf"]');
    var uid = form.querySelector('input[name=upload_id]');
    function say(msg, bad) { status.hidden = false; status.textContent = msg; status.className = 'hint' + (bad ? ' is-error' : ''); }
    function hex32() {
        var a = new Uint8Array(16); (window.crypto || window.msCrypto).getRandomValues(a);
        return Array.prototype.map.call(a, function (b) { return ('0' + b.toString(16)).slice(-2); }).join('');
    }
    function post(url, fd, tries) {
        return fetch(url, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json().catch(function () { return { ok: false, error: 'پاسخ نامعتبر از سرور (کد ' + r.status + ').' }; }); })
            .catch(function () { return { ok: false, error: 'قطع ارتباط با سرور.', net: true }; })
            .then(function (j) {
                if (!j.ok && j.net && tries > 1) { return new Promise(function (res) { setTimeout(res, 1500); }).then(function () { return post(url, fd, tries - 1); }); }
                return j;
            });
    }
    form.addEventListener('submit', function (ev) {
        var file = input.files && input.files[0];
        if (!file) { return; }
        ev.preventDefault();
        if (file.size < 1 || file.size > maxBytes) { say('حداکثر حجم مجاز هر فایل ۱۰۰ مگابایت است.', true); return; }
        if (btn.disabled) { return; }
        var id = hex32(), n = Math.max(1, Math.ceil(file.size / chunkSize)), i = 0;
        btn.disabled = true; bar.hidden = false; bar.value = 0;
        function fail(msg) { btn.disabled = false; say(msg, true); }
        function next() {
            if (i >= n) {
                say('در حال چسباندن فایل…', false);
                var fd = new FormData(); fd.append('_csrf', csrf.value); fd.append('id', id); fd.append('n', String(n)); fd.append('size', String(file.size));
                post('/exchange/finish', fd, 1).then(function (j) {
                    if (!j.ok) { fail(j.error || 'آپلود ناموفق بود.'); return; }
                    say('آپلود کامل شد؛ در حال پردازش (برای فایل بزرگ ممکن است چند دقیقه طول بکشد)…', false);
                    uid.value = id; input.removeAttribute('name'); input.disabled = true;
                    form.submit();
                });
                return;
            }
            var fd2 = new FormData();
            fd2.append('_csrf', csrf.value); fd2.append('id', id); fd2.append('i', String(i)); fd2.append('n', String(n));
            fd2.append('part', file.slice(i * chunkSize, Math.min(file.size, (i + 1) * chunkSize)), 'part.bin');
            post('/exchange/chunk', fd2, 3).then(function (j) {
                if (!j.ok) { fail(j.error || 'آپلود ناموفق بود.'); return; }
                i++; bar.value = Math.round(i * 100 / n);
                say('در حال آپلود… ' + bar.value + '٪', false);
                next();
            });
        }
        say('شروع آپلود…', false);
        next();
    });
})();
