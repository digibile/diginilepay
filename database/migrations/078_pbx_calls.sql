-- رویدادهای تماس دریافتی از مرکز تلفن ابری (نواتل/متاما) و پیگیری خودکار تماس بی‌پاسخ
CREATE TABLE pbx_calls (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  call_id VARCHAR(80) NOT NULL,
  direction VARCHAR(8) NOT NULL DEFAULT '',
  source VARCHAR(20) NOT NULL DEFAULT '',
  destination VARCHAR(20) NOT NULL DEFAULT '',
  state VARCHAR(12) NOT NULL DEFAULT '',
  last_event VARCHAR(10) NOT NULL DEFAULT '',
  duration INT UNSIGNED NOT NULL DEFAULT 0,
  rec_file VARCHAR(200) NULL,
  event_time DATETIME NULL,
  callback_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_pbx_call ON pbx_calls (company_id, call_id);
CREATE INDEX ix_pbx_company_time ON pbx_calls (company_id, event_time);
INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('pbx-calls', 'تماس‌های مرکز تلفن', 'phone', '/pbx-calls', 'sms.manage', 36, 'عملیات');
