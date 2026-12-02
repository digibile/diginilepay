<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Audit;
use App\Core\Database as DB;
use App\Core\Jalali;
use App\Core\UserError;

/**
 * قالب قرارداد وام با نسخه‌بندی: ویرایش هرگز نسخه‌ی قدیمی را تغییر نمی‌دهد (نسخه‌ی تازه ساخته می‌شود)،
 * فعال‌کردن نسخه‌ی قدیمی = بازگشت. قرارداد صادرشده‌ی هر وام یک‌بار با نسخه‌ی فعال همان لحظه ساخته و متن نهایی آن ثبت می‌شود؛
 * تغییر بعدی قالب روی قرارداد صادرشده اثری ندارد. مقادیر هنگام ساخت متن، متنی (بدون HTML) درج می‌شوند.
 */
final class ContractService
{
    public const CODE = 'loan';
    public const PLACEHOLDERS = [
        'company' => 'نام شرکت', 'customer_name' => 'نام مشتری', 'national_code' => 'کد ملی', 'mobile' => 'موبایل',
        'loan_id' => 'شماره‌ی تسهیلات', 'principal' => 'اصل تسهیلات (ریال)', 'months' => 'تعداد اقساط', 'rate' => 'نرخ سالانه (٪)',
        'fee' => 'کارمزد (ریال)', 'insurance' => 'حق‌بیمه‌ی عمر (ریال)', 'total_interest' => 'مجموع سود (ریال)', 'total_payable' => 'مجموع بازپرداخت (ریال)',
        'date' => 'تاریخ صدور (شمسی)', 'installments' => 'جدول اقساط',
    ];
    public const DEFAULT_BODY = <<<'TXT'
قرارداد تسهیلات خرید اقساطی شماره {loan_id}

این قرارداد در تاریخ {date} میان «{company}» (تسهیلات‌دهنده) و {customer_name} به کد ملی {national_code} و شماره‌ی تماس {mobile} (تسهیلات‌گیرنده) منعقد می‌شود.

1. مبلغ تسهیلات: {principal} ریال
2. تعداد اقساط: {months} ماه با نرخ سالانه‌ی {rate} درصد
3. کارمزد: {fee} ریال و مجموع سود: {total_interest} ریال
4. مجموع مبلغ قابل بازپرداخت: {total_payable} ریال

جدول اقساط:
{installments}

5. در صورت تأخیر در پرداخت هر قسط، جریمه‌ی تأخیر طبق مقررات شرکت محاسبه می‌شود.
6. تسهیلات‌گیرنده با امضای این قرارداد صحت اطلاعات خود را تأیید می‌کند.

امضای تسهیلات‌دهنده                                  امضای تسهیلات‌گیرنده
TXT;

    /** @return array{template: array, active: array} الگوی شرکت؛ در نخستین استفاده نسخه‌ی 1 از متن پیش‌فرض ساخته می‌شود. */
    public static function ensure(int $companyId, int $userId = 0): array
    {
        $t = DB::one('SELECT * FROM contract_templates WHERE company_id = ? AND code = ?', [$companyId, self::CODE]);
        if (!$t) {
            $tid = DB::insert('INSERT INTO contract_templates (company_id, code, title, created_at) VALUES (?, ?, ?, ?)', [$companyId, self::CODE, 'قرارداد تسهیلات اقساطی', date('Y-m-d H:i:s')]);
            DB::insert('INSERT INTO contract_versions (company_id, template_id, version, body, changelog, is_active, created_by, created_at) VALUES (?, ?, 1, ?, ?, 1, ?, ?)',
                [$companyId, $tid, self::DEFAULT_BODY, 'متن پیش‌فرض', $userId, date('Y-m-d H:i:s')]);
            $t = DB::one('SELECT * FROM contract_templates WHERE id = ?', [$tid]);
        }
        $a = DB::one('SELECT * FROM contract_versions WHERE template_id = ? AND is_active = 1 ORDER BY version DESC', [$t['id']])
            ?? DB::one('SELECT * FROM contract_versions WHERE template_id = ? ORDER BY version DESC', [$t['id']]);
        return ['template' => $t, 'active' => $a];
    }

    /** @return list<string> جاینگهدارهای ناشناخته در متن */
    public static function unknown(string $body): array
    {
        preg_match_all('/\{(\w+)\}/', $body, $m);
        return array_values(array_diff(array_unique($m[1]), array_keys(self::PLACEHOLDERS)));
    }

    /** @throws UserError */
    public static function newVersion(int $companyId, string $body, string $changelog, int $userId): int
    {
        $body = str_replace("\r\n", "\n", trim($body));
        if (mb_strlen($body) < 50) {
            throw new UserError('متن قرارداد خیلی کوتاه است.');
        }
        if (mb_strlen($body) > 20000) {
            throw new UserError('متن قرارداد بیش از 20٬000 نویسه است.');
        }
        if ($bad = self::unknown($body)) {
            throw new UserError('جاینگهدار نامعتبر: {' . implode('}، {', $bad) . '}');
        }
        $t = self::ensure($companyId, $userId)['template'];
        $version = (int) DB::scalar('SELECT COALESCE(MAX(version), 0) FROM contract_versions WHERE template_id = ?', [$t['id']]) + 1;
        $id = DB::tx(function () use ($companyId, $t, $version, $body, $changelog, $userId) {
            DB::exec('UPDATE contract_versions SET is_active = 0 WHERE template_id = ?', [$t['id']]);
            return DB::insert('INSERT INTO contract_versions (company_id, template_id, version, body, changelog, is_active, created_by, created_at) VALUES (?, ?, ?, ?, ?, 1, ?, ?)',
                [$companyId, $t['id'], $version, $body, $changelog !== '' ? mb_substr($changelog, 0, 250) : null, $userId, date('Y-m-d H:i:s')]);
        });
        Audit::log('contract.version', 'contract_template', (int) $t['id'], ['version' => $version], $companyId);
        return $version;
    }

