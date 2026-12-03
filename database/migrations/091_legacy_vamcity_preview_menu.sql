-- افزودن صفحه‌ی بررسی فقط‌خواندنی منبع VamCity به منوی مدیریت
INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section)
VALUES ('legacy-vamcity', 'بررسی دیتابیس VamCity', 'database', '/legacy-vamcity', 'reports.view', 90, 'سیستم');
