-- قالب قرارداد نسخه‌دار + قرارداد صادرشده‌ی هر تسهیلات (متن نهایی ثابت می‌ماند)
CREATE TABLE contract_templates (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  code VARCHAR(30) NOT NULL,
  title VARCHAR(120) NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_ct_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_ct_code ON contract_templates (company_id, code);

CREATE TABLE contract_versions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  template_id BIGINT UNSIGNED NOT NULL,
  version INT UNSIGNED NOT NULL,
  body TEXT NOT NULL,
  changelog VARCHAR(250) NULL,
  is_active TINYINT UNSIGNED NOT NULL DEFAULT 0,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_cv_template FOREIGN KEY (template_id) REFERENCES contract_templates (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_cv_version ON contract_versions (template_id, version);

CREATE TABLE loan_contracts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  loan_id BIGINT UNSIGNED NOT NULL,
  version_id BIGINT UNSIGNED NOT NULL,
  body TEXT NOT NULL,
  issued_by BIGINT UNSIGNED NOT NULL,
  issued_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_lc_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_lc_loan ON loan_contracts (loan_id);

INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('contract-templates', 'قالب قرارداد', 'file-text', '/contract-templates', 'contracts.manage', 29, 'عملیات');
