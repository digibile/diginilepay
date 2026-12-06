-- حذف از منوی فعال؛ داده‌ها و سایر منوها دست‌نخورده می‌مانند.
UPDATE menu_items
SET is_active = 0
WHERE menu_key = 'legacy-vamcity'
  AND url = '/legacy-vamcity';
