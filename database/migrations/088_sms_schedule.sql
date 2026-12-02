-- ارسال زمان‌بندی‌شده، ساعت سکوت و فهرست انصراف پیامک
ALTER TABLE notifications ADD COLUMN scheduled_at DATETIME NULL;
CREATE INDEX ix_notif_sched ON notifications (company_id, status, scheduled_at);
ALTER TABLE sms_campaigns ADD COLUMN scheduled_at DATETIME NULL;
CREATE TABLE sms_optouts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  mobile VARCHAR(11) NOT NULL,
  reason VARCHAR(120) NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_sms_optout ON sms_optouts (company_id, mobile);
