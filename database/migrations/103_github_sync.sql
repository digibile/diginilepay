-- تنظیمات امن و تاریخچه همگام‌سازی خروجی سرور به GitHub
CREATE TABLE IF NOT EXISTS system_github_sync (
  id TINYINT UNSIGNED NOT NULL,
  repository VARCHAR(120) NOT NULL,
  branch_name VARCHAR(120) NOT NULL DEFAULT 'main',
  token_enc MEDIUMTEXT NULL,
  enabled TINYINT(1) NOT NULL DEFAULT 0,
  updated_by BIGINT UNSIGNED NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS system_github_sync_runs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  repository VARCHAR(120) NOT NULL,
  branch_name VARCHAR(120) NOT NULL,
  status VARCHAR(16) NOT NULL,
  files_count INT UNSIGNED NOT NULL DEFAULT 0,
  commit_sha CHAR(40) NULL,
  summary VARCHAR(500) NULL,
  actor_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY ix_github_sync_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section)
VALUES ('github_sync', 'همگام‌سازی سرور و GitHub', 'github', '/github-sync', 'system.update', 91, 'تنظیمات')
ON DUPLICATE KEY UPDATE title = VALUES(title), url = VALUES(url), permission = VALUES(permission), is_active = 1;
