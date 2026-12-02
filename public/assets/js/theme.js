// اعمال پوسته پیش از رندر صفحه (جلوگیری از چشمک‌زدن)
(function () {
    document.documentElement.classList.add('js');
    try {
        var t = localStorage.getItem('dbp-theme');
        if (t === 'dark' || t === 'light') { document.documentElement.setAttribute('data-theme', t); }
        if (localStorage.getItem('dbp-sb') === '1') { document.documentElement.classList.add('sb-collapsed'); }
    } catch (e) { /* حافظه‌ی مرورگر در دسترس نیست */ }
})();
