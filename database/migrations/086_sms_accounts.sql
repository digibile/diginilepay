-- چند حساب پیامک و failover امن
CREATE TABLE sms_provider_accounts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  provider VARCHAR(30) NOT NULL,
  label VARCHAR(80) NOT NULL,
  priority INT NOT NULL DEFAULT 10,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  allow_otp TINYINT(1) NOT NULL DEFAULT 1,
  settings_enc TEXT NOT NULL,
  last_ok_at DATETIME NULL,
  last_error VARCHAR(250) NULL,
  last_error_at DATETIME NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_sms_acc_company ON sms_provider_accounts (company_id, is_active, priority);
ALTER TABLE sms_messages ADD COLUMN account_id BIGINT UNSIGNED NULL;
ALTER TABLE sms_messages ADD COLUMN failover_from VARCHAR(60) NULL;
ALTER TABLE sms_message_attempts ADD COLUMN account_id BIGINT UNSIGNED NULL;
