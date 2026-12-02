-- دارایی ثابت: ثبت دارایی، استهلاک ماهانه‌ی خط‌مستقیم با سند خودکار، و واگذاری
CREATE TABLE fixed_assets (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  code VARCHAR(30) NOT NULL,
  name VARCHAR(150) NOT NULL,
  acquire_date DATE NOT NULL,
  cost BIGINT UNSIGNED NOT NULL,
  salvage BIGINT UNSIGNED NOT NULL DEFAULT 0,
  life_months INT NOT NULL,
  asset_account_id BIGINT UNSIGNED NOT NULL,
  accum_account_id BIGINT UNSIGNED NOT NULL,
  expense_account_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'active',
  disposed_at DATE NULL,
  dispose_entry_id BIGINT UNSIGNED NULL,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_fa_company FOREIGN KEY (company_id) REFERENCES companies (id),
  CONSTRAINT fk_fa_asset FOREIGN KEY (asset_account_id) REFERENCES accounts (id),
  CONSTRAINT fk_fa_accum FOREIGN KEY (accum_account_id) REFERENCES accounts (id),
  CONSTRAINT fk_fa_exp FOREIGN KEY (expense_account_id) REFERENCES accounts (id),
  CONSTRAINT fk_fa_user FOREIGN KEY (created_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_fa_code ON fixed_assets (company_id, code);

CREATE TABLE asset_depreciations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  asset_id BIGINT UNSIGNED NOT NULL,
  period INT NOT NULL,
  amount BIGINT UNSIGNED NOT NULL,
  entry_id BIGINT UNSIGNED NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_ad_company FOREIGN KEY (company_id) REFERENCES companies (id),
  CONSTRAINT fk_ad_asset FOREIGN KEY (asset_id) REFERENCES fixed_assets (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_ad_period ON asset_depreciations (asset_id, period);

INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('fixed-assets', 'دارایی ثابت', 'box', '/fixed-assets', 'accounting.view', 69, 'مالی');
