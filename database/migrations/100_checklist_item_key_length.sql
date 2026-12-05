-- شناسه‌های پایدار موارد چک‌لیست می‌توانند از ۱۷ نویسه تشکیل شوند.
-- افزایش طول ستون، داده‌های قبلی (مانند i1) را بدون تغییر حفظ می‌کند.
ALTER TABLE checklist_progress
  MODIFY COLUMN item_key VARCHAR(32) NOT NULL;
