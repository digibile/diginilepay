-- دیجی بایل پی — ساختار کامل دیتابیس (MySQL 8 / MariaDB 10.4+)
-- تولیدشده توسط bin/export-sql.php از Migrationهای نسخه‌بندی‌شده؛ دستی ویرایش نکنید.
-- روش ورود: phpMyAdmin → دیتابیس خالی را انتخاب کنید → Import → ابتدا schema.sql و بعد data.sql
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(100) NOT NULL PRIMARY KEY, applied_at DATETIME NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===== 001_core.sql =====
-- هسته: شرکت‌ها، نقش‌ها، مجوزها، کاربران، حسابرسی، منو
CREATE TABLE companies (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  parent_id BIGINT UNSIGNED NULL,
  code VARCHAR(40) NOT NULL,
  name VARCHAR(190) NOT NULL,
  brand_name VARCHAR(190) NULL,
  status ENUM('active','suspended') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_companies_parent FOREIGN KEY (parent_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_companies_code ON companies (code);

CREATE TABLE roles (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  slug VARCHAR(60) NOT NULL,
  name VARCHAR(120) NOT NULL,
  is_system TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_roles_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_roles_company_slug ON roles (company_id, slug);

CREATE TABLE role_permissions (
  role_id BIGINT UNSIGNED NOT NULL,
  permission VARCHAR(80) NOT NULL,
  PRIMARY KEY (role_id, permission),
  CONSTRAINT fk_roleperm_role FOREIGN KEY (role_id) REFERENCES roles (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE users (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  role_id BIGINT UNSIGNED NOT NULL,
  username VARCHAR(80) NOT NULL,
  full_name VARCHAR(150) NOT NULL,
  mobile VARCHAR(11) NULL,
  password_hash VARCHAR(255) NOT NULL,
  status ENUM('active','disabled') NOT NULL DEFAULT 'active',
  last_login_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_users_company FOREIGN KEY (company_id) REFERENCES companies (id),
  CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_users_username ON users (username);
CREATE INDEX ix_users_company ON users (company_id);

CREATE TABLE login_attempts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  username VARCHAR(80) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  success TINYINT(1) NOT NULL,
  attempted_at DATETIME NOT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_login_attempts_user ON login_attempts (username, attempted_at);
CREATE INDEX ix_login_attempts_ip ON login_attempts (ip, attempted_at);

CREATE TABLE audit_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NULL,
  user_id BIGINT UNSIGNED NULL,
  action VARCHAR(80) NOT NULL,
  entity VARCHAR(60) NOT NULL,
  entity_id BIGINT UNSIGNED NULL,
  details TEXT NULL,
  ip VARCHAR(45) NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_audit_company_date ON audit_logs (company_id, created_at);
CREATE INDEX ix_audit_entity ON audit_logs (entity, entity_id);

CREATE TABLE menu_items (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  menu_key VARCHAR(60) NOT NULL,
  title VARCHAR(120) NOT NULL,
  icon VARCHAR(40) NOT NULL,
  url VARCHAR(120) NOT NULL,
  permission VARCHAR(80) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_menu_key ON menu_items (menu_key);

INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order) VALUES ('dashboard', 'داشبورد', 'dashboard', '/dashboard', 'dashboard.view', 10);
INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order) VALUES ('customers', 'مشتریان', 'id-card', '/customers', 'customers.view', 20);
INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order) VALUES ('plans', 'طرح‌های تسهیلاتی', 'tag', '/plans', 'plans.view', 30);
INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order) VALUES ('loans', 'تسهیلات', 'file-text', '/loans', 'loans.view', 40);
INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order) VALUES ('installments', 'اقساط و وصول', 'calendar', '/installments', 'installments.view', 50);
INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order) VALUES ('companies', 'شرکت‌ها', 'building', '/companies', 'companies.view', 60);
INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order) VALUES ('users', 'کاربران', 'users', '/users', 'users.view', 70);
INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order) VALUES ('roles', 'نقش‌ها و مجوزها', 'shield', '/roles', 'roles.view', 80);
INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order) VALUES ('audit', 'گزارش حسابرسی', 'clipboard', '/audit', 'audit.view', 90);

INSERT INTO schema_migrations (version, applied_at) VALUES ('001_core.sql', NOW());

