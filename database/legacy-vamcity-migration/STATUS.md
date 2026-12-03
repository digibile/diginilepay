# وضعیت مهاجرت VamCity → DigiBilePay

## ابزارها و آزمون‌ها
- [x] شناسایی فایل بکاپ native SQL Server و نام دیتابیس داخلی
- [x] ساخت اسکریپت Restore ایزوله با کنترل SHA256، هویت instance، header و VERIFYONLY
- [x] ساخت inventory توسعه‌یافته SQL Server شامل schema، جدول‌ها، ستون‌ها، identity، default، computed، index، PK/FK، CHECK، view، routine، trigger، sequence، synonym و typeهای سفارشی
- [x] اعتبارسنجی ساختاری inventory شامل یکتایی ستون‌ها، ارجاع ستون‌های index و کنترل مبدأ/مقصد ستون‌های کلید خارجی
- [x] برداشت metadata-only از ساختار MySQL/MariaDB مقصد
- [x] خروجی JSON یکپارچه metadata مقصد شامل جدول‌ها، ستون‌ها، شاخص‌ها، کلیدهای خارجی، viewها، triggerها، routineها، charset و collation
- [x] آزمون MySQL برای assert کردن همه بخش‌های JSON شامل index، FK، view، trigger و routine
- [x] مقایسه محافظه‌کارانه schema؛ فقط نامزدهای تطبیق، بدون نگاشت یا انتقال خودکار
- [x] رمزنگاری inventory با AES-256-GCM و بسته‌بندی کلید با RSA-OAEP-SHA256
- [x] رمزگشایی محلی با private key که نزد کاربر می‌ماند
- [x] workflow دریافت بکاپ از Actions Secret، کنترل SHA256 و Restore روی LocalDB تازه
- [x] CI آزمون مثبت/منفی validator، مقایسه schema، SQL Server LocalDB، MySQL metadata و رفت‌وبرگشت رمزنگاری
- [x] PHP syntax validation
- [x] اعتبارسنجی پیش از Restore برای کلید عمومی RSA واقعی 3072 بیتی؛ رد Base64 خراب، کلید نامعتبر و کلید ضعیف‌تر از 3072 بیت

## آخرین CI تأییدشده

- [x] [Push migration tooling run 47055227139](https://github.com/digibile/diginilepay/actions/runs/47055227139) — هر چهار job موفق: PowerShell/safety، SQL Server LocalDB، MySQL metadata و ساخت schema واقعی مقصد.
- [x] اجرای 47055227139 روی commit `ea4a7e633ee8d3b9a87771f43cf711cc1edb4023` با جزئیات هر چهار job بررسی شد؛ همه stepها موفق.
- [x] آخرین PHP syntax run تأییدشده برای commit قبلی: [47054585190](https://github.com/digibile/diginilepay/actions/runs/47054585190) — موفق.
- [x] Migrationهای واقعی مخزن روی MySQL 8 ایزوله اجرا شدند؛ inventory مقصد با جدول‌ها، ستون‌ها، indexها و FKها استخراج و assert شد.
- [x] آزمون validator مثبت/منفی، از جمله رد FK با ستون مبدأ ناموجود.
- [x] آزمون مقایسه محافظه‌کارانه schema بدون mapping خودکار.
- [ ] [اجرای بکاپ واقعی 47055227004](https://github.com/digibile/diginilepay/actions/runs/47055227004) — preflight موفق؛ job بازیابی Skip شد، چون Secret/Variable خصوصی تنظیم نشده‌اند. این run هیچ بکاپی دانلود یا Restore نکرد و Artifact رمزنگاری‌شده‌ای تولید نشد.

## مراحل واقعی باقی‌مانده
- [ ] تنظیم Actions Secret با نام `VAMCITY_BACKUP_URL` شامل لینک مستقیم HTTPS کوتاه‌عمر و خصوصی به فایل BAK
- [ ] تنظیم Actions Variable با نام `VAMCITY_INVENTORY_RSA_PUBLIC_KEY_B64` شامل کلید عمومی PEM با Base64
- [ ] اجرای موفق Restore بکاپ واقعی روی SQL Server LocalDB ایزوله و دریافت artifact رمزنگاری‌شده
- [ ] رمزگشایی inventory روی دستگاه دارنده private key
- [x] استخراج و اعتبارسنجی schema مقصد از دیتابیس آزمایشی ساخته‌شده با تمام Migrationهای مخزن؛ این نتیجه ساختار مقصد توسعه را پوشش می‌دهد، نه دیتابیس عملیاتی کاربر
- [ ] بررسی معنایی و تأیید mapping مبدأ به مقصد
- [ ] ساخت importer تراکنشی فقط پس از تأیید mapping
- [ ] انتقال آزمایشی، تطبیق شناسه‌ها، روابط، تعداد رکوردها و مجموع مبالغ مالی
- [ ] آزمون برنامه و ساخت بسته به‌روزرسانی امضاشده

## مرزهای ایمنی
- بکاپ و inventory متنی در مخزن یا artifact قرار نمی‌گیرند.
- artifact workflow فقط ciphertext است و سه روز نگهداری می‌شود.
- private key نباید در GitHub، مخزن یا چت بارگذاری شود.
- هیچ mapping یا importer مالی از روی حدس ساخته نشده است.
- `main` و دیتابیس عملیاتی دست‌نخورده‌اند.
- PR شماره ۹ باید Draft بماند تا Restore واقعی، mapping، انتقال آزمایشی و تطبیق مالی تأیید شوند.

**وضعیت واقعی:** ابزارها و CI روی محیط‌های آزمایشی موفق‌اند؛ داده واقعی هنوز Restore یا منتقل نشده است.
