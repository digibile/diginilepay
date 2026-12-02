-- قالب پیامک ویرایش‌پذیر به‌ازای هر شرکت؛ نبود ردیف یعنی قالب پیش‌فرض سیستم
CREATE TABLE sms_templates (
  company_id BIGINT UNSIGNED NOT NULL,
  code VARCHAR(30) NOT NULL,
  body VARCHAR(400) NOT NULL,
  updated_by BIGINT UNSIGNED NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (company_id, code),
  CONSTRAINT fk_smst_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('sms-templates', 'قالب‌های پیامک', 'mail', '/sms-templates', 'sms.manage', 24, 'عملیات');
