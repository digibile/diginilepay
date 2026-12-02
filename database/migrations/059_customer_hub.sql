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
