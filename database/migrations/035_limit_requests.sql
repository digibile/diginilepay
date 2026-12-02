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
