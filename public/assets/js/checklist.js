// تیک‌زدن موردهای چک‌لیست (AJAX) و به‌روزرسانی نوار پیشرفت
(function () {
    'use strict';
    document.querySelectorAll('[data-checklists]').forEach(function (box) {
        var csrf = box.querySelector('input[name="_csrf"]');
        box.addEventListener('change', function (e) {
            var cb = e.target;
            if (!cb.matches || !cb.matches('[data-cl-item]')) { return; }
            var cl = cb.closest('[data-cl]'), msg = cl.querySelector('[data-cl-msg]');
            var fd = new FormData();
            fd.append('_csrf', csrf ? csrf.value : ''); fd.append('list', cl.getAttribute('data-cl')); fd.append('scope', cl.getAttribute('data-scope'));
            fd.append('ref', cl.getAttribute('data-ref')); fd.append('item', cb.getAttribute('data-cl-item')); fd.append('done', cb.checked ? '1' : '0');
            cb.disabled = true;
            fetch('/checklists/toggle', { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.json().catch(function () { return { ok: false, error: 'پاسخ نامعتبر از سرور.' }; }); })
                .then(function (j) {
                    cb.disabled = false;
                    if (!j.ok) { cb.checked = !cb.checked; msg.hidden = false; msg.textContent = j.error || 'ثبت نشد.'; return; }
                    msg.hidden = true;
                    cl.querySelector('progress').value = j.total ? Math.round(j.done * 100 / j.total) : 0;
                    cl.querySelector('[data-cl-done]').textContent = String(j.done);
                })
                .catch(function () { cb.disabled = false; cb.checked = !cb.checked; msg.hidden = false; msg.textContent = 'ارتباط با سرور برقرار نشد.'; });
        });
    });
})();