    /** @throws UserError */
    public static function activate(int $companyId, int $versionId, int $userId): void
    {
        $v = DB::one('SELECT v.* FROM contract_versions v WHERE v.id = ? AND v.company_id = ?', [$versionId, $companyId]) ?? throw new UserError('نسخه یافت نشد.');
        DB::tx(function () use ($v) {
            DB::exec('UPDATE contract_versions SET is_active = 0 WHERE template_id = ?', [$v['template_id']]);
            DB::exec('UPDATE contract_versions SET is_active = 1 WHERE id = ?', [$v['id']]);
        });
        Audit::log('contract.activate', 'contract_template', (int) $v['template_id'], ['version' => (int) $v['version']], $companyId);
    }

    public static function render(string $body, array $vars): string
    {
        $out = $body;
        foreach ($vars as $k => $v) {
            $out = str_replace('{' . $k . '}', (string) $v, $out);
        }
        return $out;
    }

    /** مقادیر نمونه برای پیش‌نمایش قالب */
    public static function sample(): array
    {
        return [
            'company' => 'شرکت نمونه', 'customer_name' => 'علی رضایی', 'national_code' => fa('0012345678'), 'mobile' => fa('09121234567'),
            'loan_id' => fa('120'), 'principal' => fa(number_format(60000000)), 'months' => fa('6'), 'rate' => fa('18'), 'fee' => fa(number_format(600000)), 'insurance' => fa(number_format(300000)),
            'total_interest' => fa(number_format(5400000)), 'total_payable' => fa(number_format(66000000)), 'date' => Jalali::format(date('Y-m-d')),
            'installments' => "1) " . fa('1405/09/10') . ' — ' . fa(number_format(11000000)) . " ریال\n2) " . fa('1405/10/10') . ' — ' . fa(number_format(11000000)) . ' ریال',
        ];
    }

    /** @return array{id:int, version:int, body:string, issued_at:string} قرارداد صادرشده (در صورت نبودن، صادر می‌کند) @throws UserError */
    public static function issue(int $companyId, int $loanId, int $userId): array
    {
        $loan = DB::one(
            'SELECT l.*, c.full_name, c.national_code, c.mobile FROM loans l JOIN customers c ON c.id = l.customer_id WHERE l.id = ? AND l.company_id = ?',
            [$loanId, $companyId]
        ) ?? throw new UserError('تسهیلات یافت نشد.');
        $existing = self::get($companyId, $loanId);
        if ($existing) {
            return $existing;
        }
        if (!in_array($loan['status'], ['active', 'closed'], true)) {
            throw new UserError('قرارداد فقط برای تسهیلات تأییدشده صادر می‌شود.');
        }
        $act = self::ensure($companyId, $userId)['active'];
        $lines = [];
        foreach (DB::all('SELECT seq, due_date, amount FROM installments WHERE loan_id = ? AND company_id = ? ORDER BY seq', [$loanId, $companyId]) as $i) {
            $lines[] = fa((string) $i['seq']) . ') ' . Jalali::format($i['due_date']) . ' — ' . fa(number_format((int) $i['amount'])) . ' ریال';
        }
        $text = self::render((string) $act['body'], [
            'company' => (string) DB::scalar('SELECT name FROM companies WHERE id = ?', [$companyId]), 'customer_name' => $loan['full_name'], 'national_code' => fa((string) $loan['national_code']),
            'mobile' => fa((string) $loan['mobile']), 'loan_id' => fa((string) $loanId), 'principal' => fa(number_format((int) $loan['principal'])), 'months' => fa((string) $loan['months']),
            'rate' => fa((string) (float) $loan['annual_rate_percent']), 'fee' => fa(number_format((int) $loan['fee_amount'])), 'insurance' => fa(number_format((int) ($loan['insurance_amount'] ?? 0))), 'total_interest' => fa(number_format((int) $loan['total_interest'])),
            'total_payable' => fa(number_format((int) $loan['total_payable'])), 'date' => Jalali::format(date('Y-m-d')), 'installments' => implode("\n", $lines),
        ]);
        try {
            $id = DB::insert('INSERT INTO loan_contracts (company_id, loan_id, version_id, body, issued_by, issued_at) VALUES (?, ?, ?, ?, ?, ?)',
                [$companyId, $loanId, $act['id'], $text, $userId, date('Y-m-d H:i:s')]);
        } catch (\Throwable) { // صدور هم‌زمان: یکتایی loan_id یکی را رد می‌کند
            return self::get($companyId, $loanId) ?? throw new UserError('صدور قرارداد ناموفق بود.');
        }
        Audit::log('contract.issue', 'loan', $loanId, ['version' => (int) $act['version']], $companyId);
        return self::get($companyId, $loanId) ?? throw new UserError('صدور قرارداد ناموفق بود.');
    }

    public static function get(int $companyId, int $loanId): ?array
    {
        return DB::one('SELECT lc.id, lc.body, lc.issued_at, v.version FROM loan_contracts lc JOIN contract_versions v ON v.id = lc.version_id WHERE lc.loan_id = ? AND lc.company_id = ?', [$loanId, $companyId]);
    }
}
