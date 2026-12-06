#!/usr/bin/env php
<?php
declare(strict_types=1);

/**
 * درون‌ریزی داده‌ی دیتابیس قدیمی دیجی‌پی/وام‌سیتی (SQL Server) به این سامانه، از روی فایل‌های CSV.
 *   php bin/import-digitalpay.php [--company=کد] [--users=AspNetUsers.csv] [--plans=Loans.csv] [--apply]
 * پیش‌فرض «آزمایشی» است: چیزی نوشته نمی‌شود و فقط گزارش می‌دهد. با --apply واقعاً درج می‌کند (در یک تراکنش).
 * ستون‌های CSV خودکار شناسایی می‌شوند؛ ستونی که شناخته نشود در گزارش می‌آید و حدس زده نمی‌شود.
 * کد ملی و موبایل در گزارش چاپ نمی‌شوند. رکوردهای تکراری (کد ملی در همان شرکت) دوباره درج نمی‌شوند.
 */
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database as DB;

$opt = ['company' => '', 'users' => '', 'plans' => '', 'apply' => false];
foreach (array_slice($argv, 1) as $a) {
    if ($a === '--apply') {
        $opt['apply'] = true;
    } elseif (preg_match('/^--(company|users|plans)=(.*)$/s', $a, $m)) {
        $opt[$m[1]] = $m[2];
    } else {
        fwrite(STDERR, "گزینه‌ی ناشناخته: $a\n");
        exit(1);
    }
}
if ($opt['users'] === '' && $opt['plans'] === '') {
    fwrite(STDERR, "استفاده: php bin/import-digitalpay.php [--company=کد] [--users=فایل.csv] [--plans=فایل.csv] [--apply]\n");
    exit(1);
}
$company = $opt['company'] !== ''
    ? DB::one('SELECT id, name FROM companies WHERE code = ?', [$opt['company']])
    : DB::one('SELECT id, name FROM companies ORDER BY id LIMIT 1');
if (!$company) {
    fwrite(STDERR, "شرکت پیدا نشد.\n");
    exit(1);
}
$cid = (int) $company['id'];

function digits(string $s): string
{
    return preg_replace('/\D+/', '', strtr($s, ['۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9', '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9'])) ?? '';
}

function mobile(string $s): string
{
    $d = digits($s);
    if (str_starts_with($d, '0098')) {
        $d = '0' . substr($d, 4);
    } elseif (str_starts_with($d, '98') && strlen($d) === 12) {
        $d = '0' . substr($d, 2);
    } elseif (strlen($d) === 10 && $d[0] === '9') {
        $d = '0' . $d;
    }
    return preg_match('/^09\d{9}$/', $d) ? $d : '';
}

/** کد ملی ایران: ۱۰ رقم (صفر ابتدایی حفظ می‌شود) و رقم کنترل معتبر. */
function nationalCode(string $s): string
{
    $d = digits($s);
    if ($d === '' || strlen($d) > 10) {
        return '';
    }
    $d = str_pad($d, 10, '0', STR_PAD_LEFT);
    if (preg_match('/^(\d)\1{9}$/', $d)) {
        return '';
    }
    $sum = 0;
    for ($i = 0; $i < 9; $i++) {
        $sum += (int) $d[$i] * (10 - $i);
    }
    $r = $sum % 11;
    return (int) $d[9] === ($r < 2 ? $r : 11 - $r) ? $d : '';
}

/** @return array{0:list<string>,1:list<array<string,string>>} */
function readCsv(string $file): array
{
    if (!is_file($file)) {
        fwrite(STDERR, "فایل پیدا نشد: $file\n");
        exit(1);
    }
    $fh = fopen($file, 'rb');
    $first = (string) fgets($fh);
    rewind($fh);
    $sep = ',';
    foreach ([';', "\t", '|'] as $c) {
        if (substr_count($first, $c) > substr_count($first, $sep)) {
            $sep = $c;
        }
    }
    $head = fgetcsv($fh, 0, $sep, '"', '');
    if (!$head) {
        return [[], []];
    }
    $head[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $head[0]);
    $head = array_map(static fn ($h) => trim((string) $h), $head);
    $rows = [];
    while (($r = fgetcsv($fh, 0, $sep, '"', '')) !== false) {
        if ($r === [null] || count($r) < 2) {
            continue;
        }
        $rows[] = array_combine($head, array_pad(array_slice(array_map(static fn ($v) => trim((string) $v), $r), 0, count($head)), count($head), ''));
    }
    fclose($fh);
    return [$head, $rows];
}

