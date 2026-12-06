// آپلود تکه‌ای بسته‌ی بروزرسانی: مستقل از سقف upload_max_filesize/post_max_size هاست
(function () {
    'use strict';
    var form = document.querySelector('form[data-upd-chunk]');
    if (!form || !window.fetch || !window.FormData || !File.prototype.slice) { return; }
    var chunkSize = parseInt(form.getAttribute('data-upd-chunk'), 10) || 1048576;
    var maxMb = parseInt(form.getAttribute('data-upd-max'), 10) || 3000;
    var input = form.querySelector('input[type=file]');
    var bar = form.querySelector('[data-upd-bar]');
    var status = form.querySelector('[data-upd-status]');
    var btn = form.querySelector('button[type=submit]');
    var csrf = form.querySelector('input[name="_csrf"]');
    function say(msg, bad) {
        status.hidden = false; status.textContent = msg;
        status.className = 'hint' + (bad ? ' is-error' : '');
    }
    function hex32() {
        var cryptoApi = window.crypto || window.msCrypto;
        if (!cryptoApi || !cryptoApi.getRandomValues) { throw new Error('مرورگر امکان ساخت شناسه امن برای آپلود را ندارد.'); }
        var a = new Uint8Array(16); cryptoApi.getRandomValues(a);
        return Array.prototype.map.call(a, function (b) { return ('0' + b.toString(16)).slice(-2); }).join('');
    }
    function post(url, fd, tries) {
        return fetch(url, { method: 'POST', body: fd, credentials: 'same-origin', redirect: 'follow', cache: 'no-store', headers: { 'Accept': 'application/json' } })
            .then(function (r) {
                return r.text().then(function (body) {
                    var type = (r.headers.get('content-type') || '').toLowerCase();
                    var target = (r.url || '').toLowerCase();
                    if (r.redirected && (target.indexOf('/login') !== -1 || target.indexOf('/auth') !== -1)) {
                        return { ok: false, error: 'نشست ورود منقضی شده یا درخواست به صفحه ورود هدایت شده است. صفحه را تازه‌سازی کنید، دوباره وارد شوید و آپلود را از ابتدا انجام دهید.' };
                    }
                    try {
                        var data = JSON.parse(body);
                        if (!data || typeof data !== 'object' || typeof data.ok === 'undefined') { throw new Error('invalid JSON shape'); }
                        data.httpStatus = r.status;
                        data.retryable = r.status === 408 || r.status === 425 || r.status === 429 || r.status >= 500;
                        if (!r.ok && !data.error) { data.error = 'خطای HTTP ' + r.status + ' در ' + url; }
                        return data;
                    } catch (e) {
                        var snippet = String(body || '').replace(/\\s+/g, ' ').replace(/<[^>]*>/g, ' ').trim().slice(0, 180);
                        var hint = (type.indexOf('text/html') !== -1 || /<\\s*!doctype|<\\s*html/i.test(body))
                            ? 'سرور به‌جای JSON صفحه HTML برگرداند؛ معمولاً نشست ورود، خطای PHP یا محافظت هاست است.'
                            : 'پاسخ سرور JSON معتبر نیست.';
                        return { ok: false, retryable: r.status === 408 || r.status === 425 || r.status === 429 || r.status >= 500, httpStatus: r.status, error: hint + ' HTTP ' + r.status + '، مسیر: ' + url + (snippet ? '، پاسخ: ' + snippet : '') };
                    }
                });
            })
            .catch(function () { return { ok: false, error: 'ارتباط با سرور قطع شد؛ اتصال اینترنت را بررسی کنید.', net: true }; })
            .then(function (j) {
                if (!j.ok && (j.net || j.retryable) && tries > 1) {
                    var attempt = 4 - tries;
                    var wait = Math.min(8000, 1000 * Math.pow(2, attempt));
                    say('پاسخ موقت سرور دریافت نشد؛ تلاش مجدد ' + (attempt + 1) + ' از 3…', false);
                    return new Promise(function (res) { setTimeout(res, wait); }).then(function () { return post(url, fd, tries - 1); });
                }
                return j;
            });
    }
    form.addEventListener('submit', function (ev) {
        var file = input.files && input.files[0];
        if (!file) { return; }
        ev.preventDefault();
        if (btn.disabled) { return; }
        if (file.size > maxMb * 1048576) { say('حجم فایل از سقف ' + maxMb + ' مگابایت بیشتر است.', true); return; }
        if (!/\.zip$/i.test(file.name)) { say('فقط فایل ZIP مجاز است.', true); return; }
        if (!csrf || !csrf.value) { fail('توکن امنیتی فرم پیدا نشد؛ صفحه را تازه‌سازی کنید و دوباره وارد شوید.'); return; }
        var id;
        try { id = hex32(); } catch (e) { fail(e.message || 'ساخت شناسه امن آپلود ناموفق بود.'); return; }
        var n = Math.max(1, Math.ceil(file.size / chunkSize)), i = 0;
        btn.disabled = true; bar.hidden = false; bar.value = 0;
        function fail(msg) { btn.disabled = false; say(msg, true); }
        function next() {
            if (i >= n) {
                say('در حال چسباندن و بررسی بسته…', false);
                var fd = new FormData(); fd.append('_csrf', csrf.value); fd.append('id', id); fd.append('n', String(n)); fd.append('size', String(file.size));
                post('/updates/finish', fd, 1).then(function (j) {
                    if (j.ok && j.redirect) { window.location.href = j.redirect; } else { fail(j.error || 'بررسی بسته ناموفق بود.'); }
                });
                return;
            }
            var fd2 = new FormData();
            fd2.append('_csrf', csrf.value); fd2.append('id', id); fd2.append('i', String(i)); fd2.append('n', String(n)); fd2.append('size', String(file.size));
            fd2.append('part', file.slice(i * chunkSize, Math.min(file.size, (i + 1) * chunkSize)), 'part.bin');
            post('/updates/chunk', fd2, 3).then(function (j) {
                if (!j.ok) { fail(j.error || 'آپلود ناموفق بود.'); return; }
                i++; bar.value = Math.round(i * 100 / n);
                say('در حال آپلود… ' + bar.value + '٪ (' + i + ' از ' + n + ' تکه)', false);
                next();
            });
        }
        say('شروع آپلود…', false);
        next();
    });
})();
