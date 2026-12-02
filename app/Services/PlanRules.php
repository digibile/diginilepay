<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\UserError;

/** قواعد «دوره‌های بازپرداخت مجاز» و «شرایط متقاضی» یک طرح تسهیلاتی */
final class PlanRules
{
    public const MODES = ['fixed' => 'فقط همان تعداد اقساط طرح', 'max' => 'حداکثر تا …', 'list' => 'تعیین ماه‌های مجاز'];

    /** @return list<int> ماه‌های مجاز (مرتب) */
    public static function allowedMonths(array $plan): array
    {
        $mode = (string) ($plan['months_mode'] ?? 'fixed');
        $base = (int) $plan['months'];
        if ($mode === 'max' && (int) ($plan['months_max'] ?? 0) >= 1) {
            return range(1, min(60, (int) $plan['months_max']));
        }
        if ($mode === 'list') {
            $list = self::parseList((string) ($plan['months_list'] ?? ''));
            if ($list) {
                return $list;
            }
        }
        return [$base];
    }

    /** @return list<int> */
    public static function parseList(string $s): array
    {
        $out = [];
        foreach (preg_split('/[,،\s]+/u', trim(strtr($s, ['۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9']))) ?: [] as $p) {
            if ($p !== '' && ctype_digit($p) && (int) $p >= 1 && (int) $p <= 60) {
                $out[(int) $p] = (int) $p;
            }
        }
        ksort($out);
        return array_values($out);
    }

    /** تعداد اقساط درخواستی را با قواعد طرح می‌سنجد؛ خالی = پیش‌فرض طرح. @throws UserError */
    public static function resolveMonths(array $plan, ?string $requested): int
    {
        $requested = trim((string) $requested);
        if ($requested === '') {
            return (int) $plan['months'];
        }
        $m = (int) $requested;
        if (!in_array($m, self::allowedMonths($plan), true)) {
            throw new UserError('تعداد اقساط انتخاب‌شده در دوره‌های مجاز این طرح نیست (مجاز: ' . self::describe($plan) . ').');
        }
        return $m;
    }

    public static function describe(array $plan): string
    {
        $a = self::allowedMonths($plan);
        return count($a) > 6 ? min($a) . ' تا ' . max($a) . ' ماه' : implode('، ', $a) . ' ماه';
    }

    /** @return list<string> خطاهای شرایط متقاضی */
    public static function applicantErrors(array $plan, array $customer): array
    {
        $errors = [];
        $min = (int) ($plan['applicant_min_income'] ?? 0);
        if ($min > 0 && (int) ($customer['monthly_income'] ?? 0) < $min) {
            $errors[] = 'درآمد ماهانه‌ی مشتری از حداقل مورد نیاز این طرح (' . number_format($min) . ' ریال) کمتر است.';
        }
        return $errors;
    }
}
