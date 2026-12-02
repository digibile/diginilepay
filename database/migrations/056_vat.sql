-- مالیات بر ارزش افزوده: فاکتور فروش/خرید با تفکیک مالیات، سند خودکار و گزارش فصلی
CREATE TABLE vat_invoices (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  kind VARCHAR(10) NOT NULL,
  inv_no INT NOT NULL,
  inv_date DATE NOT NULL,
  party VARCHAR(150) NOT NULL,
  economic_code VARCHAR(20) NULL,
  base_amount BIGINT UNSIGNED NOT NULL,
  rate_percent INT NOT NULL,
  vat_amount BIGINT UNSIGNED NOT NULL,
  total_amount BIGINT UNSIGNED NOT NULL,
  base_account_id BIGINT UNSIGNED NOT NULL,
  counter_account_id BIGINT UNSIGNED NOT NULL,
  vat_account_id BIGINT UNSIGNED NOT NULL,
  description VARCHAR(250) NULL,
  entry_id BIGINT UNSIGNED NULL,
  cancel_entry_id BIGINT UNSIGNED NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'posted',
  created_by BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_vi_company FOREIGN KEY (company_id) REFERENCES companies (id),
  CONSTRAINT fk_vi_base FOREIGN KEY (base_account_id) REFERENCES accounts (id),
  CONSTRAINT fk_vi_counter FOREIGN KEY (counter_account_id) REFERENCES accounts (id),
  CONSTRAINT fk_vi_vat FOREIGN KEY (vat_account_id) REFERENCES accounts (id),
  CONSTRAINT fk_vi_user FOREIGN KEY (created_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_vi_no ON vat_invoices (company_id, kind, inv_no);
CREATE INDEX ix_vi_date ON vat_invoices (company_id, inv_date);

INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('vat', 'مالیات بر ارزش افزوده', 'file-text', '/vat', 'accounting.view', 70, 'مالی');
