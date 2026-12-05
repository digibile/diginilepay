-- اطلاعات تکمیلی نمایندگان: نام تجاری و تلفن ثابت
ALTER TABLE agents ADD COLUMN IF NOT EXISTS business_name VARCHAR(190) NULL;
ALTER TABLE agents ADD COLUMN IF NOT EXISTS phone VARCHAR(20) NULL;
