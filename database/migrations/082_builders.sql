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
