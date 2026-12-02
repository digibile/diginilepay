-- بودجه‌بندی: بودجه‌ی ماهانه‌ی هر حساب درآمد/هزینه در هر سال مالی، مقایسه با عملکرد
CREATE TABLE budget_lines (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  fiscal_year_id BIGINT UNSIGNED NOT NULL,
  account_id BIGINT UNSIGNED NOT NULL,
  month_no TINYINT UNSIGNED NOT NULL,
  amount BIGINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  CONSTRAINT fk_bl_company FOREIGN KEY (company_id) REFERENCES companies (id),
  CONSTRAINT fk_bl_fy FOREIGN KEY (fiscal_year_id) REFERENCES fiscal_years (id),
  CONSTRAINT fk_bl_account FOREIGN KEY (account_id) REFERENCES accounts (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_bl ON budget_lines (company_id, fiscal_year_id, account_id, month_no);

INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('budget', 'بودجه', 'chart', '/budget', 'accounting.view', 68, 'مالی');
