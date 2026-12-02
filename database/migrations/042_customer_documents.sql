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
