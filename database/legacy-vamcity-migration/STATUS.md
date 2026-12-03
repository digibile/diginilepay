# وضعیت مهاجرت VamCity → DigiBilePay

## ابزارها و آزمون‌ها
- [x] شناسایی فایل بکاپ native SQL Server و نام دیتابیس داخلی
- [x] ساخت اسکریپت Restore ایزوله با کنترل SHA256، هویت instance، header و VERIFYONLY
- [x] ساخت inventory توسعه‌یافته SQL Server شامل schema، جدول‌ها، ستون‌ها، identity، default، computed، index، PK/FK، CHECK، view، routine، trigger، sequence، synonym و typeهای سفارشی
- [x] اعتبارسنجی ساختاری inventory و کنترل ارجاع جداول در کلیدهای خارجی
- [x] برداشت metadata-only از ساختار MySQL/MariaDB مقصد
- [x] خروجی JSON یکپارچه metadata مقصد شامل جدول‌ها، ستون‌ها، شاخص‌ها، کلیدهای خارجی، viewها، triggerها، routineها، charset و collation
- [x] توسعه آزمون MySQL برای assert کردن وجود همه بخش‌های JSON (آزمون commit جدید در حال اجرا/انتظار تأیید CI)
- [x] مقایسه محافظه‌کارانه schema؛ فقط نامزدهای تطبیق، بدون نگاشت یا انتقال خودکار
- [x] رمزنگاری inventory با AES-256-GCM و بسته‌بندی کلید با RSA-OAEP-SHA256
- [x] رمزگشایی محلی با private key که نزد کاربر می‌ماند
- [x] workflow دریافت بکاپ از Actions Secret، کنترل SHA256 و Restore روی LocalDB تازه
- [x] CI آزمون مثبت/منفی validator، مقایسه schema، SQL Server LocalDB، MySQL metadata و رفت‌وبرگشت رمزنگاری
- [x] PHP syntax validation

## آخرین CI تأییدشده
آخرین CI کامل تأییدشده برای ابزارهای قبلی: `b77d51a68b385ae18120c4f7828f58b8f5839a05`\n\nآخرین تغییرات توسعه inventory مقصد: `586b60e82e8b7b52ff71700474e2ce7c299a4677` و مستندات: `d1f2d8754b5a843f869854f8b641968cfe67e0f8`. اجرای CI این تغییرات باید جداگانه تأیید شود.

- [x] [Push migration tooling run 47050004107](https://github.com/digibile/diginilepay/actions/runs/47050004107) — success؛ هر سه job شامل SQL Server LocalDB و MySQL metadata موفق شدند
- [x] [Pull request migration tooling run 47050011135](https://github.com/digibile/diginilepay/actions/runs/47050011135) — success؛ هر سه job موفق شدند
- [x] [PHP syntax validation run 47050012089](https://github.com/digibile/diginilepay/actions/runs/47050012089) — success
- [x] [Real-backup workflow run 47050004111](https://github.com/digibile/diginilepay/actions/runs/47050004111) — preflight success؛ job بازیابی عمداً Skip شد، چون Secret/Variable هنوز تنظیم نشده بودند. این اجرا Restore واقعی محسوب نمی‌شود.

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

**وضعیت واقعی:** ابزارها و CI روی محیط‌های آزمایشی موفق‌اند؛ داده واقعی هنوز Restore یا منتقل نشده است.
