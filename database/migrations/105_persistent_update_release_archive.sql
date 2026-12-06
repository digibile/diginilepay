-- بازسازی پیوند منبع انتشار ۱.۰.۷۶ که پیش از این در گزارش نصب ذخیره نشده بود.
-- این به‌روزرسانی فقط metadata همان انتشار را تکمیل می‌کند و فایل‌ها/داده‌های کسب‌وکار را تغییر نمی‌دهد.
UPDATE system_updates
SET release_notes_json = JSON_SET(
    IF(JSON_VALID(release_notes_json), release_notes_json, '{}'),
    '$.source_commit', '8e1175651018e900093455ddf42244cab8186a72',
    '$.source_ref', 'main'
)
WHERE version = '1.0.76'
  AND status = 'applied'
  AND (
      release_notes_json IS NULL
      OR JSON_EXTRACT(release_notes_json, '$.source_commit') IS NULL
  );
