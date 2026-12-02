-- نظرسنجی رضایت (CSAT) پس از بسته‌شدن تیکت: پیوند یک‌بارمصرف با توکن تصادفی
CREATE TABLE csat_surveys (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  ticket_id BIGINT UNSIGNED NOT NULL,
  customer_id BIGINT UNSIGNED NULL,
  token CHAR(40) NOT NULL,
  score TINYINT UNSIGNED NULL,
  comment VARCHAR(500) NULL,
  created_at DATETIME NOT NULL,
  expires_at DATETIME NOT NULL,
  answered_at DATETIME NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_csat_token ON csat_surveys (token);
CREATE UNIQUE INDEX ux_csat_ticket ON csat_surveys (company_id, ticket_id);
CREATE INDEX ix_csat_company ON csat_surveys (company_id, answered_at);
INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('csat', 'رضایت مشتریان', 'star', '/csat-report', 'sms.manage', 35, 'عملیات');
