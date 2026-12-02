-- استفاده از دستیار هوش مصنوعی (فقط شمارنده؛ متن درخواست/پاسخ ذخیره نمی‌شود)
CREATE TABLE ai_usage (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  purpose VARCHAR(30) NOT NULL,
  ok TINYINT(1) NOT NULL DEFAULT 1,
  chars_out INT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_aiu_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_aiu_user_day ON ai_usage (company_id, user_id, created_at);
