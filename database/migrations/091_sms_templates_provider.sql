-- قالب پیامک: سامانه‌ی پیامک، کد الگو (پترن) و نگاشت متغیرهای الگو به متغیرهای سیستم
ALTER TABLE sms_templates ADD COLUMN provider VARCHAR(20) NULL;
ALTER TABLE sms_templates ADD COLUMN pattern_code VARCHAR(60) NULL;
ALTER TABLE sms_templates ADD COLUMN var_map VARCHAR(600) NULL;