/** نخستین ستونی از فهرست نامزدها که در سرستون‌ها باشد (بدون حساسیت به حروف). */
function pick(array $head, array $cands): ?string
{
    $low = array_change_key_case(array_flip($head), CASE_LOWER);
    foreach ($cands as $c) {
        if (isset($low[strtolower($c)])) {
            return $head[$low[strtolower($c)]];
        }
    }
    return null;
}

$mode = $opt['apply'] ? 'درج واقعی' : 'آزمایشی (چیزی نوشته نمی‌شود)';
echo "شرکت مقصد: {$company['name']} (#$cid) — حالت: $mode\n";
$ops = [];   // [sql, params]

if ($opt['users'] !== '') {
    [$head, $rows] = readCsv($opt['users']);
    $cNat = pick($head, ['NationalCode', 'NationalId', 'NationalNumber', 'MelliCode', 'CodeMelli', 'IdentityNumber']);
    $cMob = pick($head, ['PhoneNumber', 'Mobile', 'MobileNumber', 'Phone', 'Cellphone', 'UserName']);
    $cFull = pick($head, ['FullName', 'DisplayName', 'Name']);
    $cFirst = pick($head, ['FirstName', 'FName']);
    $cLast = pick($head, ['LastName', 'LName', 'Family', 'Surname']);
    $cDate = pick($head, ['CreatedOn', 'CreateDate', 'RegisterDate', 'CreatedAt', 'RegisterOn']);
    echo "— کاربران: " . count($rows) . " ردیف. ستون‌ها: کد ملی=" . ($cNat ?? '؟') . "، موبایل=" . ($cMob ?? '؟') . "، نام=" . ($cFull ?? trim(($cFirst ?? '؟') . '+' . ($cLast ?? '؟'))) . "\n";
    if (!$cNat || !$cMob || !($cFull || ($cFirst && $cLast))) {
        fwrite(STDERR, "ستون‌های لازم (کد ملی، موبایل، نام) شناسایی نشد. سرستون‌های فایل: " . implode(', ', $head) . "\n");
        exit(2);
    }
    $seen = [];
    $st = ['ok' => 0, 'dup_file' => 0, 'exists' => 0, 'bad_nc' => 0, 'bad_mobile' => 0, 'no_name' => 0];
    foreach ($rows as $r) {
        $nc = nationalCode($r[$cNat]);
        $mb = mobile($r[$cMob]);
        $name = trim($cFull ? $r[$cFull] : ($r[$cFirst] . ' ' . $r[$cLast]));
        $name = preg_replace('/\s+/u', ' ', $name) ?? $name;
        if ($nc === '') { $st['bad_nc']++; continue; }
        if ($mb === '') { $st['bad_mobile']++; continue; }
        if ($name === '') { $st['no_name']++; continue; }
        if (isset($seen[$nc])) { $st['dup_file']++; continue; }
        $seen[$nc] = true;
        if (DB::scalar('SELECT 1 FROM customers WHERE company_id = ? AND national_code = ?', [$cid, $nc])) { $st['exists']++; continue; }
        $when = $cDate && preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $r[$cDate], $m) && (int) $m[1] > 1990 ? substr($r[$cDate], 0, 19) : date('Y-m-d H:i:s');
        $ops[] = ['INSERT INTO customers (company_id, national_code, full_name, mobile, credit_limit, status, created_at) VALUES (?, ?, ?, ?, 0, \'active\', ?)', [$cid, $nc, mb_substr($name, 0, 150), $mb, str_replace('T', ' ', $when)]];
        $st['ok']++;
    }
    echo "  قابل درج: {$st['ok']} | کد ملی نامعتبر/خالی: {$st['bad_nc']} | موبایل نامعتبر: {$st['bad_mobile']} | بدون نام: {$st['no_name']} | تکراری در فایل: {$st['dup_file']} | از قبل در سامانه: {$st['exists']}\n";
}

