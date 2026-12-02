-- کمپین پیامک گروهی: مخاطب از فیلتر مشخص (معوق، سررسید نزدیک، وام فعال) و ارسال از صف پیامک موجود
CREATE TABLE sms_campaigns (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  audience VARCHAR(12) NOT NULL,
  body VARCHAR(400) NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'draft',
  total INT UNSIGNED NOT NULL DEFAULT 0,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  queued_at DATETIME NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_smsc_company ON sms_campaigns (company_id, created_at);
INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('campaigns', 'کمپین پیامک', 'mail', '/campaigns', 'sms.manage', 34, 'عملیات');
