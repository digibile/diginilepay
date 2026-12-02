-- متغیرهای دلخواه قالب پیامک: نام انگلیسی + عنوان فارسی + مقدار ثابت (مثلاً سایت، شماره پشتیبانی دوم)
CREATE TABLE sms_variables (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  var_key VARCHAR(20) NOT NULL,
  label VARCHAR(40) NOT NULL,
  value VARCHAR(120) NOT NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_smsv_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE UNIQUE INDEX ux_smsv_key ON sms_variables (company_id, var_key);
