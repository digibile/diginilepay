<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Audit;
use App\Core\Database as DB;
use App\Core\Jalali;
use App\Core\UserError;

/** اسناد دوره‌ای: در هر سررسید، از روی قالب یک سند «موقت» ساخته می‌شود (قطعی‌سازی با حسابدار). */
final class RecurringService
{
    public const PERIODS = ['weekly' => 'هفتگی', 'monthly' => 'ماهانه', 'quarterly' => 'سه‌ماهه', 'yearly' => 'سالانه'];

    public static function advance(string $ymd, string $kind): string
    {
        return match ($kind) {
            'weekly' => date('Y-m-d', strtotime($ymd . ' +7 days')),
            'quarterly' => Jalali::addMonths($ymd, 3),
            'yearly' => Jalali::addMonths($ymd, 12),
            default => Jalali::addMonths($ymd, 1),
        };
    }

    /** @return list<array<string,mixed>> خطوط قالب به‌شکل ورودی Accounting::saveManual */
    public static function templateLines(int $templateId): array
    {
        $out = [];
        foreach (DB::all('SELECT account_id, debit, credit, description, detail_id, cost_center_id FROM journal_template_lines WHERE template_id = ? ORDER BY id', [$templateId]) as $l) {
            $out[] = [(int) $l['account_id'], (int) $l['debit'], (int) $l['credit'], $l['description'], $l['detail_id'] ? (int) $l['detail_id'] : null, $l['cost_center_id'] ? (int) $l['cost_center_id'] : null];
        }
        return $out;
    }

    /** @return array{created:int, errors:list<string>} */
    public static function runDue(int $companyId, string $today, int $userId): array
    {
        $created = 0;
        $errors = [];
        $items = DB::all("SELECT * FROM recurring_entries WHERE company_id = ? AND status = 'active' AND next_date <= ? ORDER BY next_date, id", [$companyId, $today]);
        foreach ($items as $r) {
            $tpl = DB::one('SELECT id, title FROM journal_templates WHERE id = ? AND company_id = ?', [$r['template_id'], $companyId]);
            if (!$tpl) {
                $errors[] = $r['title'] . ': قالب حذف شده است.';
                continue;
            }
            $lines = self::templateLines((int) $tpl['id']);
            $next = (string) $r['next_date'];
            $runs = (int) $r['runs'];
            $last = $r['last_entry_id'];
            $guard = 0;
            $status = 'active';
            while ($next <= $today && $guard++ < 36) {
                if ($r['end_date'] !== null && $next > $r['end_date']) {
                    $status = 'finished';
                    break;
                }
                try {
                    $id = Accounting::saveManual($companyId, null, $next, $r['title'] . ' — دوره ' . ($runs + 1), 'دوره‌ای #' . $r['id'], $lines, 'draft', $userId);
                } catch (UserError $x) {
                    $errors[] = $r['title'] . ' (' . Jalali::format($next) . '): ' . $x->getMessage();
                    break;
                }
                Audit::log('recurring.run', 'journal_entry', $id, ['recurring_id' => (int) $r['id']], $companyId);
                $created++;
                $runs++;
                $last = $id;
                $next = self::advance($next, (string) $r['period_kind']);
            }
            if ($status === 'active' && $r['end_date'] !== null && $next > $r['end_date']) {
                $status = 'finished';
            }
            DB::exec('UPDATE recurring_entries SET next_date = ?, runs = ?, last_entry_id = ?, status = ? WHERE id = ? AND company_id = ?', [$next, $runs, $last, $status, $r['id'], $companyId]);
        }
        return ['created' => $created, 'errors' => $errors];
    }
}
