-- حساب‌های درگاه پرداخت: چند نمونه از یک درگاه (مثلاً «سپ» برای چند بانک) با نام، لوگو و کلیدهای رمزشده
CREATE TABLE payment_gateway_accounts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  provider VARCHAR(30) NOT NULL,
  label VARCHAR(80) NOT NULL,
  bank VARCHAR(20) NULL,
  settings_enc TEXT NOT NULL,
  sandbox TINYINT(1) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  is_default TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 100,
  note VARCHAR(200) NULL,
  last_test_at DATETIME NULL,
  last_test_ok TINYINT(1) NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_pga_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_pga_company ON payment_gateway_accounts (company_id, is_active, sort_order);
ALTER TABLE payment_requests ADD COLUMN gateway_account_id BIGINT UNSIGNED NULL;
