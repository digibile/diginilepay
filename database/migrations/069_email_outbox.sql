-- صف و لاگ ایمیل‌های ارسالی (اطلاع‌رسانی/دستی)؛ برای OTP و رمز عبور استفاده نمی‌شود
CREATE TABLE email_outbox (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  to_addr VARCHAR(190) NOT NULL,
  subject VARCHAR(300) NOT NULL,
  body TEXT NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'queued',
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  error VARCHAR(200) NULL,
  related_type VARCHAR(30) NULL,
  related_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  sent_at DATETIME NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_eo_company ON email_outbox (company_id, id);
CREATE INDEX ix_eo_status ON email_outbox (status, id);
