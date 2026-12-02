-- هسته‌ی پیامک: پیام‌ها، تلاش‌ها و رویدادهای تحویل
CREATE TABLE sms_messages (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  request_id VARCHAR(80) NOT NULL,
  msg_type VARCHAR(20) NOT NULL DEFAULT 'notify',
  recipient VARCHAR(20) NOT NULL,
  body VARCHAR(600) NOT NULL,
  template VARCHAR(60) NULL,
  provider VARCHAR(30) NOT NULL DEFAULT '',
  sender VARCHAR(30) NULL,
  provider_msg_id VARCHAR(80) NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'queued',
  delivery_status VARCHAR(12) NULL,
  attempts INT NOT NULL DEFAULT 0,
  error_code VARCHAR(30) NULL,
  error_text VARCHAR(250) NULL,
  notification_id BIGINT UNSIGNED NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  submitted_at DATETIME NULL,
  accepted_at DATETIME NULL,
  delivered_at DATETIME NULL,
  failed_at DATETIME NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_sms_req ON sms_messages (company_id, request_id);
CREATE INDEX ix_sms_company ON sms_messages (company_id, status, created_at);
CREATE INDEX ix_sms_rcpt ON sms_messages (company_id, recipient);
CREATE TABLE sms_message_attempts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  message_id BIGINT UNSIGNED NOT NULL,
  provider VARCHAR(30) NOT NULL,
  mode VARCHAR(10) NOT NULL DEFAULT 'text',
  ok TINYINT(1) NOT NULL DEFAULT 0,
  outcome VARCHAR(12) NOT NULL,
  error_text VARCHAR(250) NULL,
  latency_ms INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_sms_att_msg ON sms_message_attempts (message_id);
CREATE TABLE sms_delivery_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  message_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(12) NOT NULL,
  detail VARCHAR(250) NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_sms_ev_msg ON sms_delivery_events (message_id, id);
