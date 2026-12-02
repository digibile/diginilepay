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
