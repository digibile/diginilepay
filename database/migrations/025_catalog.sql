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
