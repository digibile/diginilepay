# انتقال داده‌ی واقعی دیجی‌پی / وام‌سیتی به این سامانه

بسته‌ی `digitalpay-server.zip` فقط کد و اسکیمای خالی است؛ داده‌ی واقعی در فایل `.bak` دیتابیس SQL Server (مثلاً `vamcityc_vamcity`) است.

## ۱) خروجی گرفتن از SQL Server (فقط خواندنی)
در SSMS روی دیتابیس راست‌کلیک ← Tasks ← Export Data (یا با sqlcmd) این دو جدول را به CSV با کدگذاری UTF-8 ببرید:
- `dbo.AspNetUsers` — **این ستون‌ها را نبرید:** `PasswordHash`، `SecurityStamp`، `Otp` و هر چیز رمز/توکن. ستون‌های لازم: نام و نام خانوادگی، `NationalCode` (یا معادلش)، `PhoneNumber`.
- `dbo.Loans` (طرح‌ها) — ستون‌های `Title`، `AllowedInstallments`، `ProfitPercent`، `LoanProfitType`، `MaxAmount`، `Disable`.

نمونه با sqlcmd (نام ستون‌ها را با دیتابیس خودتان تطبیق دهید):
```
sqlcmd -S localhost -d vamcityc_vamcity -E -f 65001 -W -s ";" -Q "SET NOCOUNT ON; SELECT Id, PhoneNumber, FirstName, LastName, NationalCode FROM dbo.AspNetUsers" -o users.csv
```
(سطر خط‌کشی زیر سرستون را از فایل حذف کنید.)

## ۲) آزمایش و درج روی سرور
```
php bin/backup.php
php bin/import-digitalpay.php --users=users.csv --plans=loans.csv            # آزمایشی
php bin/import-digitalpay.php --users=users.csv --plans=loans.csv --apply    # درج واقعی
```
- کد ملی با رقم کنترل بررسی و صفر ابتدایی حفظ می‌شود؛ موبایل به `09xxxxxxxxx` نرمال می‌شود.
- کد ملی تکراری (در همان شرکت) دوباره درج نمی‌شود؛ اجرای دوباره بی‌خطر است.
- هر «تعداد قسط مجاز» در `AllowedInstallments` یک طرح جدا می‌شود. حداقل مبلغ در دیتابیس قدیمی نبود و ۱٬۰۰۰٬۰۰۰ تومان می‌شود؛ نرخ‌ها را بازبینی کنید.

## چه چیزی هنوز منتقل نمی‌شود
وام‌ها، اقساط (`UserLoanPayments`)، پرداخت‌ها، تیکت‌ها و سفارش‌ها: نام ستون‌هایشان در بسته نبود و بدون نمونه‌ی واقعی نمی‌نویسمشان. با فایل CSV آن جدول‌ها یا فقط سرستون‌هایشان قابل افزودن است.
