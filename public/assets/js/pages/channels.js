// پیش‌نمایش زنده‌ی نشان بانک در فرم درگاه (لوگوی آپلودشده جایگزین می‌شود)
(function () {
    'use strict';
    var sel = document.querySelector('[data-gw-bank]');
    var box = document.querySelector('[data-gw-preview]');
    if (!sel || !box) { return; }
    var NS = 'http://www.w3.org/2000/svg';
    function draw() {
        var o = sel.options[sel.selectedIndex];
        if (!o || box.querySelector('img')) { return; }
        var svg = document.createElementNS(NS, 'svg');
        svg.setAttribute('class', 'gw-badge'); svg.setAttribute('width', '56'); svg.setAttribute('height', '56'); svg.setAttribute('viewBox', '0 0 44 44');
        var r = document.createElementNS(NS, 'rect'); r.setAttribute('width', '44'); r.setAttribute('height', '44'); r.setAttribute('rx', '12'); r.setAttribute('fill', o.getAttribute('data-color') || '#546e7a');
        var t = document.createElementNS(NS, 'text'); t.setAttribute('x', '22'); t.setAttribute('y', '28'); t.setAttribute('text-anchor', 'middle'); t.setAttribute('font-size', '16'); t.setAttribute('font-weight', '700'); t.setAttribute('fill', '#fff'); t.textContent = o.getAttribute('data-abbr') || '؟';
        svg.appendChild(r); svg.appendChild(t); box.innerHTML = ''; box.appendChild(svg);
    }
    sel.addEventListener('change', draw);
})();
