<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Database as DB;
use App\Core\UserError;

/** چک‌لیست‌های داینامیک: تعریف‌شده توسط مدیر، با پیشرفت جدا برای هر تسهیلات/مشتری (یا یک‌بار برای «عمومی»). */
final class ChecklistService
{
    public const SCOPES = ['general' => 'عمومی (راه‌اندازی/عملیات)', 'loan' => 'تسهیلات', 'customer' => 'مشتری'];
    public const MAX_ITEMS = 40;
    public const MAX_LISTS = 50;

    /** @return list<array{k:string,t:string,r:bool}> */
    public static function parseItems(string $text): array
    {
        $out = [];
        $n = 0;
        foreach (preg_split('/\R/u', $text) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $req = false;
            if (str_starts_with($line, '*')) {
                $req = true;
                $line = trim(ltrim($line, '*'));
            }
            if ($line === '') {
                continue;
            }
            $n++;
            $out[] = ['k' => 'i' . $n, 't' => mb_substr($line, 0, 160), 'r' => $req];
        }
        return $out;
    }

    public static function itemsText(array $items): string
    {
        return implode("\n", array_map(static fn ($i) => ($i['r'] ? '* ' : '') . $i['t'], $items));
    }

    /** @return list<array<string,mixed>> */
    public static function all(int $cid): array
    {
        $rows = DB::all('SELECT * FROM checklists WHERE company_id = ? ORDER BY scope, id', [$cid]);
        foreach ($rows as &$r) {
            $r['items'] = json_decode((string) $r['items_json'], true) ?: [];
        }
        return $rows;
    }

