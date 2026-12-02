-- تلفن و پاسخگوی صوتی هوشمند: تماس‌ها، نوبت‌های گفتگو و شمارنده‌ی نرخ‌محدودی وب‌هوک
CREATE TABLE voice_calls (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  provider_call_id VARCHAR(100) NOT NULL,
  caller_number VARCHAR(20) NOT NULL DEFAULT '',
  customer_id BIGINT UNSIGNED NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'ringing',
  verified TINYINT(1) NOT NULL DEFAULT 0,
  verify_fails TINYINT UNSIGNED NOT NULL DEFAULT 0,
  mode VARCHAR(10) NOT NULL DEFAULT 'auto',
  started_at DATETIME NOT NULL,
  ended_at DATETIME NULL,
  duration_sec INT UNSIGNED NOT NULL DEFAULT 0,
  summary VARCHAR(1000) NULL,
  intent VARCHAR(30) NULL,
  recording_path VARCHAR(255) NULL,
  recording_consent TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_vc_company_call ON voice_calls (company_id, provider_call_id);
CREATE INDEX ix_vc_company_started ON voice_calls (company_id, started_at);
CREATE INDEX ix_vc_company_status ON voice_calls (company_id, status);
CREATE INDEX ix_vc_company_caller ON voice_calls (company_id, caller_number);
CREATE INDEX ix_vc_customer ON voice_calls (customer_id);

CREATE TABLE voice_turns (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  call_id BIGINT UNSIGNED NOT NULL,
  company_id BIGINT UNSIGNED NOT NULL,
  seq INT UNSIGNED NOT NULL,
  role VARCHAR(10) NOT NULL,
  text TEXT NOT NULL,
  audio_path VARCHAR(255) NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_vt_call_seq ON voice_turns (call_id, seq);
CREATE INDEX ix_vt_company ON voice_turns (company_id, id);

CREATE TABLE voice_hits (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  bucket VARCHAR(80) NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE INDEX ix_vh_bucket ON voice_hits (bucket, created_at);

INSERT INTO menu_items (menu_key, title, icon, url, permission, sort_order, section) VALUES ('voice-calls', 'گزارش تماس‌ها', 'phone', '/voice-calls', 'sms.manage', 31, 'عملیات');
