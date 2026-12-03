# وضعیت مهاجرت VamCity → DigiBilePay

## ابزارها و آزمون‌ها
- [x] شناسایی فایل بکاپ native SQL Server و نام دیتابیس داخلی
- [x] ساخت اسکریپت Restore ایزوله با کنترل SHA256، هویت instance، header و VERIFYONLY
- [x] ساخت inventory توسعه‌یافته SQL Server شامل schema، جدول‌ها، ستون‌ها، identity، default، computed، index، PK/FK، CHECK، view، routine، trigger، sequence، synonym و typeهای سفارشی
- [x] اعتبارسنجی ساختاری inventory و کنترل ارجاع جداول در کلیدهای خارجی
- [x] برداشت metadata-only از ساختار MySQL/MariaDB مقصد
- [x] خروجی JSON یکپارچه metadata مقصد
- [x] مقایسه محافظه‌کارانه schema؛ فقط نامزدهای تطبیق، بدون نگاشت یا انتقال خودکار
- [x] رمزنگاری inventory با AES-256-GCM و بسته‌بندی کلید با RSA-OAEP-SHA256
- [x] رمزگشایی محلی با private key که نزد کاربر می‌ماند
- [x] workflow دریافت بکاپ از Actions Secret، کنترل SHA256 و Restore روی LocalDB تازه
- [x] پاک‌سازی فایل بکاپ، inventory متنی و LocalDB موقت در پایان workflow
- [x] CI آزمون مثبت/منفی validator، مقایسه schema، SQL Server LocalDB، MySQL 8 metadata و رفت‌وبرگشت رمزنگاری
- [x] PHP syntax validation

## آخرین CI تأییدشده
Commit: `229d79450837802fd5c81afb167a288953db1249`

- [x] Push migration tooling: run [47049189036](https://github.com/digibile/diginilepay/actions/runs/47049189036) — success
- [x] Pull request migration tooling: run [47049194193](https://github.com/digibile/diginilepay/actions/runs/47049194193) — success
- [x] PHP syntax validation: run [47049194548](https://github.com/digibile/diginilepay/actions/runs/47049194548) — success
- [x] Real-backup workflow preflight: run [47049189101](https://github.com/digibile/diginilepay/actions/runs/47049189101) — success با Skip ایمن مرحله Restore، چون ورودی‌های محرمانه تنظیم نشده بودند

## مراحل واقعی باقی‌مانده
- [ ] تنظیم Actions Secret با نام `VAMCITY_BACKUP_URL` شامل لینک مستقیم HTTPS کوتاه‌عمر و خصوصی به فایل BAK
- [ ] تنظیم Actions Variable با نام `VAMCITY_INVENTORY_RSA_PUBLIC_KEY_B64` شامل کلید عمومی PEM با Base64
- [ ] اجرای موفق Restore بکاپ واقعی روی SQL Server LocalDB ایزوله و دریافت artifact رمزنگاری‌شده
- [ ] رمزگشایی inventory روی دستگاه دارنده private key
- [ ] استخراج metadata واقعی schema مقصد روی دیتابیس آزمایشی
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

**وضعیت واقعی:** ابزارها و آزمون‌های CI آماده و موفق‌اند؛ داده واقعی هنوز Restore یا منتقل نشده است. اجرای مرحله بعد به تنظیم دو ورودی محرمانه در GitHub Actions نیاز دارد.
