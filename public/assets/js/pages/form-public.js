// فرم‌های عمومی: نمایش/پنهان‌سازی شرطی، جداکننده‌ی هزارگان مبلغ و تبدیل ارقام فارسی به لاتین هنگام تایپ.
(function () {
    'use strict';
    var map = { '۰': '0', '۱': '1', '۲': '2', '۳': '3', '۴': '4', '۵': '5', '۶': '6', '۷': '7', '۸': '8', '۹': '9', '٠': '0', '١': '1', '٢': '2', '٣': '3', '٤': '4', '٥': '5', '٦': '6', '٧': '7', '٨': '8', '٩': '9' };
    function latin(s) { return s.replace(/[۰-۹٠-٩]/g, function (c) { return map[c]; }); }
    document.querySelectorAll('[data-bform]').forEach(function (form) {
        function vals(id) {
            var out = [];
            form.querySelectorAll('[name="f_' + id + '"],[name="f_' + id + '[]"]').forEach(function (e) { if ((e.type === 'checkbox' || e.type === 'radio') ? e.checked : true) { out.push(e.value); } });
            return out;
        }
        function run() {
            form.querySelectorAll('[data-show-if]').forEach(function (f) {
                var c; try { c = JSON.parse(f.getAttribute('data-show-if')); } catch (e) { return; }
                var v = vals(c.f), filled = v.join('').trim() !== '';
                var on = c.op === 'filled' ? filled : (c.op === 'eq' ? v.indexOf(c.v) > -1 : v.indexOf(c.v) === -1);
                f.hidden = !on;
                f.querySelectorAll('input,select,textarea').forEach(function (i) { if (!on) { i.setAttribute('data-was-required', i.required ? '1' : '0'); i.required = false; } else if (i.getAttribute('data-was-required') === '1') { i.required = true; } });
            });
        }
        form.addEventListener('input', function (e) {
            var t = e.target;
            if (t.matches && t.matches('input[inputmode="numeric"], input[placeholder="1405/01/15"]')) { var p = latin(t.value); if (p !== t.value) { t.value = p; } }
            if (t.hasAttribute && t.hasAttribute('data-thousands')) { var d = latin(t.value).replace(/\D/g, ''); t.value = d.replace(/\B(?=(\d{3})+(?!\d))/g, ','); }
            run();
        });
        form.addEventListener('change', run);
        form.addEventListener('submit', function () { form.querySelectorAll('[data-thousands]').forEach(function (t) { t.value = t.value.replace(/,/g, ''); }); });
        run();
        // چندمرحله‌ای
        var steps = [].slice.call(form.querySelectorAll('[data-step]'));
        if (steps.length > 1) {
            var cur = 0, submit = form.querySelector('button[type="submit"]');
            var bar = document.createElement('ol'); bar.className = 'bf-progress';
            steps.forEach(function (s, i) { var li = document.createElement('li'); li.textContent = (i + 1) + '. ' + (s.getAttribute('data-title') || 'مرحله ' + (i + 1)); bar.appendChild(li); });
            steps[0].parentNode.insertBefore(bar, steps[0]);
            var nav = document.createElement('div'); nav.className = 'bf-nav';
            var prev = document.createElement('button'); prev.type = 'button'; prev.className = 'btn btn--ghost'; prev.textContent = 'مرحله‌ی قبل';
            var next = document.createElement('button'); next.type = 'button'; next.className = 'btn btn--primary'; next.textContent = 'مرحله‌ی بعد';
            nav.appendChild(prev); nav.appendChild(next); submit.parentNode.insertBefore(nav, submit); nav.appendChild(submit);
            var show = function (i) {
                cur = i;
                steps.forEach(function (s, k) { s.hidden = k !== i; });
                [].forEach.call(bar.children, function (li, k) { li.className = k < i ? 'is-done' : (k === i ? 'is-on' : ''); });
                prev.hidden = i === 0; next.hidden = i === steps.length - 1; submit.hidden = i !== steps.length - 1;
            };
            var ok = function () {
                var els = steps[cur].querySelectorAll('input,select,textarea');
                for (var k = 0; k < els.length; k++) { if (!els[k].closest('[hidden]') && !els[k].checkValidity()) { els[k].reportValidity(); return false; } }
                return true;
            };
            next.addEventListener('click', function () { if (ok()) { show(cur + 1); } });
            prev.addEventListener('click', function () { show(cur - 1); });
            var bad = steps.findIndex ? steps.findIndex(function (s) { return s.querySelector('.has-error'); }) : -1;
            show(bad > -1 ? bad : 0);
        }
    });
})();
