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
