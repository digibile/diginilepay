-- رمز ثابت اختیاری برای ورود مشتریان به پرتال (ورود با کد پیامکی همچنان فعال است)
ALTER TABLE customers ADD COLUMN portal_password_hash VARCHAR(255) NULL;
