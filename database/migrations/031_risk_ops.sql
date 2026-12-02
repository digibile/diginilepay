-- اسنپ‌شات پرتفوی، سیاست اعتباری، ضامن، مرجوعی و تیکت
CREATE TABLE portfolio_snapshots (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  snap_date DATE NOT NULL,
  outstanding BIGINT UNSIGNED NOT NULL DEFAULT 0,
  loans_count INT UNSIGNED NOT NULL DEFAULT 0,
  par1_amount BIGINT UNSIGNED NOT NULL DEFAULT 0,
  par7_amount BIGINT UNSIGNED NOT NULL DEFAULT 0,
  par30_amount BIGINT UNSIGNED NOT NULL DEFAULT 0,
  par90_amount BIGINT UNSIGNED NOT NULL DEFAULT 0,
  par1_loans INT UNSIGNED NOT NULL DEFAULT 0,
  par30_loans INT UNSIGNED NOT NULL DEFAULT 0,
  par90_loans INT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_ps_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_ps_company_date ON portfolio_snapshots (company_id, snap_date);

CREATE TABLE credit_policies (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  max_active_loans INT UNSIGNED NOT NULL DEFAULT 0,
  block_overdue_days INT UNSIGNED NOT NULL DEFAULT 0,
  max_pct_of_limit INT UNSIGNED NOT NULL DEFAULT 100,
  guarantor_above BIGINT UNSIGNED NOT NULL DEFAULT 0,
  updated_by BIGINT UNSIGNED NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_cp_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_cp_company ON credit_policies (company_id);

CREATE TABLE loan_guarantors (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  loan_id BIGINT UNSIGNED NOT NULL,
  full_name VARCHAR(120) NOT NULL,
  national_code VARCHAR(10) NOT NULL,
  mobile VARCHAR(11) NULL,
  relation VARCHAR(60) NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_lg_company FOREIGN KEY (company_id) REFERENCES companies (id),
  CONSTRAINT fk_lg_loan FOREIGN KEY (loan_id) REFERENCES loans (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_lg_loan ON loan_guarantors (loan_id);

CREATE TABLE order_returns (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  order_id BIGINT UNSIGNED NOT NULL,
  kind VARCHAR(10) NOT NULL,
  amount BIGINT UNSIGNED NOT NULL DEFAULT 0,
  reason VARCHAR(250) NOT NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_or_company FOREIGN KEY (company_id) REFERENCES companies (id),
  CONSTRAINT fk_or_order FOREIGN KEY (order_id) REFERENCES orders (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_or_order ON order_returns (order_id);

CREATE TABLE tickets (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  customer_id BIGINT UNSIGNED NULL,
  subject VARCHAR(160) NOT NULL,
  category VARCHAR(20) NOT NULL DEFAULT 'general',
  priority VARCHAR(10) NOT NULL DEFAULT 'normal',
  status VARCHAR(10) NOT NULL DEFAULT 'open',
  assigned_to BIGINT UNSIGNED NULL,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  closed_at DATETIME NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_tk_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_tk_company_status ON tickets (company_id, status, priority);
CREATE INDEX ix_tk_customer ON tickets (customer_id);

CREATE TABLE ticket_messages (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  ticket_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  body TEXT NOT NULL,
  is_internal TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_tm_ticket FOREIGN KEY (ticket_id) REFERENCES tickets (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_tm_ticket ON ticket_messages (ticket_id, id);

INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('tickets', 'تیکت‌های پشتیبانی', 'mail', '/tickets', 'tickets.view', 58, 'عملیات');
INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('credit-policy', 'سیاست اعتباری', 'shield', '/credit-policy', 'credit.policy', 25, 'عملیات');
INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('settlements', 'تسویه فروشندگان', 'banknote', '/settlements', 'settlements.manage', 27, 'عملیات');