    public static function save(int $cid, int $id, string $name, string $scope, string $itemsText, bool $active): int
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 100) {
            throw new UserError('نام چک‌لیست الزامی و حداکثر ۱۰۰ نویسه است.');
        }
        if (!isset(self::SCOPES[$scope])) {
            throw new UserError('نوع چک‌لیست نامعتبر است.');
        }
        $items = self::parseItems($itemsText);
        if (!$items) {
            throw new UserError('دست‌کم یک مورد بنویسید (هر مورد در یک خط؛ با * در ابتدای خط، مورد الزامی می‌شود).');
        }
        if (count($items) > self::MAX_ITEMS) {
            throw new UserError('حداکثر ' . self::MAX_ITEMS . ' مورد مجاز است.');
        }
        $now = date('Y-m-d H:i:s');
        if ($id > 0) {
            $existing = DB::one('SELECT scope, items_json FROM checklists WHERE id = ? AND company_id = ?', [$id, $cid]);
            if (!$existing) {
                throw new UserError('چک‌لیست یافت نشد.');
            }

            // شناسه‌ی موردهای بدون تغییر را حفظ می‌کنیم تا جابه‌جایی/درج یک سطر
            // وضعیت انجام‌شده‌ی موردهای دیگر را به اشتباه منتقل نکند.
            $oldItems = json_decode((string) $existing['items_json'], true) ?: [];
            $oldByText = [];
            foreach ($oldItems as $oldItem) {
                $text = trim((string) ($oldItem['t'] ?? ''));
                $oldByText[$text][] = (string) ($oldItem['k'] ?? '');
            }
            $seen = [];
            foreach ($items as &$item) {
                $text = (string) $item['t'];
                $occurrence = $seen[$text] ?? 0;
                $seen[$text] = $occurrence + 1;
                $previousKey = $oldByText[$text][$occurrence] ?? '';
                $item['k'] = $previousKey !== '' ? $previousKey : 'n' . bin2hex(random_bytes(8));
            }
            unset($item);

            $json = json_encode($items, JSON_UNESCAPED_UNICODE);
            DB::exec('UPDATE checklists SET name=?, scope=?, items_json=?, is_active=?, updated_at=? WHERE id=? AND company_id=?', [$name, $scope, $json, $active ? 1 : 0, $now, $id, $cid]);

            // تغییر نوع چک‌لیست معنای شناسه‌ی مرجع را عوض می‌کند؛ پیشرفت قبلی نباید منتقل شود.
            if ((string) $existing['scope'] !== $scope) {
                DB::exec('DELETE FROM checklist_progress WHERE checklist_id = ? AND company_id = ?', [$id, $cid]);
            } else {
                $keys = array_column($items, 'k');
                foreach (DB::all('SELECT DISTINCT item_key FROM checklist_progress WHERE checklist_id = ? AND company_id = ?', [$id, $cid]) as $p) {
                    if (!in_array($p['item_key'], $keys, true)) {
                        DB::exec('DELETE FROM checklist_progress WHERE checklist_id = ? AND company_id = ? AND item_key = ?', [$id, $cid, $p['item_key']]);
                    }
                }
            }
            return $id;
        }
        $json = json_encode($items, JSON_UNESCAPED_UNICODE);
        if ((int) DB::scalar('SELECT COUNT(*) FROM checklists WHERE company_id = ?', [$cid]) >= self::MAX_LISTS) {
            throw new UserError('سقف ' . self::MAX_LISTS . ' چک‌لیست پر است.');
        }
        return DB::insert('INSERT INTO checklists (company_id, name, scope, items_json, is_active, created_at, updated_at) VALUES (?,?,?,?,?,?,?)', [$cid, $name, $scope, $json, $active ? 1 : 0, $now, $now]);
    }

    public static function delete(int $cid, int $id): void
    {
        DB::exec('DELETE FROM checklist_progress WHERE checklist_id = ? AND company_id = ?', [$id, $cid]);
        DB::exec('DELETE FROM checklists WHERE id = ? AND company_id = ?', [$id, $cid]);
    }

    /** چک‌لیست‌های فعال یک نوع همراه با وضعیت هر مورد برای $refId. @return list<array<string,mixed>> */
    public static function forRef(int $cid, string $scope, int $refId): array
    {
        try {
            $lists = DB::all('SELECT * FROM checklists WHERE company_id = ? AND scope = ? AND is_active = 1 ORDER BY id', [$cid, $scope]);
        } catch (\Throwable $e) {
            return []; // مایگریشن اجرا نشده؛ صفحه‌ی تسهیلات/مشتری نباید بشکند
        }
        $out = [];
        foreach ($lists as $l) {
            $done = [];
            foreach (DB::all('SELECT p.item_key, p.done_at, u.full_name FROM checklist_progress p LEFT JOIN users u ON u.id = p.done_by WHERE p.checklist_id = ? AND p.ref_id = ? AND p.company_id = ?', [$l['id'], $refId, $cid]) as $p) {
                $done[$p['item_key']] = $p;
            }
            $items = json_decode((string) $l['items_json'], true) ?: [];
            $n = 0;
            foreach ($items as &$i) {
                $i['done'] = isset($done[$i['k']]);
                $i['by'] = $done[$i['k']]['full_name'] ?? null;
                $i['at'] = $done[$i['k']]['done_at'] ?? null;
                $n += $i['done'] ? 1 : 0;
            }
            unset($i);
            $reqLeft = count(array_filter($items, static fn ($i) => $i['r'] && !$i['done']));
            $out[] = ['id' => (int) $l['id'], 'name' => $l['name'], 'scope' => $scope, 'ref' => $refId, 'items' => $items, 'done' => $n, 'total' => count($items), 'req_left' => $reqLeft];
        }
        return $out;
    }

    /** @return array{done:int,total:int,req_left:int} */
    public static function toggle(int $cid, int $checklistId, int $refId, string $key, bool $done): array
    {
        $l = DB::one('SELECT * FROM checklists WHERE id = ? AND company_id = ? AND is_active = 1', [$checklistId, $cid]) ?? throw new UserError('چک‌لیست یافت نشد.');
        $items = json_decode((string) $l['items_json'], true) ?: [];
        if (!in_array($key, array_column($items, 'k'), true)) {
            throw new UserError('مورد یافت نشد.');
        }
        $scope = (string) $l['scope'];
        if ($scope === 'loan' && !DB::scalar('SELECT id FROM loans WHERE id = ? AND company_id = ?', [$refId, $cid])) {
            throw new UserError('تسهیلات یافت نشد.');
        }
        if ($scope === 'customer' && !DB::scalar('SELECT id FROM customers WHERE id = ? AND company_id = ?', [$refId, $cid])) {
            throw new UserError('مشتری یافت نشد.');
        }
        if ($scope === 'general') {
            $refId = 0;
        }
        DB::exec('DELETE FROM checklist_progress WHERE checklist_id = ? AND ref_id = ? AND item_key = ?', [$checklistId, $refId, $key]);
        if ($done) {
            DB::insert('INSERT INTO checklist_progress (company_id, checklist_id, ref_id, item_key, done_by, done_at) VALUES (?,?,?,?,?,?)', [$cid, $checklistId, $refId, $key, Auth::id() ?: null, date('Y-m-d H:i:s')]);
        }
        Audit::log('checklist.toggle', 'checklist', $checklistId, ['ref' => $refId, 'item' => $key, 'done' => $done], $cid);
        $r = self::forRef($cid, $scope, $refId);
        foreach ($r as $x) {
            if ($x['id'] === $checklistId) {
                return ['done' => $x['done'], 'total' => $x['total'], 'req_left' => $x['req_left']];
            }
        }
        return ['done' => 0, 'total' => count($items), 'req_left' => 0];
    }

    /** چک‌لیست‌های نمونه برای شروع سریع */
    public const STARTERS = [
        ['name' => 'بررسی پیش از تأیید تسهیلات', 'scope' => 'loan', 'items' => "* احراز هویت مشتری انجام شد\n* مدارک الزامی بارگذاری و تأیید شد\n* اعتبارسنجی بررسی شد\nضامن/وثیقه بررسی شد\nتماس تأییدی گرفته شد"],
        ['name' => 'پرونده‌ی مشتری', 'scope' => 'customer', 'items' => "* کد ملی و موبایل تأیید شد\n* نشانی تکمیل است\nشماره‌ی شبا ثبت شد\nمدارک بارگذاری شد"],
        ['name' => 'راه‌اندازی سامانه', 'scope' => 'general', 'items' => "* درگاه پرداخت فعال و آزمایش شد\n* پنل پیامک تنظیم شد\n* قالب قرارداد بازبینی شد\nپشتیبان‌گیری خودکار برقرار است\nکاربران و نقش‌ها مرور شد"],
    ];
}