-- ===== 002_lending.sql =====
-- مشتریان، طرح‌ها، تسهیلات، اقساط، کیف پول و پرداخت‌ها (مبالغ به ریال و عدد صحیح)
CREATE TABLE customers (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  national_code VARCHAR(10) NOT NULL,
  full_name VARCHAR(150) NOT NULL,
  mobile VARCHAR(11) NOT NULL,
  credit_limit BIGINT UNSIGNED NOT NULL DEFAULT 0,
  wallet_balance BIGINT UNSIGNED NOT NULL DEFAULT 0,
  status ENUM('active','blocked') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_customers_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_customers_company_nc ON customers (company_id, national_code);
CREATE INDEX ix_customers_mobile ON customers (company_id, mobile);

CREATE TABLE loan_plans (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(150) NOT NULL,
  months INT NOT NULL,
  annual_rate_percent DECIMAL(5,2) NOT NULL,
  fee_percent DECIMAL(5,2) NOT NULL DEFAULT 0,
  min_amount BIGINT UNSIGNED NOT NULL,
  max_amount BIGINT UNSIGNED NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_plans_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_plans_company ON loan_plans (company_id, is_active);

CREATE TABLE loans (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  customer_id BIGINT UNSIGNED NOT NULL,
  plan_id BIGINT UNSIGNED NOT NULL,
  principal BIGINT UNSIGNED NOT NULL,
  months INT NOT NULL,
  annual_rate_percent DECIMAL(5,2) NOT NULL,
  fee_amount BIGINT UNSIGNED NOT NULL DEFAULT 0,
  total_interest BIGINT UNSIGNED NOT NULL DEFAULT 0,
  total_payable BIGINT UNSIGNED NOT NULL DEFAULT 0,
  status ENUM('pending','active','rejected','closed') NOT NULL DEFAULT 'pending',
  requested_by BIGINT UNSIGNED NOT NULL,
  decided_by BIGINT UNSIGNED NULL,
  decided_at DATETIME NULL,
  decision_note VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_loans_company FOREIGN KEY (company_id) REFERENCES companies (id),
  CONSTRAINT fk_loans_customer FOREIGN KEY (customer_id) REFERENCES customers (id),
  CONSTRAINT fk_loans_plan FOREIGN KEY (plan_id) REFERENCES loan_plans (id),
  CONSTRAINT fk_loans_requested FOREIGN KEY (requested_by) REFERENCES users (id),
  CONSTRAINT fk_loans_decided FOREIGN KEY (decided_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_loans_company_status ON loans (company_id, status);
CREATE INDEX ix_loans_customer ON loans (customer_id);

CREATE TABLE installments (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  loan_id BIGINT UNSIGNED NOT NULL,
  seq INT NOT NULL,
  due_date DATE NOT NULL,
  principal_part BIGINT UNSIGNED NOT NULL,
  interest_part BIGINT UNSIGNED NOT NULL,
  amount BIGINT UNSIGNED NOT NULL,
  paid_amount BIGINT UNSIGNED NOT NULL DEFAULT 0,
  status ENUM('due','partial','paid') NOT NULL DEFAULT 'due',
  paid_at DATETIME NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_inst_company FOREIGN KEY (company_id) REFERENCES companies (id),
  CONSTRAINT fk_inst_loan FOREIGN KEY (loan_id) REFERENCES loans (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_inst_loan_seq ON installments (loan_id, seq);
CREATE INDEX ix_inst_company_due ON installments (company_id, status, due_date);

CREATE TABLE wallet_transactions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  customer_id BIGINT UNSIGNED NOT NULL,
  type ENUM('topup','installment','order') NOT NULL,
  amount BIGINT NOT NULL,
  balance_after BIGINT UNSIGNED NOT NULL,
  ref_id BIGINT UNSIGNED NULL,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_wtx_company FOREIGN KEY (company_id) REFERENCES companies (id),
  CONSTRAINT fk_wtx_customer FOREIGN KEY (customer_id) REFERENCES customers (id),
  CONSTRAINT fk_wtx_user FOREIGN KEY (created_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_wtx_customer ON wallet_transactions (customer_id, created_at);

CREATE TABLE payments (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  loan_id BIGINT UNSIGNED NOT NULL,
  installment_id BIGINT UNSIGNED NOT NULL,
  amount BIGINT UNSIGNED NOT NULL,
  method ENUM('wallet','cash') NOT NULL,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_pay_company FOREIGN KEY (company_id) REFERENCES companies (id),
  CONSTRAINT fk_pay_loan FOREIGN KEY (loan_id) REFERENCES loans (id),
  CONSTRAINT fk_pay_inst FOREIGN KEY (installment_id) REFERENCES installments (id),
  CONSTRAINT fk_pay_user FOREIGN KEY (created_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_pay_company_date ON payments (company_id, created_at);

INSERT INTO schema_migrations (version, applied_at) VALUES ('002_lending.sql', NOW());

-- ===== 003_commerce.sql =====
-- بازارگاه: فروشندگان، محصولات، سفارش، تسویه؛ یادداشت پیگیری وصول؛ گروه‌بندی منو
ALTER TABLE menu_items ADD COLUMN section VARCHAR(60) NULL;
UPDATE menu_items SET section = 'عملیات' WHERE menu_key IN ('dashboard', 'customers', 'plans', 'loans', 'installments');
UPDATE menu_items SET section = 'مدیریت', sort_order = sort_order + 20 WHERE menu_key IN ('companies', 'users', 'roles', 'audit');
INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('merchants', 'فروشندگان', 'store', '/merchants', 'merchants.view', 22, 'عملیات');
INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('products', 'محصولات', 'box', '/products', 'products.view', 24, 'عملیات');
INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('orders', 'سفارش‌ها', 'cart', '/orders', 'orders.view', 26, 'عملیات');

CREATE TABLE merchants (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(150) NOT NULL,
  contact_name VARCHAR(150) NULL,
  mobile VARCHAR(11) NULL,
  commission_percent DECIMAL(5,2) NOT NULL DEFAULT 0,
  status ENUM('active','disabled') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_merchants_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_merchants_company ON merchants (company_id, status);

CREATE TABLE products (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  merchant_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(190) NOT NULL,
  sku VARCHAR(60) NULL,
  price BIGINT UNSIGNED NOT NULL,
  stock INT NOT NULL DEFAULT 0,
  status ENUM('active','disabled') NOT NULL DEFAULT 'active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_products_company FOREIGN KEY (company_id) REFERENCES companies (id),
  CONSTRAINT fk_products_merchant FOREIGN KEY (merchant_id) REFERENCES merchants (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_products_merchant ON products (company_id, merchant_id, status);

CREATE TABLE settlements (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  merchant_id BIGINT UNSIGNED NOT NULL,
  gross_amount BIGINT UNSIGNED NOT NULL,
  commission_amount BIGINT UNSIGNED NOT NULL,
  net_amount BIGINT UNSIGNED NOT NULL,
  orders_count INT NOT NULL,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_settle_company FOREIGN KEY (company_id) REFERENCES companies (id),
  CONSTRAINT fk_settle_merchant FOREIGN KEY (merchant_id) REFERENCES merchants (id),
  CONSTRAINT fk_settle_user FOREIGN KEY (created_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_settle_merchant ON settlements (company_id, merchant_id, created_at);

CREATE TABLE orders (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  merchant_id BIGINT UNSIGNED NOT NULL,
  customer_id BIGINT UNSIGNED NOT NULL,
  payment_type ENUM('cash','installment') NOT NULL,
  total BIGINT UNSIGNED NOT NULL,
  commission_amount BIGINT UNSIGNED NOT NULL DEFAULT 0,
  loan_id BIGINT UNSIGNED NULL,
  settlement_id BIGINT UNSIGNED NULL,
  status ENUM('pending','confirmed','cancelled') NOT NULL DEFAULT 'pending',
  created_by BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_orders_company FOREIGN KEY (company_id) REFERENCES companies (id),
  CONSTRAINT fk_orders_merchant FOREIGN KEY (merchant_id) REFERENCES merchants (id),
  CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES customers (id),
  CONSTRAINT fk_orders_loan FOREIGN KEY (loan_id) REFERENCES loans (id),
  CONSTRAINT fk_orders_settlement FOREIGN KEY (settlement_id) REFERENCES settlements (id),
  CONSTRAINT fk_orders_user FOREIGN KEY (created_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_orders_company_status ON orders (company_id, status, created_at);
CREATE INDEX ix_orders_merchant ON orders (merchant_id, status, settlement_id);
CREATE INDEX ix_orders_loan ON orders (loan_id);

CREATE TABLE order_items (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(190) NOT NULL,
  unit_price BIGINT UNSIGNED NOT NULL,
  qty INT NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_items_order FOREIGN KEY (order_id) REFERENCES orders (id),
  CONSTRAINT fk_items_product FOREIGN KEY (product_id) REFERENCES products (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_items_order ON order_items (order_id);

CREATE TABLE collection_notes (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  installment_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  note VARCHAR(250) NOT NULL,
  promise_date DATE NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_notes_company FOREIGN KEY (company_id) REFERENCES companies (id),
  CONSTRAINT fk_notes_inst FOREIGN KEY (installment_id) REFERENCES installments (id),
  CONSTRAINT fk_notes_user FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_notes_inst ON collection_notes (installment_id, id);

INSERT INTO schema_migrations (version, applied_at) VALUES ('003_commerce.sql', NOW());

-- ===== 004_accounting.sql =====
-- حسابداری دوطرفه: سرفصل حساب‌ها، اسناد و آرتیکل‌ها
CREATE TABLE accounts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  code VARCHAR(20) NOT NULL,
  name VARCHAR(150) NOT NULL,
  type ENUM('asset','liability','equity','revenue','expense') NOT NULL,
  is_system TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_accounts_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_accounts_company_code ON accounts (company_id, code);

CREATE TABLE journal_entries (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  entry_no INT NOT NULL,
  entry_date DATE NOT NULL,
  description VARCHAR(250) NOT NULL,
  source_type VARCHAR(30) NOT NULL,
  source_id BIGINT UNSIGNED NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_je_company FOREIGN KEY (company_id) REFERENCES companies (id),
  CONSTRAINT fk_je_user FOREIGN KEY (created_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_je_company_no ON journal_entries (company_id, entry_no);
CREATE INDEX ix_je_date ON journal_entries (company_id, entry_date);
CREATE INDEX ix_je_source ON journal_entries (source_type, source_id);

CREATE TABLE journal_lines (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  entry_id BIGINT UNSIGNED NOT NULL,
  account_id BIGINT UNSIGNED NOT NULL,
  debit BIGINT UNSIGNED NOT NULL DEFAULT 0,
  credit BIGINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  CONSTRAINT fk_jl_entry FOREIGN KEY (entry_id) REFERENCES journal_entries (id),
  CONSTRAINT fk_jl_account FOREIGN KEY (account_id) REFERENCES accounts (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_jl_entry ON journal_lines (entry_id);
CREATE INDEX ix_jl_account ON journal_lines (account_id);

INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('accounts', 'سرفصل حساب‌ها', 'book', '/accounts', 'accounting.view', 60, 'مالی');
INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('journal', 'اسناد حسابداری', 'file-text', '/journal', 'accounting.view', 62, 'مالی');
INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('trial', 'تراز آزمایشی', 'scale', '/trial-balance', 'accounting.view', 64, 'مالی');
INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('reports', 'گزارش‌ها', 'chart', '/reports', 'reports.view', 66, 'مالی');

INSERT INTO schema_migrations (version, applied_at) VALUES ('004_accounting.sql', NOW());

-- ===== 005_statements.sql =====
INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('statements', 'صورت‌های مالی', 'clipboard', '/statements', 'accounting.view', 65, 'مالی');

INSERT INTO schema_migrations (version, applied_at) VALUES ('005_statements.sql', NOW());

-- ===== 006_late_fees.sql =====
ALTER TABLE loan_plans ADD COLUMN late_fee_daily_percent DECIMAL(5,2) NOT NULL DEFAULT 0;
ALTER TABLE loans ADD COLUMN late_fee_daily_percent DECIMAL(5,2) NOT NULL DEFAULT 0;
ALTER TABLE installments ADD COLUMN late_fee_accrued BIGINT UNSIGNED NOT NULL DEFAULT 0;
ALTER TABLE installments ADD COLUMN late_fee_paid BIGINT UNSIGNED NOT NULL DEFAULT 0;
ALTER TABLE installments ADD COLUMN late_fee_until DATE NULL;
INSERT INTO accounts (company_id, code, name, type, is_system) SELECT id, '4103', 'درآمد جریمه تأخیر', 'revenue', 1 FROM companies;

INSERT INTO schema_migrations (version, applied_at) VALUES ('006_late_fees.sql', NOW());

-- ===== 007_accounting_pro.sql =====
-- حسابداری پیشرفته: سال مالی، اسناد موقت/قطعی، ابطال سند، حساب‌های درختی
CREATE TABLE fiscal_years (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(100) NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  status ENUM('open','closed') NOT NULL DEFAULT 'open',
  closed_by BIGINT UNSIGNED NULL,
  closed_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_fy_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_fy_company_start ON fiscal_years (company_id, start_date);

ALTER TABLE accounts ADD COLUMN parent_id BIGINT UNSIGNED NULL;
ALTER TABLE accounts ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1;
CREATE INDEX ix_accounts_parent ON accounts (parent_id);
ALTER TABLE journal_entries ADD COLUMN status VARCHAR(10) NOT NULL DEFAULT 'final';
ALTER TABLE journal_entries ADD COLUMN reference VARCHAR(60) NULL;
ALTER TABLE journal_entries ADD COLUMN fiscal_year_id BIGINT UNSIGNED NULL;
ALTER TABLE journal_entries ADD COLUMN reversal_of BIGINT UNSIGNED NULL;
ALTER TABLE journal_entries ADD COLUMN reversed_by BIGINT UNSIGNED NULL;
CREATE INDEX ix_je_status ON journal_entries (company_id, status, entry_date);
ALTER TABLE journal_lines ADD COLUMN description VARCHAR(250) NULL;

INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('fiscal', 'سال‌های مالی', 'calendar', '/fiscal-years', 'accounting.view', 68, 'مالی');

INSERT INTO schema_migrations (version, applied_at) VALUES ('007_accounting_pro.sql', NOW());

-- ===== 008_accounting_groups.php (مهاجرت داده‌ای PHP؛ اثر آن در data.sql است) =====

INSERT INTO schema_migrations (version, applied_at) VALUES ('008_accounting_groups.php', NOW());

-- ===== 009_status_history.sql =====
-- تاریخچه‌ی تغییر وضعیت موجودیت‌ها (مشتری، فروشنده) با دلیل اجباری
CREATE TABLE status_history (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  entity VARCHAR(30) NOT NULL,
  entity_id BIGINT UNSIGNED NOT NULL,
  from_status VARCHAR(20) NOT NULL,
  to_status VARCHAR(20) NOT NULL,
  reason VARCHAR(500) NOT NULL,
  user_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_status_history_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_status_history_entity ON status_history (company_id, entity, entity_id);

INSERT INTO schema_migrations (version, applied_at) VALUES ('009_status_history.sql', NOW());

-- ===== 010_notes_stock.sql =====
-- یادداشت‌های داخلی روی هر موجودیت و دفتر حرکت موجودی کالا
CREATE TABLE entity_notes (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  entity VARCHAR(30) NOT NULL,
  entity_id BIGINT UNSIGNED NOT NULL,
  body VARCHAR(2000) NOT NULL,
  pinned TINYINT(1) NOT NULL DEFAULT 0,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_entity_notes_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_entity_notes_entity ON entity_notes (company_id, entity, entity_id);

CREATE TABLE stock_movements (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NOT NULL,
  delta INT NOT NULL,
  balance_after INT NOT NULL,
  kind VARCHAR(20) NOT NULL,
  reason VARCHAR(300) NULL,
  ref_id BIGINT UNSIGNED NULL,
  user_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_stock_movements_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_stock_movements_product ON stock_movements (company_id, product_id);

INSERT INTO schema_migrations (version, applied_at) VALUES ('010_notes_stock.sql', NOW());

-- ===== 011_dimensions.sql =====
-- حساب تفصیلی (اشخاص/طرف‌حساب‌ها) و مرکز هزینه؛ ابعاد اختیاری روی ردیف سند
CREATE TABLE dimensions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  kind VARCHAR(20) NOT NULL,
  code VARCHAR(20) NOT NULL,
  name VARCHAR(120) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_dimensions_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_dimensions_code ON dimensions (company_id, kind, code);

ALTER TABLE journal_lines ADD COLUMN detail_id BIGINT UNSIGNED NULL;
ALTER TABLE journal_lines ADD COLUMN cost_center_id BIGINT UNSIGNED NULL;
CREATE INDEX ix_journal_lines_detail ON journal_lines (detail_id);
CREATE INDEX ix_journal_lines_cc ON journal_lines (cost_center_id);

INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('dimensions', 'تفصیلی و مرکز هزینه', 'users', '/dimensions', 'accounting.view', 69, 'مالی');

INSERT INTO schema_migrations (version, applied_at) VALUES ('011_dimensions.sql', NOW());

-- ===== 012_cheques_reconcile.sql =====
-- چک‌های دریافتی/صادره و تطبیق بانکی
CREATE TABLE cheques (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  direction VARCHAR(10) NOT NULL,
  cheque_no VARCHAR(30) NOT NULL,
  bank_name VARCHAR(60) NOT NULL,
  amount BIGINT UNSIGNED NOT NULL,
  issue_date DATE NOT NULL,
  due_date DATE NOT NULL,
  party VARCHAR(120) NOT NULL,
  detail_id BIGINT UNSIGNED NULL,
  counter_account_id BIGINT UNSIGNED NOT NULL,
  bank_account_id BIGINT UNSIGNED NULL,
  status VARCHAR(20) NOT NULL,
  description VARCHAR(250) NULL,
  reg_entry_id BIGINT UNSIGNED NULL,
  final_entry_id BIGINT UNSIGNED NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_cheques_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_cheques_no ON cheques (company_id, direction, bank_name, cheque_no);
CREATE INDEX ix_cheques_due ON cheques (company_id, status, due_date);

CREATE TABLE bank_reconciliations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  account_id BIGINT UNSIGNED NOT NULL,
  statement_date DATE NOT NULL,
  statement_balance BIGINT NOT NULL,
  lines_count INT NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'active',
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_bank_rec_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_bank_rec_account ON bank_reconciliations (company_id, account_id);

ALTER TABLE journal_lines ADD COLUMN reconciliation_id BIGINT UNSIGNED NULL;
CREATE INDEX ix_journal_lines_rec ON journal_lines (reconciliation_id);

INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('cheques', 'چک‌ها', 'banknote', '/cheques', 'accounting.view', 70, 'مالی');
INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('reconcile', 'تطبیق بانکی', 'check', '/reconciliation', 'accounting.view', 71, 'مالی');

INSERT INTO schema_migrations (version, applied_at) VALUES ('012_cheques_reconcile.sql', NOW());

-- ===== 013_cheque_accounts.php (مهاجرت داده‌ای PHP؛ اثر آن در data.sql است) =====

INSERT INTO schema_migrations (version, applied_at) VALUES ('013_cheque_accounts.php', NOW());

-- ===== 014_mfa.sql =====
-- احراز هویت دومرحله‌ای (TOTP) و کدهای بازیابی
ALTER TABLE users ADD COLUMN mfa_secret VARCHAR(255) NULL;
ALTER TABLE users ADD COLUMN mfa_enabled TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE users ADD COLUMN mfa_last_step BIGINT NULL;

CREATE TABLE mfa_recovery_codes (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  code_hash VARCHAR(64) NOT NULL,
  used_at DATETIME NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_mfa_codes_user FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_mfa_codes_user ON mfa_recovery_codes (user_id);

INSERT INTO schema_migrations (version, applied_at) VALUES ('014_mfa.sql', NOW());

-- ===== 015_alerts_menu.sql =====
-- مرکز هشدارها: هشدارها زنده از داده‌ها محاسبه می‌شوند؛ فقط ورودی منو لازم است
INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order) VALUES ('alerts', 'هشدارها', 'bell', '/alerts', 'dashboard.view', 11);

INSERT INTO schema_migrations (version, applied_at) VALUES ('015_alerts_menu.sql', NOW());

-- ===== 016_leads.sql =====
-- درخواست‌های اعتبار از صفحه‌ی عمومی سایت
CREATE TABLE leads (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  full_name VARCHAR(150) NOT NULL,
  mobile VARCHAR(11) NOT NULL,
  national_code VARCHAR(10) NULL,
  requested_amount BIGINT UNSIGNED NULL,
  plan_id BIGINT UNSIGNED NULL,
  message VARCHAR(500) NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'new',
  ip VARCHAR(45) NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_leads_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_leads_company ON leads (company_id, status, created_at);
CREATE INDEX ix_leads_ip ON leads (ip, created_at);
INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('leads', 'درخواست‌های اعتبار', 'clipboard', '/leads', 'customers.view', 21, 'عملیات');

INSERT INTO schema_migrations (version, applied_at) VALUES ('016_leads.sql', NOW());

-- ===== 017_gateway.sql =====
-- درخواست‌های پرداخت آنلاین (لینک پرداخت قسط یا شارژ کیف پول)
CREATE TABLE payment_requests (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  token VARCHAR(40) NOT NULL,
  kind VARCHAR(12) NOT NULL,
  customer_id BIGINT UNSIGNED NOT NULL,
  installment_id BIGINT UNSIGNED NULL,
  amount BIGINT UNSIGNED NOT NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'pending',
  gateway VARCHAR(20) NULL,
  authority VARCHAR(80) NULL,
  ref_id VARCHAR(80) NULL,
  note VARCHAR(250) NULL,
  expires_at DATETIME NOT NULL,
  paid_at DATETIME NULL,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_payreq_company FOREIGN KEY (company_id) REFERENCES companies (id),
  CONSTRAINT fk_payreq_customer FOREIGN KEY (customer_id) REFERENCES customers (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_payreq_token ON payment_requests (token);
CREATE INDEX ix_payreq_company ON payment_requests (company_id, status, created_at);
CREATE INDEX ix_payreq_inst ON payment_requests (installment_id);
INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('payment-links', 'لینک‌های پرداخت', 'wallet', '/payment-links', 'installments.view', 55, 'عملیات');

INSERT INTO schema_migrations (version, applied_at) VALUES ('017_gateway.sql', NOW());

-- ===== 018_payment_method.php (مهاجرت داده‌ای PHP؛ اثر آن در data.sql است) =====

INSERT INTO schema_migrations (version, applied_at) VALUES ('018_payment_method.php', NOW());

-- ===== 019_notifications.sql =====
-- صف پیامک/اعلان و وضعیت «خوانده‌شد» هشدارهای هر کاربر
CREATE TABLE notifications (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  customer_id BIGINT UNSIGNED NULL,
  channel VARCHAR(10) NOT NULL DEFAULT 'sms',
  recipient VARCHAR(20) NOT NULL,
  template VARCHAR(30) NOT NULL,
  body VARCHAR(500) NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'queued',
  attempts INT NOT NULL DEFAULT 0,
  last_error VARCHAR(250) NULL,
  provider_ref VARCHAR(80) NULL,
  dedupe_key VARCHAR(80) NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  sent_at DATETIME NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_notif_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_notif_company ON notifications (company_id, status, created_at);
CREATE INDEX ix_notif_dedupe ON notifications (company_id, dedupe_key);

CREATE TABLE alert_reads (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  alert_key VARCHAR(40) NOT NULL,
  seen_count INT NOT NULL,
  seen_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_alert_reads_user FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_alert_reads ON alert_reads (user_id, alert_key);
INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('notifications', 'پیامک‌ها', 'mail', '/notifications', 'customers.view', 56, 'عملیات');

INSERT INTO schema_migrations (version, applied_at) VALUES ('019_notifications.sql', NOW());

-- ===== 020_cheque_endorse.sql =====
-- پشت‌نویسی (واگذاری) چک دریافتی به شخص ثالث
ALTER TABLE cheques ADD COLUMN endorsed_to VARCHAR(120) NULL;
ALTER TABLE cheques ADD COLUMN endorse_entry_id BIGINT UNSIGNED NULL;

INSERT INTO schema_migrations (version, applied_at) VALUES ('020_cheque_endorse.sql', NOW());

-- ===== 021_site_cms.sql =====
-- محتوای قابل‌ویرایش صفحه‌ی اصلی عمومی (متن‌ها، تماس و سوالات متداول)
CREATE TABLE site_settings (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  skey VARCHAR(40) NOT NULL,
  svalue TEXT NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_site_settings_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_site_settings ON site_settings (company_id, skey);

CREATE TABLE site_faq (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  question VARCHAR(200) NOT NULL,
  answer VARCHAR(800) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  CONSTRAINT fk_site_faq_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_site_faq ON site_faq (company_id, sort_order);
INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('site-settings', 'محتوای صفحه‌ی اصلی', 'home', '/site-settings', 'site.manage', 22, 'عملیات');

INSERT INTO schema_migrations (version, applied_at) VALUES ('021_site_cms.sql', NOW());

-- ===== 022_site_permission.php (مهاجرت داده‌ای PHP؛ اثر آن در data.sql است) =====

INSERT INTO schema_migrations (version, applied_at) VALUES ('022_site_permission.php', NOW());

-- ===== 023_portal.sql =====
-- پرتال مشتری: کد یک‌بارمصرف پیامکی (فقط هش کد نگه‌داری می‌شود)
CREATE TABLE customer_otps (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  customer_id BIGINT UNSIGNED NOT NULL,
  code_hash CHAR(64) NOT NULL,
  attempts INT NOT NULL DEFAULT 0,
  used TINYINT(1) NOT NULL DEFAULT 0,
  expires_at DATETIME NOT NULL,
  ip VARCHAR(45) NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_otp_customer FOREIGN KEY (customer_id) REFERENCES customers (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_otp_customer ON customer_otps (customer_id, created_at);

INSERT INTO schema_migrations (version, applied_at) VALUES ('023_portal.sql', NOW());

-- ===== 024_media.sql =====
-- تصاویر (لوگوی شرکت و عکس کالا)؛ فایل‌ها در storage/uploads (خارج از وب‌روت) و از طریق /media سرو می‌شوند
CREATE TABLE media (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  kind VARCHAR(10) NOT NULL,
  ref_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
  filename VARCHAR(64) NOT NULL,
  mime VARCHAR(20) NOT NULL,
  size INT UNSIGNED NOT NULL,
  width INT NOT NULL,
  height INT NOT NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_media_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_media_ref ON media (company_id, kind, ref_id);

INSERT INTO schema_migrations (version, applied_at) VALUES ('024_media.sql', NOW());

-- ===== 025_catalog.sql =====
-- کاتالوگ عمومی: دسته‌بندی کالا، شهر/نوع/نشانی فروشگاه و درخواست‌های همکاری فروشندگان
CREATE TABLE categories (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(100) NOT NULL,
  icon VARCHAR(20) NOT NULL DEFAULT 'box',
  sort_order INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  CONSTRAINT fk_categories_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE products ADD COLUMN category_id BIGINT UNSIGNED NULL;
CREATE INDEX ix_products_category ON products (company_id, category_id);
ALTER TABLE merchants ADD COLUMN city VARCHAR(60) NULL;
ALTER TABLE merchants ADD COLUMN kind VARCHAR(10) NOT NULL DEFAULT 'online';
ALTER TABLE merchants ADD COLUMN address VARCHAR(250) NULL;
ALTER TABLE merchants ADD COLUMN description VARCHAR(500) NULL;

CREATE TABLE merchant_requests (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  business_name VARCHAR(150) NOT NULL,
  contact_name VARCHAR(150) NOT NULL,
  mobile VARCHAR(11) NOT NULL,
  city VARCHAR(60) NULL,
  kind VARCHAR(10) NOT NULL DEFAULT 'online',
  website VARCHAR(190) NULL,
  message VARCHAR(500) NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'new',
  ip VARCHAR(45) NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_mreq_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO schema_migrations (version, applied_at) VALUES ('025_catalog.sql', NOW());

-- ===== 026_integrations.sql =====
-- تنظیمات یکپارچه‌سازی (پیامک و درگاه پرداخت) به‌ازای هر شرکت؛ مقدارهای محرمانه رمزنگاری‌شده ذخیره می‌شوند
CREATE TABLE integration_settings (
  company_id BIGINT UNSIGNED NOT NULL,
  skey VARCHAR(40) NOT NULL,
  svalue TEXT NOT NULL,
  is_secret TINYINT(1) NOT NULL DEFAULT 0,
  updated_by BIGINT UNSIGNED NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (company_id, skey),
  CONSTRAINT fk_intset_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('integrations', 'پیامک و درگاه‌ها', 'zap', '/integrations', 'integrations.manage', 23, 'عملیات');

INSERT INTO schema_migrations (version, applied_at) VALUES ('026_integrations.sql', NOW());

-- ===== 027_integrations_permission.php (مهاجرت داده‌ای PHP؛ اثر آن در data.sql است) =====

INSERT INTO schema_migrations (version, applied_at) VALUES ('027_integrations_permission.php', NOW());

-- ===== 028_collections.sql =====
-- میز وصول: پرونده‌ی وصول به‌ازای مشتری، تخصیص به کارشناس و نتیجه‌ی قول پرداخت
CREATE TABLE collection_cases (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  customer_id BIGINT UNSIGNED NOT NULL,
  assigned_to BIGINT UNSIGNED NULL,
  stage VARCHAR(12) NOT NULL DEFAULT 'soft',
  status VARCHAR(10) NOT NULL DEFAULT 'open',
  close_reason VARCHAR(30) NULL,
  next_action_date DATE NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  closed_at DATETIME NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_cc_company FOREIGN KEY (company_id) REFERENCES companies (id),
  CONSTRAINT fk_cc_customer FOREIGN KEY (customer_id) REFERENCES customers (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_cc_company_status ON collection_cases (company_id, status, stage);
CREATE INDEX ix_cc_customer ON collection_cases (customer_id, status);

ALTER TABLE collection_notes ADD COLUMN case_id BIGINT UNSIGNED NULL;
ALTER TABLE collection_notes ADD COLUMN promise_amount BIGINT UNSIGNED NULL;
ALTER TABLE collection_notes ADD COLUMN promise_status VARCHAR(10) NULL;
CREATE INDEX ix_notes_case ON collection_notes (case_id, id);

INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('collections', 'میز وصول', 'clipboard', '/collections', 'collections.view', 54, 'عملیات');
INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('portfolio', 'ریسک سبد تسهیلات', 'scale', '/reports/portfolio', 'reports.view', 57, 'عملیات');

INSERT INTO schema_migrations (version, applied_at) VALUES ('028_collections.sql', NOW());

-- ===== 029_sms_templates.sql =====
-- قالب پیامک ویرایش‌پذیر به‌ازای هر شرکت؛ نبود ردیف یعنی قالب پیش‌فرض سیستم
CREATE TABLE sms_templates (
  company_id BIGINT UNSIGNED NOT NULL,
  code VARCHAR(30) NOT NULL,
  body VARCHAR(400) NOT NULL,
  updated_by BIGINT UNSIGNED NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (company_id, code),
  CONSTRAINT fk_smst_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('sms-templates', 'قالب‌های پیامک', 'mail', '/sms-templates', 'sms.manage', 24, 'عملیات');

INSERT INTO schema_migrations (version, applied_at) VALUES ('029_sms_templates.sql', NOW());

-- ===== 030_collections_permissions.php (مهاجرت داده‌ای PHP؛ اثر آن در data.sql است) =====

INSERT INTO schema_migrations (version, applied_at) VALUES ('030_collections_permissions.php', NOW());

-- ===== 031_risk_ops.sql =====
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

INSERT INTO schema_migrations (version, applied_at) VALUES ('031_risk_ops.sql', NOW());

-- ===== 032_risk_ops_permissions.php (مهاجرت داده‌ای PHP؛ اثر آن در data.sql است) =====

INSERT INTO schema_migrations (version, applied_at) VALUES ('032_risk_ops_permissions.php', NOW());

-- ===== 033_ai.sql =====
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

INSERT INTO schema_migrations (version, applied_at) VALUES ('033_ai.sql', NOW());

-- ===== 034_ai_permission.php (مهاجرت داده‌ای PHP؛ اثر آن در data.sql است) =====

INSERT INTO schema_migrations (version, applied_at) VALUES ('034_ai_permission.php', NOW());

-- ===== 035_limit_requests.sql =====
-- تأیید دومرحله‌ای (ثبت‌کننده/تأییدکننده) برای افزایش سقف اعتبار بالاتر از آستانه
ALTER TABLE credit_policies ADD COLUMN limit_approval_above BIGINT UNSIGNED NOT NULL DEFAULT 0;

CREATE TABLE limit_requests (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  customer_id BIGINT UNSIGNED NOT NULL,
  old_limit BIGINT UNSIGNED NOT NULL DEFAULT 0,
  new_limit BIGINT UNSIGNED NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'pending',
  requested_by BIGINT UNSIGNED NOT NULL,
  decided_by BIGINT UNSIGNED NULL,
  decision_note VARCHAR(250) NULL,
  created_at DATETIME NOT NULL,
  decided_at DATETIME NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_lr_company FOREIGN KEY (company_id) REFERENCES companies (id),
  CONSTRAINT fk_lr_customer FOREIGN KEY (customer_id) REFERENCES customers (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_lr_company_status ON limit_requests (company_id, status, id);
CREATE INDEX ix_lr_customer ON limit_requests (customer_id, status);

INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('credit-requests', 'تأیید سقف اعتبار', 'check', '/credit-requests', 'credit.approve', 26, 'عملیات');

INSERT INTO schema_migrations (version, applied_at) VALUES ('035_limit_requests.sql', NOW());

-- ===== 036_credit_approve_permission.php (مهاجرت داده‌ای PHP؛ اثر آن در data.sql است) =====

INSERT INTO schema_migrations (version, applied_at) VALUES ('036_credit_approve_permission.php', NOW());

-- ===== 037_ticket_portal.sql =====
-- تیکت از پرتال مشتری: منبع تیکت و نویسنده‌ی پیام (مشتری یا کارمند)
ALTER TABLE tickets ADD COLUMN source VARCHAR(10) NOT NULL DEFAULT 'staff';
ALTER TABLE ticket_messages ADD COLUMN author VARCHAR(10) NOT NULL DEFAULT 'staff';

INSERT INTO schema_migrations (version, applied_at) VALUES ('037_ticket_portal.sql', NOW());

-- ===== 038_messenger_outbox.sql =====
-- صف هشدار پیام‌رسان‌ها (بله، تلگرام، ایتا) برای کارکنان؛ متن بدون اطلاعات شخصی مشتری
CREATE TABLE messenger_outbox (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  event VARCHAR(20) NOT NULL,
  channel VARCHAR(20) NOT NULL,
  body VARCHAR(500) NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'queued',
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  last_error VARCHAR(200) NULL,
  created_at DATETIME NOT NULL,
  sent_at DATETIME NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_mo_status ON messenger_outbox (status, id);
CREATE INDEX ix_mo_company ON messenger_outbox (company_id, id);

INSERT INTO schema_migrations (version, applied_at) VALUES ('038_messenger_outbox.sql', NOW());

-- ===== 039_approvals.sql =====
-- تأیید دومرحله‌ای (ثبت‌کننده/تأییدکننده) برای مسدودسازی مشتری و تسویه‌ی فروشنده
CREATE TABLE approvals (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  kind VARCHAR(20) NOT NULL,
  target_id BIGINT UNSIGNED NOT NULL,
  amount BIGINT UNSIGNED NOT NULL DEFAULT 0,
  reason VARCHAR(500) NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'pending',
  requested_by BIGINT UNSIGNED NOT NULL,
  decided_by BIGINT UNSIGNED NULL,
  decision_note VARCHAR(250) NULL,
  created_at DATETIME NOT NULL,
  decided_at DATETIME NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_ap_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_ap_company_status ON approvals (company_id, status, id);
CREATE INDEX ix_ap_target ON approvals (kind, target_id, status);

INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('approvals', 'تأییدهای دومرحله‌ای', 'check', '/approvals', 'approvals.decide', 27, 'عملیات');

INSERT INTO schema_migrations (version, applied_at) VALUES ('039_approvals.sql', NOW());

-- ===== 040_approvals_permission.php (مهاجرت داده‌ای PHP؛ اثر آن در data.sql است) =====

INSERT INTO schema_migrations (version, applied_at) VALUES ('040_approvals_permission.php', NOW());

-- ===== 041_ticket_attachments.sql =====
-- پیوست تیکت‌ها (تصویر PNG/JPG/WebP و PDF؛ ذخیره بیرون از وب‌روت)
CREATE TABLE ticket_attachments (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  ticket_id BIGINT UNSIGNED NOT NULL,
  message_id BIGINT UNSIGNED NOT NULL,
  filename VARCHAR(64) NOT NULL,
  original VARCHAR(120) NOT NULL,
  mime VARCHAR(40) NOT NULL,
  size INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_ta_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_ta_message ON ticket_attachments (message_id);
CREATE INDEX ix_ta_ticket ON ticket_attachments (company_id, ticket_id);

INSERT INTO schema_migrations (version, applied_at) VALUES ('041_ticket_attachments.sql', NOW());

-- ===== 042_customer_documents.sql =====
-- مدارک احراز هویت/اعتبارسنجی مشتری با گردش بررسی (بارگذاری‌کننده ≠ بررسی‌کننده)
CREATE TABLE customer_documents (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  customer_id BIGINT UNSIGNED NOT NULL,
  doc_type VARCHAR(20) NOT NULL,
  filename VARCHAR(64) NOT NULL,
  original VARCHAR(120) NOT NULL,
  mime VARCHAR(40) NOT NULL,
  size INT UNSIGNED NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'pending',
  reject_reason VARCHAR(250) NULL,
  uploaded_by BIGINT UNSIGNED NOT NULL,
  reviewed_by BIGINT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_cd_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_cd_customer ON customer_documents (company_id, customer_id, doc_type, status);
CREATE INDEX ix_cd_queue ON customer_documents (company_id, status, id);

ALTER TABLE credit_policies ADD COLUMN require_docs TINYINT UNSIGNED NOT NULL DEFAULT 0;

INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('documents', 'بررسی مدارک', 'file-text', '/documents', 'documents.review', 28, 'عملیات');

INSERT INTO schema_migrations (version, applied_at) VALUES ('042_customer_documents.sql', NOW());

-- ===== 043_documents_permission.php (مهاجرت داده‌ای PHP؛ اثر آن در data.sql است) =====

INSERT INTO schema_migrations (version, applied_at) VALUES ('043_documents_permission.php', NOW());

-- ===== 044_documents_portal.sql =====
-- مدارک: منبع بارگذاری (کارمند/پرتال مشتری) و مدارک الزامی قابل‌تنظیم در سیاست اعتباری
ALTER TABLE customer_documents ADD COLUMN source VARCHAR(10) NOT NULL DEFAULT 'staff';
ALTER TABLE credit_policies ADD COLUMN required_docs VARCHAR(120) NOT NULL DEFAULT 'national_card';

INSERT INTO schema_migrations (version, applied_at) VALUES ('044_documents_portal.sql', NOW());

-- ===== 045_approvals_payload.sql =====
-- تأیید دوم: داده‌ی کمکی اجرا (مثلاً تاریخ ابطال سند)
ALTER TABLE approvals ADD COLUMN payload VARCHAR(200) NULL;

INSERT INTO schema_migrations (version, applied_at) VALUES ('045_approvals_payload.sql', NOW());

-- ===== 046_contracts.sql =====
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

INSERT INTO schema_migrations (version, applied_at) VALUES ('046_contracts.sql', NOW());

-- ===== 047_contracts_permission.php (مهاجرت داده‌ای PHP؛ اثر آن در data.sql است) =====

INSERT INTO schema_migrations (version, applied_at) VALUES ('047_contracts_permission.php', NOW());

-- ===== 048_api_webhooks.sql =====
-- توکن API (فقط‌خواندنی، هش‌شده)، وب‌هوک امضاشده و صف ارسال
CREATE TABLE api_tokens (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(80) NOT NULL,
  token_hash CHAR(64) NOT NULL,
  prefix VARCHAR(12) NOT NULL,
  scopes VARCHAR(200) NOT NULL,
  created_by BIGINT UNSIGNED NOT NULL,
  expires_at DATETIME NULL,
  revoked_at DATETIME NULL,
  last_used_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_at_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_at_hash ON api_tokens (token_hash);
CREATE INDEX ix_at_company ON api_tokens (company_id, revoked_at);

CREATE TABLE api_rate (
  token_id BIGINT UNSIGNED NOT NULL,
  bucket CHAR(12) NOT NULL,
  n INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (token_id, bucket)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE webhook_endpoints (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  url VARCHAR(300) NOT NULL,
  secret_enc TEXT NOT NULL,
  events VARCHAR(200) NOT NULL,
  is_active TINYINT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_we_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_we_company ON webhook_endpoints (company_id, is_active);

CREATE TABLE webhook_deliveries (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  endpoint_id BIGINT UNSIGNED NOT NULL,
  event VARCHAR(30) NOT NULL,
  payload TEXT NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'queued',
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  http_status SMALLINT UNSIGNED NULL,
  last_error VARCHAR(200) NULL,
  next_try_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL,
  sent_at DATETIME NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_wd_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_wd_queue ON webhook_deliveries (status, next_try_at);
CREATE INDEX ix_wd_company ON webhook_deliveries (company_id, id);

INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('api-access', 'API و وب‌هوک', 'zap', '/api-access', 'api.manage', 30, 'عملیات');

INSERT INTO schema_migrations (version, applied_at) VALUES ('048_api_webhooks.sql', NOW());

-- ===== 049_api_permission.php (مهاجرت داده‌ای PHP؛ اثر آن در data.sql است) =====

INSERT INTO schema_migrations (version, applied_at) VALUES ('049_api_permission.php', NOW());

-- ===== 050_profiles.sql =====
-- پروفایل کامل مشتری/فروشنده/کالا/شرکت (ستون‌های جدید همگی اختیاری یا با مقدار پیش‌فرض‌اند؛ داده‌ی موجود دست‌نخورده می‌ماند)
ALTER TABLE customers ADD COLUMN customer_type VARCHAR(10) NOT NULL DEFAULT 'real';
ALTER TABLE customers ADD COLUMN legal_name VARCHAR(190) NULL;
ALTER TABLE customers ADD COLUMN economic_code VARCHAR(14) NULL;
ALTER TABLE customers ADD COLUMN registration_no VARCHAR(30) NULL;
ALTER TABLE customers ADD COLUMN father_name VARCHAR(80) NULL;
ALTER TABLE customers ADD COLUMN birth_date DATE NULL;
ALTER TABLE customers ADD COLUMN gender VARCHAR(10) NULL;
ALTER TABLE customers ADD COLUMN marital VARCHAR(10) NULL;
ALTER TABLE customers ADD COLUMN education VARCHAR(20) NULL;
ALTER TABLE customers ADD COLUMN email VARCHAR(150) NULL;
ALTER TABLE customers ADD COLUMN phone VARCHAR(20) NULL;
ALTER TABLE customers ADD COLUMN province VARCHAR(40) NULL;
ALTER TABLE customers ADD COLUMN city VARCHAR(60) NULL;
ALTER TABLE customers ADD COLUMN address VARCHAR(300) NULL;
ALTER TABLE customers ADD COLUMN postal_code VARCHAR(10) NULL;
ALTER TABLE customers ADD COLUMN job_title VARCHAR(100) NULL;
ALTER TABLE customers ADD COLUMN employer VARCHAR(150) NULL;
ALTER TABLE customers ADD COLUMN employment_type VARCHAR(20) NULL;
ALTER TABLE customers ADD COLUMN monthly_income BIGINT NOT NULL DEFAULT 0;
ALTER TABLE customers ADD COLUMN bank_name VARCHAR(60) NULL;
ALTER TABLE customers ADD COLUMN iban VARCHAR(26) NULL;
ALTER TABLE customers ADD COLUMN emergency_name VARCHAR(100) NULL;
ALTER TABLE customers ADD COLUMN emergency_mobile VARCHAR(11) NULL;
ALTER TABLE customers ADD COLUMN emergency_relation VARCHAR(40) NULL;
ALTER TABLE customers ADD COLUMN updated_at DATETIME NULL;
ALTER TABLE customers ADD COLUMN updated_by BIGINT UNSIGNED NULL;
ALTER TABLE merchants ADD COLUMN legal_name VARCHAR(190) NULL;
ALTER TABLE merchants ADD COLUMN economic_code VARCHAR(14) NULL;
ALTER TABLE merchants ADD COLUMN owner_national_code VARCHAR(10) NULL;
ALTER TABLE merchants ADD COLUMN phone VARCHAR(20) NULL;
ALTER TABLE merchants ADD COLUMN email VARCHAR(150) NULL;
ALTER TABLE merchants ADD COLUMN website VARCHAR(190) NULL;
ALTER TABLE merchants ADD COLUMN province VARCHAR(40) NULL;
ALTER TABLE merchants ADD COLUMN postal_code VARCHAR(10) NULL;
ALTER TABLE merchants ADD COLUMN bank_name VARCHAR(60) NULL;
ALTER TABLE merchants ADD COLUMN iban VARCHAR(26) NULL;
ALTER TABLE merchants ADD COLUMN settlement_days INT NOT NULL DEFAULT 0;
ALTER TABLE merchants ADD COLUMN updated_at DATETIME NULL;
ALTER TABLE products ADD COLUMN brand VARCHAR(80) NULL;
ALTER TABLE products ADD COLUMN description VARCHAR(1000) NULL;
ALTER TABLE products ADD COLUMN specs VARCHAR(1000) NULL;
ALTER TABLE products ADD COLUMN warranty_months INT NOT NULL DEFAULT 0;
ALTER TABLE products ADD COLUMN low_stock_threshold INT NOT NULL DEFAULT 0;
ALTER TABLE products ADD COLUMN updated_at DATETIME NULL;
ALTER TABLE companies ADD COLUMN legal_name VARCHAR(190) NULL;
ALTER TABLE companies ADD COLUMN economic_code VARCHAR(14) NULL;
ALTER TABLE companies ADD COLUMN phone VARCHAR(20) NULL;
ALTER TABLE companies ADD COLUMN email VARCHAR(150) NULL;
ALTER TABLE companies ADD COLUMN address VARCHAR(300) NULL;
ALTER TABLE companies ADD COLUMN website VARCHAR(190) NULL;
CREATE INDEX ix_customers_city ON customers (company_id, province, city);
CREATE INDEX ix_customers_type ON customers (company_id, customer_type);

INSERT INTO schema_migrations (version, applied_at) VALUES ('050_profiles.sql', NOW());

-- ===== 051_journal_book.sql =====
-- دفتر روزنامه: گزارش زمانی همه‌ی اسناد قطعی (بدون جدول جدید؛ فقط ورودی منو)
INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('journal-book', 'دفتر روزنامه', 'file-text', '/journal-book', 'accounting.view', 63, 'مالی');

INSERT INTO schema_migrations (version, applied_at) VALUES ('051_journal_book.sql', NOW());

-- ===== 052_doc_templates.sql =====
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

INSERT INTO schema_migrations (version, applied_at) VALUES ('052_doc_templates.sql', NOW());

-- ===== 053_treasury.sql =====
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

INSERT INTO schema_migrations (version, applied_at) VALUES ('053_treasury.sql', NOW());

-- ===== 054_budget.sql =====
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

INSERT INTO schema_migrations (version, applied_at) VALUES ('054_budget.sql', NOW());

-- ===== 055_fixed_assets.sql =====
-- دارایی ثابت: ثبت دارایی، استهلاک ماهانه‌ی خط‌مستقیم با سند خودکار، و واگذاری
CREATE TABLE fixed_assets (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  code VARCHAR(30) NOT NULL,
  name VARCHAR(150) NOT NULL,
  acquire_date DATE NOT NULL,
  cost BIGINT UNSIGNED NOT NULL,
  salvage BIGINT UNSIGNED NOT NULL DEFAULT 0,
  life_months INT NOT NULL,
  asset_account_id BIGINT UNSIGNED NOT NULL,
  accum_account_id BIGINT UNSIGNED NOT NULL,
  expense_account_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'active',
  disposed_at DATE NULL,
  dispose_entry_id BIGINT UNSIGNED NULL,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_fa_company FOREIGN KEY (company_id) REFERENCES companies (id),
  CONSTRAINT fk_fa_asset FOREIGN KEY (asset_account_id) REFERENCES accounts (id),
  CONSTRAINT fk_fa_accum FOREIGN KEY (accum_account_id) REFERENCES accounts (id),
  CONSTRAINT fk_fa_exp FOREIGN KEY (expense_account_id) REFERENCES accounts (id),
  CONSTRAINT fk_fa_user FOREIGN KEY (created_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_fa_code ON fixed_assets (company_id, code);

CREATE TABLE asset_depreciations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  asset_id BIGINT UNSIGNED NOT NULL,
  period INT NOT NULL,
  amount BIGINT UNSIGNED NOT NULL,
  entry_id BIGINT UNSIGNED NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_ad_company FOREIGN KEY (company_id) REFERENCES companies (id),
  CONSTRAINT fk_ad_asset FOREIGN KEY (asset_id) REFERENCES fixed_assets (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_ad_period ON asset_depreciations (asset_id, period);

INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('fixed-assets', 'دارایی ثابت', 'box', '/fixed-assets', 'accounting.view', 69, 'مالی');

INSERT INTO schema_migrations (version, applied_at) VALUES ('055_fixed_assets.sql', NOW());

-- ===== 056_vat.sql =====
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

INSERT INTO schema_migrations (version, applied_at) VALUES ('056_vat.sql', NOW());

-- ===== 057_accounting_lock.sql =====
-- قفل دوره‌ی حسابداری: ثبت/قطعی‌سازی سند با تاریخ تا «تاریخ قفل» ممنوع می‌شود
CREATE TABLE accounting_locks (
  company_id BIGINT UNSIGNED NOT NULL,
  locked_until DATE NOT NULL,
  note VARCHAR(200) NULL,
  updated_by BIGINT UNSIGNED NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (company_id),
  CONSTRAINT fk_alock_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO schema_migrations (version, applied_at) VALUES ('057_accounting_lock.sql', NOW());

-- ===== 058_aging_menu.sql =====
-- گزارش سن مطالبات/بدهی‌ها
INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('aging', 'سن مطالبات و بدهی‌ها', 'calendar', '/aging', 'accounting.view', 71, 'مالی');

INSERT INTO schema_migrations (version, applied_at) VALUES ('058_aging_menu.sql', NOW());

-- ===== 059_customer_hub.sql =====
-- ۳۶۰ درجه‌ی مشتری: کد مشتری، نماینده/بازاریاب، معرف‌ها، حساب‌های بانکی چندگانه، تخفیف جریمه‌ی اقساط
CREATE TABLE agents (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  mobile VARCHAR(11) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_agents_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_agents_company ON agents (company_id, is_active);

ALTER TABLE customers ADD COLUMN customer_code VARCHAR(30) NULL;
ALTER TABLE customers ADD COLUMN agent_id BIGINT UNSIGNED NULL;
ALTER TABLE customers ADD COLUMN referrer1_name VARCHAR(120) NULL;
ALTER TABLE customers ADD COLUMN referrer1_phone VARCHAR(20) NULL;
ALTER TABLE customers ADD COLUMN referrer2_name VARCHAR(120) NULL;
ALTER TABLE customers ADD COLUMN referrer2_phone VARCHAR(20) NULL;
CREATE INDEX ix_customers_agent ON customers (company_id, agent_id);
CREATE INDEX ix_customers_code ON customers (company_id, customer_code);

CREATE TABLE customer_accounts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  customer_id BIGINT UNSIGNED NOT NULL,
  bank_name VARCHAR(60) NOT NULL,
  account_no VARCHAR(30) NULL,
  iban VARCHAR(26) NULL,
  holder_name VARCHAR(120) NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_ca_company FOREIGN KEY (company_id) REFERENCES companies (id),
  CONSTRAINT fk_ca_customer FOREIGN KEY (customer_id) REFERENCES customers (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_ca_customer ON customer_accounts (customer_id);

ALTER TABLE installments ADD COLUMN fee_discount BIGINT UNSIGNED NOT NULL DEFAULT 0;

INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('agents', 'نمایندگان و بازاریابان', 'users', '/agents', 'customers.manage', 21, 'عملیات');

INSERT INTO schema_migrations (version, applied_at) VALUES ('059_customer_hub.sql', NOW());

-- ===== 060_staff_otp.sql =====
-- ورود با کد پیامکی و بازیابی رمز برای کاربران پنل (کد فقط به‌صورت HMAC ذخیره می‌شود)
CREATE TABLE user_otps (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  purpose VARCHAR(10) NOT NULL,
  code_hash VARCHAR(64) NOT NULL,
  attempts INT NOT NULL DEFAULT 0,
  used TINYINT(1) NOT NULL DEFAULT 0,
  expires_at DATETIME NOT NULL,
  ip VARCHAR(45) NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_uotp_user FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_uotp_user ON user_otps (user_id, purpose, created_at);

INSERT INTO schema_migrations (version, applied_at) VALUES ('060_staff_otp.sql', NOW());

-- ===== 061_portal_password.sql =====
-- رمز ثابت اختیاری برای ورود مشتریان به پرتال (ورود با کد پیامکی همچنان فعال است)
ALTER TABLE customers ADD COLUMN portal_password_hash VARCHAR(255) NULL;

INSERT INTO schema_migrations (version, applied_at) VALUES ('061_portal_password.sql', NOW());

-- ===== 062_wallet_withdraw.php =====
ALTER TABLE wallet_transactions MODIFY COLUMN type VARCHAR(20) NOT NULL;

INSERT INTO schema_migrations (version, applied_at) VALUES ('062_wallet_withdraw.php', NOW());

-- ===== 063_wallet_lock.sql =====
ALTER TABLE customers ADD COLUMN wallet_locked TINYINT(1) NOT NULL DEFAULT 0;

INSERT INTO schema_migrations (version, applied_at) VALUES ('063_wallet_lock.sql', NOW());

-- ===== 064_loan_cancel.php =====
ALTER TABLE loans MODIFY COLUMN status VARCHAR(20) NOT NULL DEFAULT 'pending';

INSERT INTO schema_migrations (version, applied_at) VALUES ('064_loan_cancel.php', NOW());

-- ===== 065_wallet_perms.php (مهاجرت داده‌ای PHP؛ اثر آن در data.sql است) =====

INSERT INTO schema_migrations (version, applied_at) VALUES ('065_wallet_perms.php', NOW());

-- ===== 066_plan_terms.sql =====
ALTER TABLE loan_plans ADD COLUMN interest_method VARCHAR(10) NOT NULL DEFAULT 'monthly';
ALTER TABLE loan_plans ADD COLUMN early_daily_percent DECIMAL(5,2) NOT NULL DEFAULT 0;
ALTER TABLE loan_plans ADD COLUMN min_gap_days INT NOT NULL DEFAULT 0;
ALTER TABLE loan_plans ADD COLUMN life_insurance_percent DECIMAL(5,2) NOT NULL DEFAULT 0;
ALTER TABLE loan_plans ADD COLUMN months_mode VARCHAR(10) NOT NULL DEFAULT 'fixed';
ALTER TABLE loan_plans ADD COLUMN months_max INT NOT NULL DEFAULT 0;
ALTER TABLE loan_plans ADD COLUMN months_list VARCHAR(100) NOT NULL DEFAULT '';
ALTER TABLE loan_plans ADD COLUMN required_docs TEXT NULL;
ALTER TABLE loan_plans ADD COLUMN agent_docs TEXT NULL;
ALTER TABLE loan_plans ADD COLUMN counterparty_share_percent DECIMAL(5,2) NOT NULL DEFAULT 0;
ALTER TABLE loan_plans ADD COLUMN applicant_min_income BIGINT UNSIGNED NOT NULL DEFAULT 0;
ALTER TABLE loan_plans ADD COLUMN applicant_notes TEXT NULL;
ALTER TABLE loan_plans ADD COLUMN remind_sms TINYINT(1) NOT NULL DEFAULT 1;
ALTER TABLE loan_plans ADD COLUMN show_overdue TINYINT(1) NOT NULL DEFAULT 1;

INSERT INTO schema_migrations (version, applied_at) VALUES ('066_plan_terms.sql', NOW());

-- ===== 067_loan_terms_snapshot.sql =====
ALTER TABLE loans ADD COLUMN min_gap_days INT NOT NULL DEFAULT 0;
ALTER TABLE loans ADD COLUMN insurance_amount BIGINT UNSIGNED NOT NULL DEFAULT 0;

INSERT INTO schema_migrations (version, applied_at) VALUES ('067_loan_terms_snapshot.sql', NOW());

-- ===== 069_email_outbox.sql =====
-- صف و لاگ ایمیل‌های ارسالی (اطلاع‌رسانی/دستی)؛ برای OTP و رمز عبور استفاده نمی‌شود
CREATE TABLE email_outbox (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  to_addr VARCHAR(190) NOT NULL,
  subject VARCHAR(300) NOT NULL,
  body TEXT NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'queued',
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  error VARCHAR(200) NULL,
  related_type VARCHAR(30) NULL,
  related_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  sent_at DATETIME NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_eo_company ON email_outbox (company_id, id);
CREATE INDEX ix_eo_status ON email_outbox (status, id);

INSERT INTO schema_migrations (version, applied_at) VALUES ('069_email_outbox.sql', NOW());

-- ===== 070_voice.sql =====
-- تلفن و پاسخگوی صوتی هوشمند: تماس‌ها، نوبت‌های گفتگو و شمارنده‌ی نرخ‌محدودی وب‌هوک
CREATE TABLE voice_calls (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  provider_call_id VARCHAR(100) NOT NULL,
  caller_number VARCHAR(20) NOT NULL DEFAULT '',
  customer_id BIGINT UNSIGNED NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'ringing',
  verified TINYINT(1) NOT NULL DEFAULT 0,
  verify_fails TINYINT UNSIGNED NOT NULL DEFAULT 0,
  mode VARCHAR(10) NOT NULL DEFAULT 'auto',
  started_at DATETIME NOT NULL,
  ended_at DATETIME NULL,
  duration_sec INT UNSIGNED NOT NULL DEFAULT 0,
  summary VARCHAR(1000) NULL,
  intent VARCHAR(30) NULL,
  recording_path VARCHAR(255) NULL,
  recording_consent TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_vc_company_call ON voice_calls (company_id, provider_call_id);
CREATE INDEX ix_vc_company_started ON voice_calls (company_id, started_at);
CREATE INDEX ix_vc_company_status ON voice_calls (company_id, status);
CREATE INDEX ix_vc_company_caller ON voice_calls (company_id, caller_number);
CREATE INDEX ix_vc_customer ON voice_calls (customer_id);

CREATE TABLE voice_turns (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  call_id BIGINT UNSIGNED NOT NULL,
  company_id BIGINT UNSIGNED NOT NULL,
  seq INT UNSIGNED NOT NULL,
  role VARCHAR(10) NOT NULL,
  text TEXT NOT NULL,
  audio_path VARCHAR(255) NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_vt_call_seq ON voice_turns (call_id, seq);
CREATE INDEX ix_vt_company ON voice_turns (company_id, id);

CREATE TABLE voice_hits (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  bucket VARCHAR(80) NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_vh_bucket ON voice_hits (bucket, created_at);

INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('voice-calls', 'گزارش تماس‌ها', 'phone', '/voice-calls', 'sms.manage', 31, 'عملیات');

INSERT INTO schema_migrations (version, applied_at) VALUES ('070_voice.sql', NOW());

-- ===== 071_system_updates.sql =====
-- بسته‌های به‌روزرسانی نصب‌شده از پنل مدیریت (لاگ کامل، پشتیبان فایل‌ها و وضعیت)
CREATE TABLE system_updates (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(80) NOT NULL,
  version VARCHAR(30) NOT NULL,
  description VARCHAR(500) NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'running',
  files_count INT UNSIGNED NOT NULL DEFAULT 0,
  migrations TEXT NULL,
  package_sha256 CHAR(64) NOT NULL,
  signed TINYINT(1) NOT NULL DEFAULT 0,
  log MEDIUMTEXT NULL,
  uploaded_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  finished_at DATETIME NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_su_created ON system_updates (created_at);
INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('updates', 'به‌روزرسانی سامانه', 'upload', '/updates', 'system.update', 90, 'تنظیمات');
UPDATE menu_items SET title = 'تنظیمات ارتباطات' WHERE menu_key = 'integrations';

INSERT INTO schema_migrations (version, applied_at) VALUES ('071_system_updates.sql', NOW());

-- ===== 072_system_update_perm.php (مهاجرت داده‌ای PHP؛ اثر آن در data.sql است) =====

INSERT INTO schema_migrations (version, applied_at) VALUES ('072_system_update_perm.php', NOW());

-- ===== 073_softphone_menu.sql =====
INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('softphone', 'تلفن نرم‌افزاری', 'phone', '/softphone', 'softphone.use', 32, 'عملیات');

INSERT INTO schema_migrations (version, applied_at) VALUES ('073_softphone_menu.sql', NOW());

-- ===== 074_softphone_perm.php (مهاجرت داده‌ای PHP؛ اثر آن در data.sql است) =====

INSERT INTO schema_migrations (version, applied_at) VALUES ('074_softphone_perm.php', NOW());

-- ===== 075_callbacks.sql =====
-- صف پیگیری تماس (Call-back): تماس‌های نیازمند پیگیری با مسئول، موعد و نتیجه
CREATE TABLE callbacks (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  call_id BIGINT UNSIGNED NULL,
  customer_id BIGINT UNSIGNED NULL,
  phone VARCHAR(20) NOT NULL DEFAULT '',
  reason VARCHAR(500) NOT NULL,
  assignee_id BIGINT UNSIGNED NULL,
  due_at DATETIME NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'open',
  result VARCHAR(500) NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  done_at DATETIME NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_cb_company_status_due ON callbacks (company_id, status, due_at);
CREATE INDEX ix_cb_assignee ON callbacks (assignee_id);
CREATE INDEX ix_cb_call ON callbacks (call_id);
INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('callbacks', 'صف پیگیری تماس', 'phone', '/callbacks', 'sms.manage', 33, 'عملیات');

INSERT INTO schema_migrations (version, applied_at) VALUES ('075_callbacks.sql', NOW());

-- ===== 076_campaigns.sql =====
-- کمپین پیامک گروهی: مخاطب از فیلتر مشخص (معوق، سررسید نزدیک، وام فعال) و ارسال از صف پیامک موجود
CREATE TABLE sms_campaigns (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  audience VARCHAR(12) NOT NULL,
  body VARCHAR(400) NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'draft',
  total INT UNSIGNED NOT NULL DEFAULT 0,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  queued_at DATETIME NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_smsc_company ON sms_campaigns (company_id, created_at);
INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('campaigns', 'کمپین پیامک', 'mail', '/campaigns', 'sms.manage', 34, 'عملیات');

INSERT INTO schema_migrations (version, applied_at) VALUES ('076_campaigns.sql', NOW());

-- ===== 077_csat.sql =====
-- نظرسنجی رضایت (CSAT) پس از بسته‌شدن تیکت: پیوند یک‌بارمصرف با توکن تصادفی
CREATE TABLE csat_surveys (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  ticket_id BIGINT UNSIGNED NOT NULL,
  customer_id BIGINT UNSIGNED NULL,
  token CHAR(40) NOT NULL,
  score TINYINT UNSIGNED NULL,
  comment VARCHAR(500) NULL,
  created_at DATETIME NOT NULL,
  expires_at DATETIME NOT NULL,
  answered_at DATETIME NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_csat_token ON csat_surveys (token);
CREATE UNIQUE INDEX ux_csat_ticket ON csat_surveys (company_id, ticket_id);
CREATE INDEX ix_csat_company ON csat_surveys (company_id, answered_at);
INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('csat', 'رضایت مشتریان', 'star', '/csat-report', 'sms.manage', 35, 'عملیات');

INSERT INTO schema_migrations (version, applied_at) VALUES ('077_csat.sql', NOW());

-- ===== 078_pbx_calls.sql =====
-- رویدادهای تماس دریافتی از مرکز تلفن ابری (نواتل/متاما) و پیگیری خودکار تماس بی‌پاسخ
CREATE TABLE pbx_calls (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  call_id VARCHAR(80) NOT NULL,
  direction VARCHAR(8) NOT NULL DEFAULT '',
  source VARCHAR(20) NOT NULL DEFAULT '',
  destination VARCHAR(20) NOT NULL DEFAULT '',
  state VARCHAR(12) NOT NULL DEFAULT '',
  last_event VARCHAR(10) NOT NULL DEFAULT '',
  duration INT UNSIGNED NOT NULL DEFAULT 0,
  rec_file VARCHAR(200) NULL,
  event_time DATETIME NULL,
  callback_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_pbx_call ON pbx_calls (company_id, call_id);
CREATE INDEX ix_pbx_company_time ON pbx_calls (company_id, event_time);
INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('pbx-calls', 'تماس‌های مرکز تلفن', 'phone', '/pbx-calls', 'sms.manage', 36, 'عملیات');

INSERT INTO schema_migrations (version, applied_at) VALUES ('078_pbx_calls.sql', NOW());

-- ===== 079_csat_voice.sql =====
-- نظرسنجی رضایت برای تماس تلفنی: voice_call_id (۰ = نظرسنجی تیکت) و یکتایی روی (شرکت، تیکت، تماس)
ALTER TABLE csat_surveys ADD COLUMN voice_call_id BIGINT UNSIGNED NOT NULL DEFAULT 0;
DROP INDEX ux_csat_ticket ON csat_surveys;
CREATE UNIQUE INDEX ux_csat_target ON csat_surveys (company_id, ticket_id, voice_call_id);

INSERT INTO schema_migrations (version, applied_at) VALUES ('079_csat_voice.sql', NOW());

-- ===== 080_golive_menu.sql =====
INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('go-live', 'چک‌لیست راه‌اندازی', 'shield', '/go-live', 'integrations.manage', 24, 'عملیات');

INSERT INTO schema_migrations (version, applied_at) VALUES ('080_golive_menu.sql', NOW());

-- ===== 081_legal_cases.sql =====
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

INSERT INTO schema_migrations (version, applied_at) VALUES ('081_legal_cases.sql', NOW());

-- ===== 082_builders.sql =====
-- فرم‌ساز، صفحه‌ساز و قالب‌ساز
CREATE TABLE builder_forms (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  slug VARCHAR(60) NOT NULL,
  title VARCHAR(150) NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'draft',
  schema_json MEDIUMTEXT NOT NULL,
  settings_json TEXT NOT NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_bform_slug ON builder_forms (slug);
CREATE INDEX ix_bform_company ON builder_forms (company_id, status);
CREATE TABLE builder_submissions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  form_id BIGINT UNSIGNED NOT NULL,
  data_json MEDIUMTEXT NOT NULL,
  ip_hash CHAR(32) NOT NULL,
  callback_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_bsub_form ON builder_submissions (company_id, form_id, id);
CREATE INDEX ix_bsub_ip ON builder_submissions (form_id, ip_hash, created_at);
CREATE TABLE builder_pages (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  slug VARCHAR(60) NOT NULL,
  title VARCHAR(150) NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'draft',
  description VARCHAR(300) NULL,
  blocks_json MEDIUMTEXT NOT NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_bpage_slug ON builder_pages (slug);
CREATE INDEX ix_bpage_company ON builder_pages (company_id, status);
CREATE TABLE builder_templates (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  kind VARCHAR(6) NOT NULL,
  name VARCHAR(120) NOT NULL,
  payload_json MEDIUMTEXT NOT NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_btpl_company ON builder_templates (company_id, kind);
INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('builder-forms', 'فرم‌ساز', 'clipboard', '/forms', 'builder.manage', 60, 'تنظیمات');
INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('builder-pages', 'صفحه‌ساز', 'columns', '/pages', 'builder.manage', 61, 'تنظیمات');
INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('builder-templates', 'قالب‌ساز', 'note', '/builder-templates', 'builder.manage', 62, 'تنظیمات');

INSERT INTO schema_migrations (version, applied_at) VALUES ('082_builders.sql', NOW());

-- ===== 083_builder_perm.php (مهاجرت داده‌ای PHP؛ اثر آن در data.sql است) =====

INSERT INTO schema_migrations (version, applied_at) VALUES ('083_builder_perm.php', NOW());

-- ===== 084_sms_core.sql =====
-- هسته‌ی پیامک: پیام‌ها، تلاش‌ها و رویدادهای تحویل
CREATE TABLE sms_messages (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  request_id VARCHAR(80) NOT NULL,
  msg_type VARCHAR(20) NOT NULL DEFAULT 'notify',
  recipient VARCHAR(20) NOT NULL,
  body VARCHAR(600) NOT NULL,
  template VARCHAR(60) NULL,
  provider VARCHAR(30) NOT NULL DEFAULT '',
  sender VARCHAR(30) NULL,
  provider_msg_id VARCHAR(80) NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'queued',
  delivery_status VARCHAR(12) NULL,
  attempts INT NOT NULL DEFAULT 0,
  error_code VARCHAR(30) NULL,
  error_text VARCHAR(250) NULL,
  notification_id BIGINT UNSIGNED NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  submitted_at DATETIME NULL,
  accepted_at DATETIME NULL,
  delivered_at DATETIME NULL,
  failed_at DATETIME NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_sms_req ON sms_messages (company_id, request_id);
CREATE INDEX ix_sms_company ON sms_messages (company_id, status, created_at);
CREATE INDEX ix_sms_rcpt ON sms_messages (company_id, recipient);
CREATE TABLE sms_message_attempts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  message_id BIGINT UNSIGNED NOT NULL,
  provider VARCHAR(30) NOT NULL,
  mode VARCHAR(10) NOT NULL DEFAULT 'text',
  ok TINYINT(1) NOT NULL DEFAULT 0,
  outcome VARCHAR(12) NOT NULL,
  error_text VARCHAR(250) NULL,
  latency_ms INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_sms_att_msg ON sms_message_attempts (message_id);
CREATE TABLE sms_delivery_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  message_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(12) NOT NULL,
  detail VARCHAR(250) NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_sms_ev_msg ON sms_delivery_events (message_id, id);

INSERT INTO schema_migrations (version, applied_at) VALUES ('084_sms_core.sql', NOW());

-- ===== 085_sms_webhook.sql =====
-- گزارش تحویل پیامک (وب‌هوک سرویس‌دهنده)
CREATE TABLE sms_webhook_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  provider VARCHAR(30) NOT NULL,
  payload_hash CHAR(64) NOT NULL,
  provider_msg_id VARCHAR(80) NULL,
  raw_status VARCHAR(40) NULL,
  mapped_status VARCHAR(12) NULL,
  message_id BIGINT UNSIGNED NULL,
  result VARCHAR(20) NOT NULL,
  ip VARCHAR(45) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_sms_wh_hash ON sms_webhook_events (company_id, payload_hash);
CREATE INDEX ix_sms_wh_company ON sms_webhook_events (company_id, id);

INSERT INTO schema_migrations (version, applied_at) VALUES ('085_sms_webhook.sql', NOW());

-- ===== 086_sms_accounts.sql =====
-- چند حساب پیامک و failover امن
CREATE TABLE sms_provider_accounts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  provider VARCHAR(30) NOT NULL,
  label VARCHAR(80) NOT NULL,
  priority INT NOT NULL DEFAULT 10,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  allow_otp TINYINT(1) NOT NULL DEFAULT 1,
  settings_enc TEXT NOT NULL,
  last_ok_at DATETIME NULL,
  last_error VARCHAR(250) NULL,
  last_error_at DATETIME NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_sms_acc_company ON sms_provider_accounts (company_id, is_active, priority);
ALTER TABLE sms_messages ADD COLUMN account_id BIGINT UNSIGNED NULL;
ALTER TABLE sms_messages ADD COLUMN failover_from VARCHAR(60) NULL;
ALTER TABLE sms_message_attempts ADD COLUMN account_id BIGINT UNSIGNED NULL;

INSERT INTO schema_migrations (version, applied_at) VALUES ('086_sms_accounts.sql', NOW());

-- ===== 088_sms_schedule.sql =====
-- ارسال زمان‌بندی‌شده، ساعت سکوت و فهرست انصراف پیامک
ALTER TABLE notifications ADD COLUMN scheduled_at DATETIME NULL;
CREATE INDEX ix_notif_sched ON notifications (company_id, status, scheduled_at);
ALTER TABLE sms_campaigns ADD COLUMN scheduled_at DATETIME NULL;
CREATE TABLE sms_optouts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  mobile VARCHAR(11) NOT NULL,
  reason VARCHAR(120) NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_sms_optout ON sms_optouts (company_id, mobile);

INSERT INTO schema_migrations (version, applied_at) VALUES ('088_sms_schedule.sql', NOW());

-- ===== 089_sms_templates_custom.sql =====
-- قالب پیامک سفارشی: عنوان و نشانه‌ی سفارشی بودن (قالب‌های سیستمی بدون تغییر می‌مانند)
ALTER TABLE sms_templates ADD COLUMN title VARCHAR(80) NULL;
ALTER TABLE sms_templates ADD COLUMN is_custom TINYINT(1) NOT NULL DEFAULT 0;

INSERT INTO schema_migrations (version, applied_at) VALUES ('089_sms_templates_custom.sql', NOW());

-- ===== 090_menu_channels.sql =====
-- صفحه‌ی اختصاصی درگاه‌های پرداخت و پیام‌رسان‌ها در منوی مدیریت
INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('payment-gateways', 'درگاه‌های پرداخت', 'wallet', '/payment-gateways', 'integrations.manage', 31, 'عملیات');
INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('messengers', 'پیام‌رسان‌ها', 'zap', '/messengers', 'integrations.manage', 32, 'عملیات');

INSERT INTO schema_migrations (version, applied_at) VALUES ('090_menu_channels.sql', NOW());

-- ===== 091_sms_templates_provider.sql =====
-- قالب پیامک: سامانه‌ی پیامک، کد الگو (پترن) و نگاشت متغیرهای الگو به متغیرهای سیستم
ALTER TABLE sms_templates ADD COLUMN provider VARCHAR(20) NULL;
ALTER TABLE sms_templates ADD COLUMN pattern_code VARCHAR(60) NULL;
ALTER TABLE sms_templates ADD COLUMN var_map VARCHAR(600) NULL;

INSERT INTO schema_migrations (version, applied_at) VALUES ('091_sms_templates_provider.sql', NOW());

-- ===== 092_gateway_accounts.sql =====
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

INSERT INTO schema_migrations (version, applied_at) VALUES ('092_gateway_accounts.sql', NOW());

-- ===== 093_campaign_template.sql =====
-- کمپین: قالب انتخاب‌شده (برای ارسال با کد الگو/پترن در صورت هم‌سامانه بودن)
ALTER TABLE sms_campaigns ADD COLUMN template_code VARCHAR(30) NULL;

INSERT INTO schema_migrations (version, applied_at) VALUES ('093_campaign_template.sql', NOW());

-- ===== 094_sms_variables.sql =====
-- متغیرهای دلخواه قالب پیامک: نام انگلیسی + عنوان فارسی + مقدار ثابت (مثلاً سایت، شماره پشتیبانی دوم)
CREATE TABLE sms_variables (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  var_key VARCHAR(20) NOT NULL,
  label VARCHAR(40) NOT NULL,
  value VARCHAR(120) NOT NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_smsv_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_smsv_key ON sms_variables (company_id, var_key);

INSERT INTO schema_migrations (version, applied_at) VALUES ('094_sms_variables.sql', NOW());

SET FOREIGN_KEY_CHECKS = 1;
