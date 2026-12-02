-- تنظیمات یکپارچه‌سازی (پیامک و درگاه پرداخت) به‌ازای هر شرکت؛ مقدارهای محرمانه رمزنگاری‌شده ذخیره می‌شوند
CREATE TABLE integration_settings (
  company_id BIGINT UNSIGNED NOT NULL,
  skey VARCHAR(40) NOT NULL,
  svalue TEXT NOT NULL,
  is_secret TINYINT(1) NOT NULL DEFAULT 0,
  updated_by BIGINT UNSIGNED NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (company_id, skey),
  CONSTRAINT fk_intset_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('integrations', 'پیامک و درگاه‌ها', 'zap', '/integrations', 'integrations.manage', 23, 'عملیات');
