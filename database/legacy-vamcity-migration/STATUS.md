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

- [x] خروجی JSON یکپارچه و metadata-only برای ساختار MySQL مقصد
- [x] ابزار مقایسه محافظه‌کارانه نام جدول/ستون با گزارش نامزدها؛ بدون نگاشت یا انتقال خودکار
- [x] آزمون CI برای خروجی JSON مقصد و جلوگیری از ساخت نگاشت خودکار

- [x] workflow دستی و ایزوله برای دریافت بکاپ از Actions Secret، کنترل SHA256 و Restore روی LocalDB تازه
- [x] رمزنگاری inventory با AES-256-GCM و بسته‌بندی کلید با RSA-OAEP-SHA256؛ artifact فقط ciphertext است
- [x] ابزار تولید کلید محلی و ابزار رمزگشایی محلی؛ private key در runner یا مخزن قرار نمی‌گیرد
- [x] آزمون CI رفت‌وبرگشت رمزنگاری و بررسی عدم نشت متن ساده به artifact
- [ ] اجرای workflow روی بکاپ واقعی؛ نیازمند تنظیم Secret/Variable و فعال بودن workflow در default branch
- [ ] استخراج inventory واقعی VamCity و schema واقعی مقصد
- [ ] تأیید mapping، importer تراکنشی و انتقال آزمایشی داده

- [x] اجرای workflow از طریق push به branch توسعه، بدون نیاز به merge PR؛ preflight در نبود Secret/Variable، Restore را skip می‌کند
- [x] preflight اجباری HTTPS و اعتبارسنجی Base64 PEM پیش از شروع job بازیابی
- [ ] تنظیم Actions Secret با نام `VAMCITY_BACKUP_URL` و Actions Variable با نام `VAMCITY_INVENTORY_RSA_PUBLIC_KEY_B64`؛ آخرین اجرا به دلیل تنظیم نبودن ورودی‌ها، امن skip شد
