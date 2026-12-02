-- صف هشدار پیام‌رسان‌ها (بله، تلگرام، ایتا) برای کارکنان؛ متن بدون اطلاعات شخصی مشتری
CREATE TABLE messenger_outbox (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  event VARCHAR(20) NOT NULL,
  channel VARCHAR(20) NOT NULL,
  body VARCHAR(500) NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'queued',
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  last_error VARCHAR(200) NULL,
  created_at DATETIME NOT NULL,
  sent_at DATETIME NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_mo_status ON messenger_outbox (status, id);
CREATE INDEX ix_mo_company ON messenger_outbox (company_id, id);
