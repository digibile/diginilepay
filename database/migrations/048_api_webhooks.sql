-- توکن API (فقط‌خواندنی، هش‌شده)، وب‌هوک امضاشده و صف ارسال
CREATE TABLE api_tokens (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(80) NOT NULL,
  token_hash CHAR(64) NOT NULL,
  prefix VARCHAR(12) NOT NULL,
  scopes VARCHAR(200) NOT NULL,
  created_by BIGINT UNSIGNED NOT NULL,
  expires_at DATETIME NULL,
  revoked_at DATETIME NULL,
  last_used_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_at_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_at_hash ON api_tokens (token_hash);
CREATE INDEX ix_at_company ON api_tokens (company_id, revoked_at);

CREATE TABLE api_rate (
  token_id BIGINT UNSIGNED NOT NULL,
  bucket CHAR(12) NOT NULL,
  n INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (token_id, bucket)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE webhook_endpoints (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  url VARCHAR(300) NOT NULL,
  secret_enc TEXT NOT NULL,
  events VARCHAR(200) NOT NULL,
  is_active TINYINT UNSIGNED NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_we_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_we_company ON webhook_endpoints (company_id, is_active);

CREATE TABLE webhook_deliveries (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  endpoint_id BIGINT UNSIGNED NOT NULL,
  event VARCHAR(30) NOT NULL,
  payload TEXT NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'queued',
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  http_status SMALLINT UNSIGNED NULL,
  last_error VARCHAR(200) NULL,
  next_try_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL,
  sent_at DATETIME NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_wd_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_wd_queue ON webhook_deliveries (status, next_try_at);
CREATE INDEX ix_wd_company ON webhook_deliveries (company_id, id);

INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('api-access', 'API و وب‌هوک', 'zap', '/api-access', 'api.manage', 30, 'عملیات');
