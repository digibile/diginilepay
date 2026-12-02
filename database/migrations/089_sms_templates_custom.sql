-- قالب پیامک سفارشی: عنوان و نشانه‌ی سفارشی بودن (قالب‌های سیستمی بدون تغییر می‌مانند)
ALTER TABLE sms_templates ADD COLUMN title VARCHAR(80) NULL;
ALTER TABLE sms_templates ADD COLUMN is_custom TINYINT(1) NOT NULL DEFAULT 0;
