-- دریافت و پرداخت (خزانه‌داری): رسید/پرداخت نقدی، بانکی و کارتی با سند حسابداری خودکار
CREATE TABLE treasury_docs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  kind VARCHAR(10) NOT NULL,
  doc_no INT NOT NULL,
  doc_date DATE NOT NULL,
  party VARCHAR(150) NOT NULL,
  method VARCHAR(10) NOT NULL,
  amount BIGINT UNSIGNED NOT NULL,
  cash_account_id BIGINT UNSIGNED NOT NULL,
  counter_account_id BIGINT UNSIGNED NOT NULL,
  description VARCHAR(250) NULL,
  reference VARCHAR(60) NULL,
  entry_id BIGINT UNSIGNED NULL,
  cancel_entry_id BIGINT UNSIGNED NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'posted',
  created_by BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  cancelled_at DATETIME NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_td_company FOREIGN KEY (company_id) REFERENCES companies (id),
  CONSTRAINT fk_td_cash FOREIGN KEY (cash_account_id) REFERENCES accounts (id),
  CONSTRAINT fk_td_counter FOREIGN KEY (counter_account_id) REFERENCES accounts (id),
  CONSTRAINT fk_td_user FOREIGN KEY (created_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_td_no ON treasury_docs (company_id, doc_no);
CREATE INDEX ix_td_date ON treasury_docs (company_id, doc_date);

INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('treasury', 'دریافت و پرداخت', 'wallet', '/treasury', 'accounting.view', 67, 'مالی');
