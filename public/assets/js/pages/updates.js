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
    var activeUploadId = '';
    var reset = document.createElement('button');
    reset.type = 'button'; reset.className = 'btn btn--secondary'; reset.textContent = 'آپلود فایل جدید';
    reset.hidden = true; reset.setAttribute('data-keep-label', '');
    btn.insertAdjacentElement('afterend', reset);
    input.addEventListener('change', function () {
        reset.hidden = !(input.files && input.files.length);
        btn.disabled = false; btn.textContent = 'بررسی بسته';
        if (input.files && input.files.length) { bar.value = 0; bar.hidden = true; say('فایل جدید انتخاب شد؛ آماده‌ی آپلود است.', false); }
    });
    function abortUpload() {
        if (!activeUploadId || !csrf) { return; }
        var fd = new FormData(); fd.append('_csrf', csrf.value); fd.append('id', activeUploadId);
        post('/updates/abort', fd, 1);
        activeUploadId = '';
    }
    reset.addEventListener('click', function () {
        abortUpload();
        input.value = '';
        bar.value = 0; bar.hidden = true;
        status.hidden = true; status.textContent = '';
        reset.hidden = true; btn.disabled = false;
        btn.textContent = 'بررسی بسته';
        input.focus();
    });
    function say(msg, bad) {
        status.hidden = false; status.textContent = msg;
        status.className = 'hint' + (bad ? ' is-error' : '');
    }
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
        if (btn.disabled) { return; }
        if (file.size > maxMb * 1048576) { reset.hidden = false; say('حجم فایل از سقف ' + maxMb + ' مگابایت بیشتر است. فایل دیگری انتخاب کنید.', true); return; }
        if (!/\.zip$/i.test(file.name)) { reset.hidden = false; say('فقط فایل ZIP مجاز است. فایل دیگری انتخاب کنید.', true); return; }
        reset.hidden = true; var id = hex32(), n = Math.max(1, Math.ceil(file.size / chunkSize)), i = 0;
        btn.disabled = true; bar.hidden = false; bar.value = 0;
        activeUploadId = id;
        function fail(msg) { abortUpload(); btn.disabled = false; reset.hidden = false; btn.textContent = 'تلاش دوباره'; say(msg, true); }
        function next() {
            if (i >= n) {
                say('در حال چسباندن و بررسی بسته…', false);
                var fd = new FormData(); fd.append('_csrf', csrf.value); fd.append('id', id); fd.append('n', String(n)); fd.append('size', String(file.size));
                post('/updates/finish', fd, 1).then(function (j) {
                    if (j.ok && j.redirect) { activeUploadId = ''; window.location.href = j.redirect; } else { fail(j.error || 'بررسی بسته ناموفق بود.'); }
                });
                return;
            }
            var fd2 = new FormData();
            fd2.append('_csrf', csrf.value); fd2.append('id', id); fd2.append('i', String(i)); fd2.append('n', String(n));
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
