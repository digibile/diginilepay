-- گزارش ساختاریافته‌ی تغییرات هر بسته برای تاریخچه و نشان‌های منو
ALTER TABLE system_updates
  ADD COLUMN release_notes_json MEDIUMTEXT NULL AFTER description;
