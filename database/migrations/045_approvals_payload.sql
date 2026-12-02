-- تأیید دوم: داده‌ی کمکی اجرا (مثلاً تاریخ ابطال سند)
ALTER TABLE approvals ADD COLUMN payload VARCHAR(200) NULL;
