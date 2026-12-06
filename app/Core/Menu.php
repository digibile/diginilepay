<?php
declare(strict_types=1);

namespace App\Core;

/** منوی سایدبار از دیتابیس خوانده و بر اساس مجوز کاربر فیلتر می‌شود */
final class Menu
{
    public static function forUser(string $currentPath): array
    {
        $items = Database::all('SELECT menu_key, title, icon, url, permission, section FROM menu_items WHERE is_active = 1 ORDER BY sort_order');
        $recentKeys = [];
        try {
            $recent = Database::all("SELECT release_notes_json FROM system_updates WHERE status = 'applied' AND created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY) ORDER BY id DESC LIMIT 20");
            foreach ($recent as $row) {
                $meta = json_decode((string) ($row['release_notes_json'] ?? ''), true);
                foreach ((array) ($meta['notes']['menu_keys'] ?? []) as $key) {
                    if (is_string($key) && preg_match('/^[a-z0-9_-]{1,60}$/', $key)) $recentKeys[$key] = true;
                }
            }
        } catch (\\Throwable) { $recentKeys = []; }
        $out = [];
        foreach ($items as $it) {
            if ($it['permission'] && !Auth::can($it['permission'])) {
                continue;
            }
            $it['recently_updated'] = isset($recentKeys[$it['menu_key']]);
            $it['active'] = $currentPath === $it['url'] || str_starts_with($currentPath, $it['url'] . '/');
            $out[] = $it;
        }
        return $out;
    }
}
