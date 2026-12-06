-- ماژول‌های مدیریتی دیجی‌پی: اعلام واریز، استعلام، انتقال بانکی، متغیرهای قرارداد، کارت مجازی و عملیات سازمانی (انبار، خرید، فروش، منابع انسانی، دبیرخانه، پروژه)
CREATE TABLE dp_deposits (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  customer_id BIGINT UNSIGNED NOT NULL,
  amount BIGINT UNSIGNED NOT NULL,
  paid_at DATE NOT NULL,
  method VARCHAR(12) NOT NULL DEFAULT 'transfer',
  tracking_no VARCHAR(60) NULL,
  bank VARCHAR(60) NULL,
  description VARCHAR(500) NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'pending',
  reviewed_by BIGINT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_dpd_company FOREIGN KEY (company_id) REFERENCES companies (id),
  CONSTRAINT fk_dpd_customer FOREIGN KEY (customer_id) REFERENCES customers (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_dpd_company ON dp_deposits (company_id, status, id);

CREATE TABLE dp_inquiries (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  customer_id BIGINT UNSIGNED NOT NULL,
  kind VARCHAR(12) NOT NULL DEFAULT 'credit',
  provider VARCHAR(60) NULL,
  score INT NULL,
  result VARCHAR(1000) NULL,
  requested_at DATE NOT NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'pending',
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_dpi_company FOREIGN KEY (company_id) REFERENCES companies (id),
  CONSTRAINT fk_dpi_customer FOREIGN KEY (customer_id) REFERENCES customers (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_dpi_company ON dp_inquiries (company_id, status, id);

CREATE TABLE dp_transfers (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  payee_type VARCHAR(12) NOT NULL DEFAULT 'merchant',
  payee_name VARCHAR(150) NOT NULL,
  iban VARCHAR(26) NOT NULL,
  amount BIGINT UNSIGNED NOT NULL,
  bank_ref VARCHAR(60) NULL,
  transferred_at DATE NULL,
  description VARCHAR(500) NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'pending',
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_dpt_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_dpt_company ON dp_transfers (company_id, status, id);

CREATE TABLE dp_variables (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  var_key VARCHAR(40) NOT NULL,
  label VARCHAR(120) NOT NULL,
  source VARCHAR(12) NOT NULL DEFAULT 'customer',
  sample VARCHAR(200) NULL,
  description VARCHAR(500) NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'active',
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_dpv_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_dpv_key ON dp_variables (company_id, var_key);

CREATE TABLE dp_cards (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  customer_id BIGINT UNSIGNED NOT NULL,
  last4 CHAR(4) NOT NULL,
  holder VARCHAR(120) NOT NULL,
  expiry VARCHAR(5) NOT NULL,
  limit_amount BIGINT UNSIGNED NOT NULL DEFAULT 0,
  balance BIGINT UNSIGNED NOT NULL DEFAULT 0,
  provider_ref VARCHAR(80) NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'active',
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_dpc_company FOREIGN KEY (company_id) REFERENCES companies (id),
  CONSTRAINT fk_dpc_customer FOREIGN KEY (customer_id) REFERENCES customers (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_dpc_company ON dp_cards (company_id, status, id);

CREATE TABLE dp_warehouses (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  code VARCHAR(30) NOT NULL,
  address VARCHAR(300) NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'active',
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_dpw_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_dpw_code ON dp_warehouses (company_id, code);

CREATE TABLE dp_stock_moves (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  warehouse_id BIGINT UNSIGNED NOT NULL,
  kind VARCHAR(8) NOT NULL DEFAULT 'in',
  item_name VARCHAR(190) NOT NULL,
  qty INT NOT NULL,
  unit VARCHAR(20) NULL,
  ref_no VARCHAR(60) NULL,
  moved_at DATE NOT NULL,
  notes VARCHAR(500) NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_dpsm_company FOREIGN KEY (company_id) REFERENCES companies (id),
  CONSTRAINT fk_dpsm_wh FOREIGN KEY (warehouse_id) REFERENCES dp_warehouses (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_dpsm_company ON dp_stock_moves (company_id, warehouse_id, id);

CREATE TABLE dp_purchase_orders (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  order_no VARCHAR(40) NOT NULL,
  supplier_name VARCHAR(150) NOT NULL,
  order_date DATE NOT NULL,
  total BIGINT UNSIGNED NOT NULL,
  notes VARCHAR(500) NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'draft',
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_dppo_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_dppo_no ON dp_purchase_orders (company_id, order_no);

CREATE TABLE dp_sales_invoices (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  invoice_no VARCHAR(40) NOT NULL,
  customer_id BIGINT UNSIGNED NULL,
  customer_name VARCHAR(150) NULL,
  invoice_date DATE NOT NULL,
  subtotal BIGINT UNSIGNED NOT NULL,
  vat_percent DECIMAL(5,2) NOT NULL DEFAULT 9,
  total BIGINT UNSIGNED NOT NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'draft',
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_dpsi_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_dpsi_no ON dp_sales_invoices (company_id, invoice_no);

CREATE TABLE dp_employees (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  full_name VARCHAR(150) NOT NULL,
  national_code CHAR(10) NOT NULL,
  personnel_no VARCHAR(30) NULL,
  position VARCHAR(100) NULL,
  department VARCHAR(100) NULL,
  hire_date DATE NULL,
  base_salary BIGINT UNSIGNED NOT NULL DEFAULT 0,
  status VARCHAR(12) NOT NULL DEFAULT 'active',
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_dpe_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_dpe_nc ON dp_employees (company_id, national_code);

CREATE TABLE dp_letters (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  letter_no VARCHAR(40) NOT NULL,
  direction VARCHAR(10) NOT NULL DEFAULT 'in',
  subject VARCHAR(200) NOT NULL,
  party VARCHAR(150) NULL,
  letter_date DATE NOT NULL,
  body VARCHAR(2000) NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'registered',
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_dpl_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_dpl_no ON dp_letters (company_id, letter_no);

CREATE TABLE dp_projects (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  code VARCHAR(30) NOT NULL,
  title VARCHAR(190) NOT NULL,
  manager VARCHAR(120) NULL,
  start_date DATE NULL,
  end_date DATE NULL,
  budget BIGINT UNSIGNED NOT NULL DEFAULT 0,
  progress_percent INT NOT NULL DEFAULT 0,
  status VARCHAR(12) NOT NULL DEFAULT 'planned',
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_dpp_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_dpp_code ON dp_projects (company_id, code);

UPDATE menu_items SET url = '/m/role-dashboards' WHERE menu_key = 'dp-role-dashboards';
UPDATE menu_items SET url = '/m/deposits' WHERE menu_key = 'dp-deposits';
UPDATE menu_items SET url = '/m/inquiries' WHERE menu_key = 'dp-inquiries';
UPDATE menu_items SET url = '/m/transfers' WHERE menu_key = 'dp-transfers';
UPDATE menu_items SET url = '/m/variables' WHERE menu_key = 'dp-variables';
UPDATE menu_items SET url = '/m/cards' WHERE menu_key = 'dp-cards';
UPDATE menu_items SET url = '/m/erp' WHERE menu_key = 'dp-erp';
UPDATE menu_items SET url = '/m/erp-stock' WHERE menu_key = 'dp-erp-stock';
UPDATE menu_items SET url = '/m/erp-purchase' WHERE menu_key = 'dp-erp-purchase';
UPDATE menu_items SET url = '/m/erp-sales' WHERE menu_key = 'dp-erp-sales';
UPDATE menu_items SET url = '/m/erp-hr' WHERE menu_key = 'dp-erp-hr';
UPDATE menu_items SET url = '/m/erp-letters' WHERE menu_key = 'dp-erp-letters';
UPDATE menu_items SET url = '/m/erp-projects' WHERE menu_key = 'dp-erp-projects';
UPDATE menu_items SET url = '/m/command' WHERE menu_key = 'dp-command';
UPDATE menu_items SET url = '/m/jobs' WHERE menu_key = 'dp-jobs';
UPDATE menu_items SET url = '/m/backups' WHERE menu_key = 'dp-backups';
UPDATE menu_items SET permission = 'dp.view' WHERE menu_key LIKE 'dp-%' AND url LIKE '/m/%';
