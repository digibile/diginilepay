-- گزارش تحویل پیامک (وب‌هوک سرویس‌دهنده)
CREATE TABLE sms_webhook_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  provider VARCHAR(30) NOT NULL,
  payload_hash CHAR(64) NOT NULL,
  provider_msg_id VARCHAR(80) NULL,
  raw_status VARCHAR(40) NULL,
  mapped_status VARCHAR(12) NULL,
  message_id BIGINT UNSIGNED NULL,
  result VARCHAR(20) NOT NULL,
  ip VARCHAR(45) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_sms_wh_hash ON sms_webhook_events (company_id, payload_hash);
CREATE INDEX ix_sms_wh_company ON sms_webhook_events (company_id, id);
