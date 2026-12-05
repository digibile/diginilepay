-- اسلایدر صفحه‌ی اصلی، چک‌لیست‌های داینامیک و منوهای تازه (قراردادها، اسلایدر، چک‌لیست، هوش مصنوعی)
CREATE TABLE home_slides (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(120) NOT NULL,
  subtitle VARCHAR(300) NULL,
  button_text VARCHAR(40) NULL,
  button_url VARCHAR(200) NULL,
  theme VARCHAR(12) NOT NULL DEFAULT 'indigo',
  sort_order INT NOT NULL DEFAULT 100,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_hs_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_hs_company ON home_slides (company_id, is_active, sort_order);

CREATE TABLE checklists (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(100) NOT NULL,
  scope VARCHAR(12) NOT NULL DEFAULT 'general',
  items_json TEXT NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_cl_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_cl_company ON checklists (company_id, scope, is_active);

CREATE TABLE checklist_progress (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  checklist_id BIGINT UNSIGNED NOT NULL,
  ref_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
  item_key VARCHAR(12) NOT NULL,
  done_by BIGINT UNSIGNED NULL,
  done_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_clp_checklist FOREIGN KEY (checklist_id) REFERENCES checklists (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_clp ON checklist_progress (checklist_id, ref_id, item_key);

INSERT IGNORE INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('home-slides', 'اسلایدر صفحه‌ی اصلی', 'columns', '/home-slides', 'site.manage', 59, 'تنظیمات');
INSERT IGNORE INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('checklists', 'چک‌لیست‌ها', 'check', '/checklists', 'integrations.manage', 25, 'عملیات');
INSERT IGNORE INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('ai-hub', 'نصب هوش مصنوعی', 'zap', '/ai-providers', 'integrations.manage', 26, 'تنظیمات');
