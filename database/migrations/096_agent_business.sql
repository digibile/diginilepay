-- اطلاعات تکمیلی نمایندگان: نام تجاری و تلفن ثابت
ALTER TABLE agents ADD COLUMN business_name VARCHAR(190) NULL;
ALTER TABLE agents ADD COLUMN phone VARCHAR(20) NULL;
