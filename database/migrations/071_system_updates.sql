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
