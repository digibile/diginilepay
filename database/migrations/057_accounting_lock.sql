-- قفل دوره‌ی حسابداری: ثبت/قطعی‌سازی سند با تاریخ تا «تاریخ قفل» ممنوع می‌شود
CREATE TABLE accounting_locks (
  company_id BIGINT UNSIGNED NOT NULL,
  locked_until DATE NOT NULL,
  note VARCHAR(200) NULL,
  updated_by BIGINT UNSIGNED NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (company_id),
  CONSTRAINT fk_alock_company FOREIGN KEY (company_id) REFERENCES companies (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
