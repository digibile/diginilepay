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
