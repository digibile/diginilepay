// دکمه‌ی هوش مصنوعی خودکار: زیر هر فیلد متنی چندخطی پنل که نوار اختصاصی ندارد، نوار «تولید/بهبود» اضافه می‌شود.
(function () {
    'use strict';
    var tpl = document.getElementById('ai-auto-tpl');
    if (!tpl || !tpl.content) { return; }
    var n = 0;
    function attach(root) {
        root.querySelectorAll('textarea:not([data-no-ai]):not([data-ai-auto])').forEach(function (ta) {
            ta.setAttribute('data-ai-auto', '1');
            if (ta.disabled || ta.readOnly || ta.closest('.ai') || ta.closest('[data-no-ai]')) { return; }
            var host = ta.closest('.field') || ta.parentNode;
            if (host.querySelector('.ai')) { return; }
            if (!ta.id) { ta.id = 'aiauto_' + (++n); }
            var box = tpl.content.firstElementChild;
            if (!box) { return; }
            box = box.cloneNode(true);
            var lab = host.querySelector('label');
            box.setAttribute('data-ai-target', '#' + ta.id);
            box.setAttribute('data-ai-label', lab ? lab.textContent.trim().slice(0, 80) : 'فیلد متنی');
            if (ta.maxLength > 0 && ta.maxLength < 100000) { box.setAttribute('data-ai-max', String(Math.min(ta.maxLength, 1500))); }
            host.appendChild(box);
        });
    }
    attach(document);
    document.addEventListener('dbp:content', function (e) { attach(e.target || document); });
    new MutationObserver(function (m) {
        m.forEach(function (r) { r.addedNodes.forEach(function (x) { if (x.nodeType === 1) { attach(x); } }); });
    }).observe(document.body, { childList: true, subtree: true });
})();
