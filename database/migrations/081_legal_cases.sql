-- پیگیری حقوقی مطالبات معوق: پرونده با مرحله و خط زمانی رویدادها
CREATE TABLE legal_cases (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  loan_id BIGINT UNSIGNED NOT NULL,
  customer_id BIGINT UNSIGNED NOT NULL,
  stage VARCHAR(12) NOT NULL DEFAULT 'notice',
  status VARCHAR(8) NOT NULL DEFAULT 'open',
  claimed_amount BIGINT UNSIGNED NOT NULL DEFAULT 0,
  lawyer VARCHAR(120) NULL,
  case_number VARCHAR(60) NULL,
  result VARCHAR(500) NULL,
  opened_by BIGINT UNSIGNED NULL,
  opened_at DATETIME NOT NULL,
  closed_at DATETIME NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_legal_company_status ON legal_cases (company_id, status, stage);
CREATE INDEX ix_legal_loan ON legal_cases (company_id, loan_id);
CREATE TABLE legal_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  case_id BIGINT UNSIGNED NOT NULL,
  kind VARCHAR(10) NOT NULL,
  stage VARCHAR(12) NULL,
  body VARCHAR(1000) NOT NULL,
  user_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_legal_ev_case ON legal_events (company_id, case_id, id);
INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('legal', 'پیگیری حقوقی', 'shield', '/legal', 'collections.view', 27, 'عملیات');
