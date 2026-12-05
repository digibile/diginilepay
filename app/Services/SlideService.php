<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database as DB;
use App\Core\UserError;

/** اسلایدهای صفحه‌ی اصلی؛ اگر شرکت اسلایدی نساخته باشد، اسلایدهای پیش‌فرض از متن‌های خود سایت ساخته می‌شود. */
final class SlideService
{
    public const THEMES = ['indigo' => 'نیلی', 'emerald' => 'سبز', 'amber' => 'کهربایی', 'rose' => 'سرخابی', 'slate' => 'سرمه‌ای'];
    public const MAX = 8;

    /** @return list<array<string,mixed>> */
    public static function all(int $cid): array
    {
        return DB::all('SELECT * FROM home_slides WHERE company_id = ? ORDER BY sort_order, id', [$cid]);
    }

    /** اسلایدهای فعال برای نمایش؛ هر اسلاید image (نشانی رسانه یا null) دارد. */
    public static function visible(int $cid, array $copy): array
    {
        try {
            $rows = DB::all('SELECT * FROM home_slides WHERE company_id = ? AND is_active = 1 ORDER BY sort_order, id', [$cid]);
        } catch (\Throwable $e) {
            // جدول هنوز ساخته نشده (مایگریشن اجرا نشده): صفحه‌ی اصلی نباید بشکند
            $rows = [];
        }
        if (!$rows) {
            return self::defaults($copy);
        }
        try {
            $urls = MediaService::urls($cid, 'slide', array_map(static fn ($r) => (int) $r['id'], $rows));
        } catch (\Throwable $e) {
            $urls = [];
        }
        $out = [];
        foreach ($rows as $r) {
            $out[] = ['title' => (string) $r['title'], 'subtitle' => (string) $r['subtitle'], 'text' => (string) $r['button_text'], 'url' => self::safeUrl((string) $r['button_url']),
                'theme' => isset(self::THEMES[$r['theme']]) ? (string) $r['theme'] : 'indigo', 'image' => $urls[(int) $r['id']] ?? null];
        }
        return $out;
    }

    public static function defaults(array $copy): array
    {
        return [
            ['title' => (string) ($copy['hero_title'] ?? 'خرید اقساطی و تسهیلات'), 'subtitle' => (string) ($copy['hero_lead'] ?? ''), 'text' => 'درخواست اعتبار', 'url' => '#apply', 'theme' => 'indigo', 'image' => null],
            ['title' => 'قسط خود را پیش از ثبت ببینید', 'subtitle' => 'با ماشین‌حساب قسط، مبلغ هر ماه و مجموع پرداختی هر طرح را همین حالا محاسبه کنید.', 'text' => 'محاسبه‌ی قسط', 'url' => '#calc', 'theme' => 'emerald', 'image' => null],
            ['title' => 'از فروشگاه‌های طرف قرارداد اقساطی بخرید', 'subtitle' => 'کالا را انتخاب کنید و با طرح دلخواه در اقساط ماهانه بپردازید.', 'text' => 'مشاهده محصولات', 'url' => '/catalog', 'theme' => 'amber', 'image' => null],
        ];
    }

    /** فقط نشانی داخلی (/…، #…) یا https؛ هر چیز دیگر (javascript: و …) خالی می‌شود. */
    public static function safeUrl(string $u): string
    {
        $u = trim($u);
        if ($u === '' || preg_match('~^(/(?!/)|#)[^\s]*$~', $u) || preg_match('~^https://[^\s]+$~i', $u)) {
            return $u;
        }
        return '';
    }

    /** @return array{0:array<string,mixed>,1:list<string>} */
    public static function validate(array $in): array
    {
        $err = [];
        $title = trim((string) ($in['title'] ?? ''));
        $sub = trim((string) ($in['subtitle'] ?? ''));
        $bt = trim((string) ($in['button_text'] ?? ''));
        $bu = trim((string) ($in['button_url'] ?? ''));
        $theme = (string) ($in['theme'] ?? 'indigo');
        if ($title === '' || mb_strlen($title) > 120) {
            $err[] = 'عنوان اسلاید الزامی و حداکثر ۱۲۰ نویسه است.';
        }
        if (mb_strlen($sub) > 300) {
            $err[] = 'متن زیرعنوان حداکثر ۳۰۰ نویسه است.';
        }
        if (mb_strlen($bt) > 40) {
            $err[] = 'متن دکمه حداکثر ۴۰ نویسه است.';
        }
        if ($bu !== '' && self::safeUrl($bu) === '') {
            $err[] = 'نشانی دکمه باید با / یا # یا https:// شروع شود.';
        }
        if (!isset(self::THEMES[$theme])) {
            $theme = 'indigo';
        }
        return [['title' => $title, 'subtitle' => $sub, 'button_text' => $bt, 'button_url' => $bu, 'theme' => $theme,
            'sort_order' => max(0, min(9999, (int) ($in['sort_order'] ?? 100))), 'is_active' => !empty($in['is_active']) ? 1 : 0], $err];
    }

    public static function save(int $cid, int $id, array $d): int
    {
        $now = date('Y-m-d H:i:s');
        if ($id > 0) {
            if (!DB::scalar('SELECT id FROM home_slides WHERE id = ? AND company_id = ?', [$id, $cid])) {
                throw new UserError('اسلاید یافت نشد.');
            }
            DB::exec('UPDATE home_slides SET title=?, subtitle=?, button_text=?, button_url=?, theme=?, sort_order=?, is_active=?, updated_at=? WHERE id=? AND company_id=?',
                [$d['title'], $d['subtitle'], $d['button_text'], $d['button_url'], $d['theme'], $d['sort_order'], $d['is_active'], $now, $id, $cid]);
            return $id;
        }
        if ((int) DB::scalar('SELECT COUNT(*) FROM home_slides WHERE company_id = ?', [$cid]) >= self::MAX) {
            throw new UserError('حداکثر ' . self::MAX . ' اسلاید مجاز است.');
        }
        return DB::insert('INSERT INTO home_slides (company_id, title, subtitle, button_text, button_url, theme, sort_order, is_active, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?)',
            [$cid, $d['title'], $d['subtitle'], $d['button_text'], $d['button_url'], $d['theme'], $d['sort_order'], $d['is_active'], $now, $now]);
    }

    public static function delete(int $cid, int $id): void
    {
        DB::exec('DELETE FROM home_slides WHERE id = ? AND company_id = ?', [$id, $cid]);
        MediaService::remove($cid, 'slide', $id, false);
    }
}
