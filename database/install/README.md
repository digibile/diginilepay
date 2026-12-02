# نصب با فایل SQL آماده (phpMyAdmin)

> این فایل‌ها از Migrationها تولید می‌شوند (`php bin/export-sql.php`). روی MySQL/MariaDB واقعی در محیط ساخت اجرا نشده‌اند؛
> پیش از استفاده روی سرور اصلی، یک بار روی دیتابیس تستی وارد کنید.

1. در DirectAdmin → MySQL Management یک دیتابیس و کاربر بسازید (کدگذاری `utf8mb4_unicode_ci`).
2. phpMyAdmin → دیتابیس را انتخاب کنید → **Import** → `schema.sql` → Go.
3. همان‌جا **Import** → `data.sql` (شرکت‌ها، نقش‌ها و مجوزها، سرفصل حسابداری، کاربران مدیر).
4. فایل `.env` را از `.env.example` بسازید و `DB_HOST`، `DB_NAME`، `DB_USER` و `DB_PASS` را پر کنید.
5. ورود با کاربر `superadmin` یا `dbp_admin` و رمز اولیه‌ای که جداگانه دریافت کرده‌اید؛ بلافاصله رمز را عوض کنید.
6. `php bin/doctor.php` را اجرا کنید تا تنظیمات بررسی شود.

نکته: `schema.sql` همه‌ی نسخه‌های Migration (تا ۰۵۰) را در جدول `schema_migrations` ثبت می‌کند؛ بنابراین `php bin/migrate.php` بعداً فقط Migrationهای جدید را اجرا می‌کند.
اگر فایل `.env` دیتابیس دیگری دارد، `data.sql` را دوباره وارد نکنید (کلید یکتا تکراری می‌شود).
