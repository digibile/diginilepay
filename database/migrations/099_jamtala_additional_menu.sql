INSERT IGNORE INTO menu_items (menu_key, title, icon, url, permission, sort_order, section)
VALUES
  ('contracts', 'فهرست قراردادها', 'file-text', '/contracts', 'contracts.manage', 31, 'تسهیلات'),
  ('ai-hub', 'مرکز هوش مصنوعی', 'zap', '/ai-providers', 'integrations.manage', 32, 'تنظیمات');
