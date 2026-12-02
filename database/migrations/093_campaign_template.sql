-- کمپین: قالب انتخاب‌شده (برای ارسال با کد الگو/پترن در صورت هم‌سامانه بودن)
ALTER TABLE sms_campaigns ADD COLUMN template_code VARCHAR(30) NULL;
