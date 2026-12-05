(function () {
    'use strict';
    document.querySelectorAll('[data-jamtala-slides]').forEach(function (root) {
        var items = Array.prototype.slice.call(root.querySelectorAll('.jamtala-slider__item'));
        var count = root.querySelector('[data-slide-count]');
        if (items.length < 2) return;
        var active = 0;
        function show(n) {
            active = (n + items.length) % items.length;
            items.forEach(function (item, i) { item.hidden = i !== active; });
            if (count) count.textContent = (active + 1).toLocaleString('fa-IR') + ' / ' + items.length.toLocaleString('fa-IR');
        }
        var prev = root.querySelector('[data-slide-prev]');
        var next = root.querySelector('[data-slide-next]');
        if (prev) prev.addEventListener('click', function () { show(active - 1); });
        if (next) next.addEventListener('click', function () { show(active + 1); });
    });
})();
