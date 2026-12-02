<section class="error-box">
    <h2>413</h2>
    <p>حجم فایل/درخواست از سقف مجاز PHP این سرور بیشتر است (post_max_size = <?= e((string) ini_get('post_max_size')) ?>، upload_max_filesize = <?= e((string) ini_get('upload_max_filesize')) ?>) و سرور آن را دریافت نکرد.</p>
    <p>برای بسته‌ی بروزرسانی: در صفحه‌ی «به‌روزرسانی سامانه» با جاوااسکریپت فعال آپلود تکه‌ای انجام می‌شود (بدون وابستگی به این سقف)، یا فایل را با FTP/File Manager در <code class="ltr">storage/updates/incoming</code> بگذارید. برای بقیه‌ی فایل‌ها، فایل کوچک‌تر بفرستید یا سقف PHP را (cPanel ← MultiPHP INI Editor) بالا ببرید.</p>
    <a class="btn btn--secondary" href="/" data-back>بازگشت</a>
</section>
