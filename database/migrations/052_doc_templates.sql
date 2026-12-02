-- قالب‌های سند حسابداری و اسناد دوره‌ای (تولید خودکار پیش‌نویس در سررسیدها)
CREATE TABLE journal_templates (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(150) NOT NULL,
  description VARCHAR(250) NULL,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_jt_company FOREIGN KEY (company_id) REFERENCES companies (id),
  CONSTRAINT fk_jt_user FOREIGN KEY (created_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_jt_company ON journal_templates (company_id, title);

CREATE TABLE journal_template_lines (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  template_id BIGINT UNSIGNED NOT NULL,
  account_id BIGINT UNSIGNED NOT NULL,
  debit BIGINT UNSIGNED NOT NULL DEFAULT 0,
  credit BIGINT UNSIGNED NOT NULL DEFAULT 0,
  description VARCHAR(250) NULL,
  detail_id BIGINT UNSIGNED NULL,
  cost_center_id BIGINT UNSIGNED NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_jtl_template FOREIGN KEY (template_id) REFERENCES journal_templates (id),
  CONSTRAINT fk_jtl_account FOREIGN KEY (account_id) REFERENCES accounts (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_jtl_template ON journal_template_lines (template_id);

CREATE TABLE recurring_entries (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(150) NOT NULL,
  template_id BIGINT UNSIGNED NOT NULL,
  period_kind VARCHAR(12) NOT NULL,
  next_date DATE NOT NULL,
  end_date DATE NULL,
  runs INT NOT NULL DEFAULT 0,
  status VARCHAR(10) NOT NULL DEFAULT 'active',
  last_entry_id BIGINT UNSIGNED NULL,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_re_company FOREIGN KEY (company_id) REFERENCES companies (id),
  CONSTRAINT fk_re_template FOREIGN KEY (template_id) REFERENCES journal_templates (id),
  CONSTRAINT fk_re_user FOREIGN KEY (created_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_re_due ON recurring_entries (company_id, status, next_date);

INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('doc-templates', 'قالب‌های سند', 'file-text', '/doc-templates', 'accounting.view', 65, 'مالی');
INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('recurring', 'اسناد دوره‌ای', 'calendar', '/recurring', 'accounting.view', 66, 'مالی');