if ($opt['plans'] !== '') {
    [$head, $rows] = readCsv($opt['plans']);
    $cTitle = pick($head, ['Title', 'PlanTitle', 'Name']);
    $cInst = pick($head, ['AllowedInstallments']);
    $cRate = pick($head, ['ProfitPercent', 'Profit', 'InterestPercent']);
    $cType = pick($head, ['LoanProfitType']);
    $cMax = pick($head, ['MaxAmount']);
    $cDis = pick($head, ['Disable', 'IsDisabled']);
    echo "— طرح‌ها: " . count($rows) . " ردیف. ستون‌ها: عنوان=" . ($cTitle ?? '؟') . "، اقساط مجاز=" . ($cInst ?? '؟') . "، سود=" . ($cRate ?? '؟') . "\n";
    if (!$cTitle || !$cInst || !$cRate) {
        fwrite(STDERR, "ستون‌های لازم (Title، AllowedInstallments، ProfitPercent) شناسایی نشد. سرستون‌ها: " . implode(', ', $head) . "\n");
        exit(2);
    }
    $np = 0; $skip = 0;
    foreach ($rows as $r) {
        $months = json_decode($r[$cInst], true);
        $months = is_array($months) ? array_values(array_filter(array_map('intval', $months), static fn ($m) => $m > 0 && $m <= 120)) : [];
        $title = trim($r[$cTitle]);
        if ($title === '' || !$months) { $skip++; continue; }
        $rate = (float) str_replace(',', '.', digits($r[$cRate]) === '' ? '0' : strtr($r[$cRate], ['٫' => '.', '،' => '.']));
        // نوع ۰: سود ماهانه‌ی ساده → سالانه ×۱۲؛ نوع ۱: نرخ سالانه‌ی اقساط مساوی (طبق یادداشت README-DB قدیمی)
        $annual = ($cType && trim($r[$cType]) === '0') ? $rate * 12 : $rate;
        $max = $cMax ? (int) digits($r[$cMax]) : 0;
        $active = !($cDis && in_array(strtolower($r[$cDis]), ['1', 'true'], true)) ? 1 : 0;
        foreach ($months as $mo) {
            $nm = mb_substr($title . ' — ' . $mo . ' ماهه', 0, 150);
            if (DB::scalar('SELECT 1 FROM loan_plans WHERE company_id = ? AND name = ?', [$cid, $nm])) { continue; }
            $ops[] = ['INSERT INTO loan_plans (company_id, name, months, annual_rate_percent, fee_percent, min_amount, max_amount, is_active) VALUES (?, ?, ?, ?, 0, ?, ?, ?)', [$cid, $nm, $mo, min(999.99, round($annual, 2)), 1000000, max($max, 1000000), $active]];
            $np++;
        }
    }
    echo "  طرح قابل درج (هر تعداد قسط مجاز = یک طرح): $np | ردیف ردشده (بدون عنوان/اقساط): $skip\n  توجه: حداقل مبلغ در دیتابیس قدیمی نبود و ۱٬۰۰۰٬۰۰۰ گذاشته می‌شود؛ نرخ را با طرح‌های واقعی تطبیق دهید.\n";
}

if (!$opt['apply']) {
    echo "\nآزمایشی بود؛ " . count($ops) . " درج انجام می‌شود. برای اجرای واقعی همین دستور را با --apply بزنید (پیش از آن پشتیبان بگیرید: php bin/backup.php).\n";
    exit(0);
}
DB::tx(static function () use ($ops): void {
    foreach ($ops as [$sql, $p]) {
        DB::exec($sql, $p);
    }
});
\App\Core\Audit::log('system.import_digitalpay', 'system', 0, ['rows' => count($ops)]);
echo "\nانجام شد: " . count($ops) . " رکورد درج شد.\n";
