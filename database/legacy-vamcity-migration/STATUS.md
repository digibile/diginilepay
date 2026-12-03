# وضعیت مهاجرت VamCity → DigiBilePay

- [x] شناسایی فایل بکاپ native SQL Server و نام دیتابیس داخلی
- [x] ساخت اسکریپت Restore ایزوله با VERIFYONLY و منع overwrite
- [x] ساخت inventory توسعه‌یافته شامل جداول، ستون‌ها، identity، کلیدها، شاخص‌ها، CHECKها، viewها، ماژول‌ها، sequenceها، synonymها و typeهای سفارشی
- [x] اصلاح JSON تو در تو برای حفظ آرایه ستون‌ها و شاخص‌ها
- [x] اجرای خودکار اعتبارسنجی پس از استخراج inventory
- [x] افزودن کنترل CI برای نحو PowerShell، ایمنی Restore و آزمون مثبت/منفی validator مصنوعی
- [x] افزودن آزمون یکپارچه inventory روی SQL Server LocalDB با schema آزمایشی
- [ ] اجرای Restore واقعی بکاپ روی SQL Server ایزوله (آزمون LocalDB فقط schema ساختگی را پوشش می‌دهد)
- [x] افزودن اعتبارسنجی محلی inventory و کنترل ارجاع کلیدهای خارجی
- [x] افزودن برداشت metadata-only از ساختار واقعی MySQL/MariaDB مقصد
- [ ] استخراج inventory واقعی از بکاپ VamCity و metadata واقعی مقصد
- [ ] نگاشت مستند schema مبدأ به schema موجود DigiBilePay
- [ ] ساخت importer تراکنشی با حفظ شناسه‌ها و روابط
- [ ] انتقال آزمایشی به MySQL ایزوله و تطبیق تعداد و مجموع‌های مالی
- [ ] آزمون گردش‌کار برنامه و تولید بسته نصب امضاشده

هیچ داده واقعی در مخزن ذخیره نشده و هیچ دیتابیس عملیاتی تغییر نکرده است.
