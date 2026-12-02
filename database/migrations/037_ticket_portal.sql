-- تیکت از پرتال مشتری: منبع تیکت و نویسنده‌ی پیام (مشتری یا کارمند)
ALTER TABLE tickets ADD COLUMN source VARCHAR(10) NOT NULL DEFAULT 'staff';
ALTER TABLE ticket_messages ADD COLUMN author VARCHAR(10) NOT NULL DEFAULT 'staff';
