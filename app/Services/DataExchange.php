<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Audit;
use App\Core\Database as DB;
use App\Core\Fields;
use App\Core\SheetReader;
use App\Core\SheetWriter;
use App\Core\UserError;
use App\Core\Validator;

/**
 * مرکز ورودی/خروجی داده: فایل نمونه، خروجی کامل و درون‌ریزی جریانی (بدون سقف سطر) برای بخش‌های اصلی.
 * ستون‌ها با عنوان فارسی یا نام انگلیسی شناسایی می‌شوند. سطر تکراری (کلید یکتا) دوباره ثبت نمی‌شود؛ سطر خطادار ثبت نمی‌شود و در گزارش خطا می‌آید.
 */
final class DataExchange
{
    public const BATCH = 500;

    /** @return array<string,array{label:string,perm:string,key:string,cols:list<array{0:string,1:string,2:bool,3:string,4:list<string>,5:string}>}> ستون: [کلید، عنوان، اجباری، نوع، نمونه‌ها، راهنما] */
    public static function entities(): array
    {
        return self::core() + ModuleDefs::exchangeEntities();
    }

    /** @return array<string,array<string,mixed>> */
    private static function core(): array
    {
        return [
            'customers' => ['label' => 'مشتریان', 'perm' => 'customers.manage', 'key' => 'کد ملی', 'cols' => [
                ['national_code', 'کد ملی', true, 'text', ['0012345678', '0499370899'], '۱۰ رقم؛ صفر ابتدایی حفظ می‌شود'],
                ['full_name', 'نام و نام خانوادگی', true, 'text', ['نمونه مشتری', 'مریم نمونه‌ای'], ''],
                ['mobile', 'موبایل', true, 'text', ['09121234567', '09351234567'], '۰۹xxxxxxxxx'],
                ['credit_limit', 'سقف اعتبار', false, 'num', ['20000000', '0'], 'عدد؛ خالی = ۰ (طبق قاعده‌ی تأیید سقف)'],
                ['status', 'وضعیت', false, 'text', ['فعال', 'مسدود'], 'فعال / مسدود'],
            ]],
            'loan-plans' => ['label' => 'طرح‌های وام', 'perm' => 'plans.manage', 'key' => 'نام طرح + تعداد اقساط', 'cols' => [
                ['name', 'نام طرح', true, 'text', ['وام موبایل', 'وام لوازم خانگی'], ''],
                ['months', 'تعداد اقساط (ماه)', true, 'num', ['6', '12'], '۱ تا ۱۲۰'],
                ['annual_rate_percent', 'نرخ سالانه (درصد)', true, 'text', ['18', '23.5'], ''],
                ['fee_percent', 'کارمزد (درصد)', false, 'text', ['0', '1.5'], ''],
                ['min_amount', 'حداقل مبلغ', true, 'num', ['1000000', '2000000'], ''],
                ['max_amount', 'حداکثر مبلغ', true, 'num', ['50000000', '100000000'], ''],
                ['status', 'وضعیت', false, 'text', ['فعال', 'غیرفعال'], 'فعال / غیرفعال'],
            ]],
            'merchants' => ['label' => 'فروشندگان', 'perm' => 'merchants.manage', 'key' => 'نام فروشنده', 'cols' => [
                ['name', 'نام فروشنده', true, 'text', ['فروشگاه نمونه', 'دیجیتال نمونه'], ''],
                ['contact_name', 'نام مسئول', false, 'text', ['علی رضایی', ''], ''],
                ['mobile', 'موبایل', false, 'text', ['09121234567', ''], ''],
                ['commission_percent', 'کارمزد فروشنده (درصد)', false, 'text', ['2.5', '3'], ''],
                ['status', 'وضعیت', false, 'text', ['فعال', 'غیرفعال'], 'فعال / غیرفعال'],
            ]],
            'products' => ['label' => 'محصولات', 'perm' => 'products.manage', 'key' => 'فروشنده + کد کالا (یا نام)', 'cols' => [
                ['merchant', 'نام فروشنده', true, 'text', ['فروشگاه نمونه', 'فروشگاه نمونه'], 'باید از قبل ثبت شده باشد'],
                ['name', 'نام کالا', true, 'text', ['گوشی نمونه ۱۲۸ گیگ', 'لپ‌تاپ نمونه'], ''],
                ['sku', 'کد کالا', false, 'text', ['PH-128', 'LT-15'], ''],
                ['price', 'قیمت', true, 'num', ['25000000', '60000000'], ''],
                ['stock', 'موجودی', false, 'num', ['10', '3'], ''],
                ['status', 'وضعیت', false, 'text', ['فعال', 'غیرفعال'], 'فعال / غیرفعال'],
            ]],
            'agents' => ['label' => 'نمایندگان و بازاریابان', 'perm' => 'customers.manage', 'key' => 'نام نماینده', 'cols' => [
                ['name', 'نام نماینده', true, 'text', ['نماینده نمونه', 'بازاریاب نمونه'], ''],
                ['business_name', 'نام تجاری', false, 'text', ['شرکت نمونه', ''], ''],
                ['mobile', 'موبایل', false, 'text', ['09121234567', ''], ''],
                ['phone', 'تلفن ثابت', false, 'text', ['02112345678', ''], ''],
                ['status', 'وضعیت', false, 'text', ['فعال', 'غیرفعال'], 'فعال / غیرفعال'],
            ]],
        ];
    }

    /** @return list<string> */
    public static function headers(string $entity): array
    {
        return array_map(static fn ($c) => $c[1], self::entities()[$entity]['cols']);
    }

    /** @return list<string> */
    public static function types(string $entity): array
    {
        return array_map(static fn ($c) => $c[3], self::entities()[$entity]['cols']);
    }

    /** @return list<list<string>> */
    public static function samples(string $entity): array
    {
        $cols = self::entities()[$entity]['cols'];
        return [array_map(static fn ($c) => $c[4][0] ?? '', $cols), array_map(static fn ($c) => $c[4][1] ?? '', $cols)];
    }

    /** خروجی کامل داده‌ها (همان ستون‌های فایل نمونه؛ قابل درون‌ریزی دوباره). صفحه‌صفحه از دیتابیس خوانده می‌شود تا حافظه پر نشود. @return \Generator<int,list<string>> */
    public static function export(string $entity, int $cid): \Generator
    {
        if (isset(self::entities()[$entity]['module'])) {
            yield from ModuleDefs::exportRows(ModuleDefs::get(self::entities()[$entity]['module']) ?? [], $cid);
            return;
        }
        $last = 0;
        $st = static fn ($v, $on = 'active') => (string) $v === $on ? 'فعال' : 'غیرفعال';
        while (true) {
            $rows = match ($entity) {
                'customers' => DB::all('SELECT id, national_code, full_name, mobile, credit_limit, status FROM customers WHERE company_id = ? AND id > ? ORDER BY id LIMIT 2000', [$cid, $last]),
                'loan-plans' => DB::all('SELECT id, name, months, annual_rate_percent, fee_percent, min_amount, max_amount, is_active FROM loan_plans WHERE company_id = ? AND id > ? ORDER BY id LIMIT 2000', [$cid, $last]),
                'merchants' => DB::all('SELECT id, name, contact_name, mobile, commission_percent, status FROM merchants WHERE company_id = ? AND id > ? ORDER BY id LIMIT 2000', [$cid, $last]),
                'products' => DB::all('SELECT p.id, m.name AS merchant, p.name, p.sku, p.price, p.stock, p.status FROM products p JOIN merchants m ON m.id = p.merchant_id WHERE p.company_id = ? AND p.id > ? ORDER BY p.id LIMIT 2000', [$cid, $last]),
                'agents' => DB::all('SELECT id, name, business_name, mobile, phone, is_active FROM agents WHERE company_id = ? AND id > ? ORDER BY id LIMIT 2000', [$cid, $last]),
                default => throw new UserError('بخش نامعتبر است.'),
            };
            if (!$rows) {
                return;
            }
            foreach ($rows as $r) {
                $last = (int) $r['id'];
                yield match ($entity) {
                    'customers' => [$r['national_code'], $r['full_name'], $r['mobile'], (string) $r['credit_limit'], $st($r['status'])],
                    'loan-plans' => [$r['name'], (string) $r['months'], (string) $r['annual_rate_percent'], (string) $r['fee_percent'], (string) $r['min_amount'], (string) $r['max_amount'], $st($r['is_active'], '1')],
                    'merchants' => [$r['name'], (string) $r['contact_name'], (string) $r['mobile'], (string) $r['commission_percent'], $st($r['status'])],
                    'products' => [$r['merchant'], $r['name'], (string) $r['sku'], (string) $r['price'], (string) $r['stock'], $st($r['status'])],
                    'agents' => [$r['name'], (string) $r['business_name'], (string) $r['mobile'], (string) $r['phone'], $st($r['is_active'], '1')],
                };
            }
        }
    }

    public static function xlsxFile(string $entity, iterable $rows): string
    {
        $w = new SheetWriter(self::headers($entity), self::types($entity));
        foreach ($rows as $r) {
            $w->add($r);
        }
        return $w->finish(self::entities()[$entity]['label']);
    }

    /**
     * خواندن و (در صورت $apply) ثبت. جریانی و بدون سقف سطر؛ هر ۵۰۰ سطر سالم یک تراکنش.
     * @return array{fatal:?string,rows:int,ok:int,existing:int,bad:int,inserted:int,errors:list<array{0:int,1:string}>,header_note:string}
     */
    public static function process(string $entity, string $file, int $cid, bool $apply, ?string $errorCsv = null): array
    {
        @set_time_limit(0);
        @ignore_user_abort(true);
        $ent = self::entities()[$entity] ?? throw new UserError('بخش نامعتبر است.');
        $res = ['fatal' => null, 'rows' => 0, 'ok' => 0, 'existing' => 0, 'bad' => 0, 'inserted' => 0, 'errors' => [], 'header_note' => ''];
        $map = null;
        $state = self::state($entity, $cid);
        $batch = [];
        $errFh = $errorCsv ? fopen($errorCsv, 'wb') : null;
        if ($errFh) {
            fwrite($errFh, "\xEF\xBB\xBF");
            fputcsv($errFh, ['سطر', 'خطا', ...self::headers($entity)], ',', '"', '');
        }
        $flush = static function () use (&$batch, &$res, $apply, $entity, $cid): void {
            if ($apply && $batch) {
                $res['inserted'] += self::insertBatch($entity, $cid, $batch);
            }
            $batch = [];
        };
        try {
            foreach (SheetReader::rows($file) as $line => $cells) {
                if ($map === null) {
                    $map = self::mapHeader($ent['cols'], $cells);
                    $missing = array_filter($ent['cols'], static fn ($c) => $c[2] && !isset($map[$c[0]]));
                    if ($missing) {
                        $res['fatal'] = 'ستون‌های لازم در سطر عنوان پیدا نشد: ' . implode('، ', array_map(static fn ($c) => $c[1], $missing)) . '. از «فایل نمونه» استفاده کنید.';
                        return $res;
                    }
                    continue;
                }
                if (!array_filter($cells, static fn ($v) => $v !== '')) {
                    continue;
                }
                $res['rows']++;
                $get = static fn (string $k): string => isset($map[$k]) ? (string) ($cells[$map[$k]] ?? '') : '';
                [$data, $errs, $exists] = self::validate($entity, $get, $state, $cid, (int) $line);
                if ($exists) {
                    $res['existing']++;
                    continue;
                }
                if ($errs) {
                    $res['bad']++;
                    if (count($res['errors']) < 200) {
                        $res['errors'][] = [(int) $line, implode('؛ ', $errs)];
                    }
                    if ($errFh) {
                        fputcsv($errFh, [$line, implode('؛ ', $errs), ...array_map(static fn ($c) => $get($c[0]), $ent['cols'])], ',', '"', '');
                    }
                    continue;
                }
                $res['ok']++;
                $batch[] = $data;
                if (count($batch) >= self::BATCH) {
                    $flush();
                }
            }
            $flush();
        } finally {
            if ($errFh) {
                fclose($errFh);
            }
        }
        if ($map === null) {
            $res['fatal'] = 'فایل خالی است.';
        } elseif ($res['rows'] === 0) {
            $res['fatal'] = 'فایل هیچ سطر داده‌ای ندارد.';
        }
        if ($apply && $res['inserted'] > 0) {
            Audit::log('exchange.import', $entity, null, ['inserted' => $res['inserted'], 'bad' => $res['bad'], 'existing' => $res['existing']]);
        }
        return $res;
    }

    /** @param list<array> $cols @param list<string> $cells @return array<string,int> */
    private static function mapHeader(array $cols, array $cells): array
    {
        $norm = static fn (string $s): string => mb_strtolower(preg_replace('/[\s_\x{200C}\x{200B}()]+/u', '', trim(str_replace(['ي', 'ك'], ['ی', 'ک'], $s))) ?? '');
        $idx = [];
        foreach ($cells as $i => $h) {
            $idx[$norm((string) $h)] ??= $i;
        }
        $map = [];
        foreach ($cols as $c) {
            foreach ([$c[1], $c[0]] as $name) {
                if (isset($idx[$norm($name)])) {
                    $map[$c[0]] = $idx[$norm($name)];
                    break;
                }
            }
        }
        return $map;
    }

    /** وضعیت اولیه برای تشخیص تکراری بدون پرس‌وجوی جدا برای هر سطر */
    private static function state(string $entity, int $cid): array
    {
        $st = ['seen' => []];
        if (isset(self::entities()[$entity]['module'])) {
            $def = ModuleDefs::get(self::entities()[$entity]['module']) ?? [];
            return ['seen' => [], 'mod' => $def, 'cache' => [], 'db' => ModuleDefs::existingKeys($def, $cid)];
        }
        match ($entity) {
            'customers' => $st['db'] = array_flip(array_column(DB::all('SELECT national_code FROM customers WHERE company_id = ?', [$cid]), 'national_code')),
            'loan-plans' => $st['db'] = array_flip(array_map(static fn ($r) => mb_strtolower($r['name']) . '|' . $r['months'], DB::all('SELECT name, months FROM loan_plans WHERE company_id = ?', [$cid]))),
            'merchants' => $st['db'] = array_flip(array_map('mb_strtolower', array_column(DB::all('SELECT name FROM merchants WHERE company_id = ?', [$cid]), 'name'))),
            'products' => $st += [
                'merchants' => array_change_key_case(array_column(DB::all('SELECT id, name FROM merchants WHERE company_id = ?', [$cid]), 'id', 'name'), CASE_LOWER),
                'db' => array_flip(array_map(static fn ($r) => $r['merchant_id'] . '|' . mb_strtolower((string) ($r['sku'] !== null && $r['sku'] !== '' ? 'sku:' . $r['sku'] : 'n:' . $r['name'])), DB::all('SELECT merchant_id, sku, name FROM products WHERE company_id = ?', [$cid]))),
            ],
            'agents' => $st['db'] = array_flip(array_map('mb_strtolower', array_column(DB::all('SELECT name FROM agents WHERE company_id = ?', [$cid]), 'name'))),
            default => null,
        };
        return $st;
    }

    private static function num(string $s): ?int
    {
        $s = trim(strtr(Fields::digits($s), ['٬' => '', ',' => '', '،' => '', ' ' => '']));
        return $s === '' ? 0 : (preg_match('/^\d{1,15}$/', $s) ? (int) $s : null);
    }

    private static function dec(string $s): ?float
    {
        $s = trim(strtr(Fields::digits($s), ['٫' => '.', '/' => '.', ',' => '.', '٪' => '', '%' => '']));
        return $s === '' ? 0.0 : (preg_match('/^\d{1,3}(\.\d{1,4})?$/', $s) ? (float) $s : null);
    }

    private static function active(string $s, bool &$ok): int
    {
        $s = mb_strtolower(trim($s));
        $ok = true;
        if ($s === '' || in_array($s, ['فعال', 'active', '1', 'true', 'بله', 'yes'], true)) {
            return 1;
        }
        if (in_array($s, ['غیرفعال', 'غیر فعال', 'مسدود', 'disabled', 'blocked', 'inactive', '0', 'false', 'خیر', 'no'], true)) {
            return 0;
        }
        $ok = false;
        return 1;
    }

    private static function mobile(string $s): string
    {
        $d = preg_replace('/\D+/', '', Fields::digits($s)) ?? '';
        if (str_starts_with($d, '0098')) {
            $d = '0' . substr($d, 4);
        } elseif (str_starts_with($d, '98') && strlen($d) === 12) {
            $d = '0' . substr($d, 2);
        } elseif (strlen($d) === 10 && $d[0] === '9') {
            $d = '0' . $d;
        }
        return $d;
    }

    /** @return array{0:?array,1:list<string>,2:bool} [داده، خطاها، از قبل موجود] */
    private static function validate(string $entity, \Closure $get, array &$st, int $cid, int $line): array
    {
        if (isset($st['mod'])) {
            [$d, $errs] = ModuleDefs::clean($st['mod'], $get, $cid, $st['cache']);
            if ($errs) {
                return [null, $errs, false];
            }
            if (!empty($st['mod']['unique'])) {
                $k = mb_strtolower((string) $d[$st['mod']['unique']]);
                if (isset($st['db'][$k]) || isset($st['seen'][$k])) {
                    return [null, [], true];
                }
                $st['seen'][$k] = true;
            }
            return [$d, [], false];
        }
        $errs = [];
        $ok = true;
        $name = static fn (string $v): string => trim((string) preg_replace('/\s+/u', ' ', str_replace(['ي', 'ك'], ['ی', 'ک'], $v)));
        switch ($entity) {
            case 'customers':
                $nc = preg_replace('/\D/', '', Fields::digits($get('national_code'))) ?? '';
                if (strlen($nc) >= 8 && strlen($nc) < 10) {
                    $nc = str_pad($nc, 10, '0', STR_PAD_LEFT);
                }
                $full = $name($get('full_name'));
                $mob = self::mobile($get('mobile'));
                $lim = self::num($get('credit_limit'));
                $act = self::active(str_replace('مسدود', 'غیرفعال', $get('status')), $ok);
                if (!Validator::nationalCode($nc)) {
                    $errs[] = 'کد ملی نامعتبر';
                } elseif (isset($st['db'][$nc])) {
                    return [null, [], true];
                } elseif (isset($st['seen'][$nc])) {
                    $errs[] = 'کد ملی تکراری در فایل (سطر ' . $st['seen'][$nc] . ')';
                }
                if (mb_strlen($full) < 2 || mb_strlen($full) > 150) {
                    $errs[] = 'نام نامعتبر';
                }
                if (!Validator::mobile($mob)) {
                    $errs[] = 'موبایل نامعتبر';
                }
                if ($lim === null) {
                    $errs[] = 'سقف اعتبار نامعتبر';
                }
                if (!$ok) {
                    $errs[] = 'وضعیت نامعتبر (فعال/مسدود)';
                }
                if (!$errs) {
                    $st['seen'][$nc] = $line;
                    return [['national_code' => $nc, 'full_name' => $full, 'mobile' => $mob, 'credit_limit' => (int) $lim, 'status' => $act ? 'active' : 'blocked'], [], false];
                }
                return [null, $errs, false];
            case 'loan-plans':
                $n = $name($get('name'));
                $months = self::num($get('months'));
                $rate = self::dec($get('annual_rate_percent'));
                $fee = self::dec($get('fee_percent'));
                $min = self::num($get('min_amount'));
                $max = self::num($get('max_amount'));
                $act = self::active($get('status'), $ok);
                if ($n === '' || mb_strlen($n) > 150) {
                    $errs[] = 'نام طرح نامعتبر';
                }
                if ($months === null || $months < 1 || $months > 120) {
                    $errs[] = 'تعداد اقساط نامعتبر (۱ تا ۱۲۰)';
                }
                if ($rate === null || $rate > 100) {
                    $errs[] = 'نرخ سالانه نامعتبر';
                }
                if ($fee === null) {
                    $errs[] = 'کارمزد نامعتبر';
                }
                if ($min === null || $max === null || $min < 1 || $max < $min) {
                    $errs[] = 'حداقل/حداکثر مبلغ نامعتبر';
                }
                if (!$ok) {
                    $errs[] = 'وضعیت نامعتبر';
                }
                $k = mb_strtolower($n) . '|' . (int) $months;
                if (!$errs && isset($st['db'][$k])) {
                    return [null, [], true];
                }
                if (!$errs && isset($st['seen'][$k])) {
                    $errs[] = 'طرح تکراری در فایل (سطر ' . $st['seen'][$k] . ')';
                }
                if (!$errs) {
                    $st['seen'][$k] = $line;
                    return [['name' => $n, 'months' => (int) $months, 'rate' => $rate, 'fee' => $fee, 'min' => (int) $min, 'max' => (int) $max, 'active' => $act], [], false];
                }
                return [null, $errs, false];
            case 'merchants':
                $n = $name($get('name'));
                $mob = self::mobile($get('mobile'));
                $com = self::dec($get('commission_percent'));
                $act = self::active($get('status'), $ok);
                if ($n === '' || mb_strlen($n) > 150) {
                    $errs[] = 'نام فروشنده نامعتبر';
                }
                if ($mob !== '' && !Validator::mobile($mob)) {
                    $errs[] = 'موبایل نامعتبر';
                }
                if ($com === null || $com > 100) {
                    $errs[] = 'کارمزد نامعتبر';
                }
                if (!$ok) {
                    $errs[] = 'وضعیت نامعتبر';
                }
                $k = mb_strtolower($n);
                if (!$errs && isset($st['db'][$k])) {
                    return [null, [], true];
                }
                if (!$errs && isset($st['seen'][$k])) {
                    $errs[] = 'فروشنده‌ی تکراری در فایل (سطر ' . $st['seen'][$k] . ')';
                }
                if (!$errs) {
                    $st['seen'][$k] = $line;
                    return [['name' => $n, 'contact' => mb_substr($name($get('contact_name')), 0, 150), 'mobile' => $mob, 'commission' => $com, 'active' => $act], [], false];
                }
                return [null, $errs, false];
            case 'products':
                $m = mb_strtolower($name($get('merchant')));
                $n = $name($get('name'));
                $sku = mb_substr($name($get('sku')), 0, 60);
                $price = self::num($get('price'));
                $stock = self::num($get('stock'));
                $act = self::active($get('status'), $ok);
                if (!isset($st['merchants'][$m])) {
                    $errs[] = 'فروشنده‌ای با این نام ثبت نشده';
                }
                if ($n === '' || mb_strlen($n) > 190) {
                    $errs[] = 'نام کالا نامعتبر';
                }
                if ($price === null || $price < 1) {
                    $errs[] = 'قیمت نامعتبر';
                }
                if ($stock === null || $stock > 2000000000) {
                    $errs[] = 'موجودی نامعتبر';
                }
                if (!$ok) {
                    $errs[] = 'وضعیت نامعتبر';
                }
                $k = ($st['merchants'][$m] ?? 0) . '|' . ($sku !== '' ? 'sku:' . mb_strtolower($sku) : 'n:' . mb_strtolower($n));
                if (!$errs && isset($st['db'][$k])) {
                    return [null, [], true];
                }
                if (!$errs && isset($st['seen'][$k])) {
                    $errs[] = 'کالای تکراری در فایل (سطر ' . $st['seen'][$k] . ')';
                }
                if (!$errs) {
                    $st['seen'][$k] = $line;
                    return [['merchant_id' => (int) $st['merchants'][$m], 'name' => $n, 'sku' => $sku, 'price' => (int) $price, 'stock' => (int) $stock, 'active' => $act], [], false];
                }
                return [null, $errs, false];
            case 'agents':
                $n = $name($get('name'));
                $mob = self::mobile($get('mobile'));
                $phone = preg_replace('/[^\d+\-]/', '', Fields::digits($get('phone'))) ?? '';
                $act = self::active($get('status'), $ok);
                if (mb_strlen($n) < 2 || mb_strlen($n) > 120) {
                    $errs[] = 'نام نماینده نامعتبر';
                }
                if ($mob !== '' && !Validator::mobile($mob)) {
                    $errs[] = 'موبایل نامعتبر';
                }
                if (strlen($phone) > 20) {
                    $errs[] = 'تلفن نامعتبر';
                }
                if (!$ok) {
                    $errs[] = 'وضعیت نامعتبر';
                }
                $k = mb_strtolower($n);
                if (!$errs && isset($st['db'][$k])) {
                    return [null, [], true];
                }
                if (!$errs && isset($st['seen'][$k])) {
                    $errs[] = 'نماینده‌ی تکراری در فایل (سطر ' . $st['seen'][$k] . ')';
                }
                if (!$errs) {
                    $st['seen'][$k] = $line;
                    return [['name' => $n, 'business' => mb_substr($name($get('business_name')), 0, 190), 'mobile' => $mob, 'phone' => $phone, 'active' => $act], [], false];
                }
                return [null, $errs, false];
        }
        throw new UserError('بخش نامعتبر است.');
    }

    /** @param list<array<string,mixed>> $batch */
    private static function insertBatch(string $entity, int $cid, array $batch): int
    {
        return (int) DB::tx(static function () use ($entity, $cid, $batch): int {
            $now = date('Y-m-d H:i:s');
            foreach ($batch as $d) {
                if (isset(self::entities()[$entity]['module'])) {
                    ModuleDefs::insertRow(ModuleDefs::get(self::entities()[$entity]['module']) ?? [], $cid, $d, \App\Core\Auth::id());
                    continue;
                }
                switch ($entity) {
                    case 'customers':
                        $pending = $d['credit_limit'] > 0 && LimitRequestService::needsApproval($cid, 0, (int) $d['credit_limit']);
                        $id = DB::insert('INSERT INTO customers (company_id, national_code, full_name, mobile, credit_limit, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)', [$cid, $d['national_code'], $d['full_name'], $d['mobile'], $pending ? 0 : $d['credit_limit'], $d['status'], $now]);
                        if ($pending) {
                            LimitRequestService::change($cid, $id, 0, (int) $d['credit_limit'], \App\Core\Auth::id());
                        }
                        break;
                    case 'loan-plans':
                        DB::exec('INSERT INTO loan_plans (company_id, name, months, annual_rate_percent, fee_percent, min_amount, max_amount, is_active, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)', [$cid, $d['name'], $d['months'], $d['rate'], $d['fee'], $d['min'], $d['max'], $d['active'], $now]);
                        break;
                    case 'merchants':
                        DB::exec('INSERT INTO merchants (company_id, name, contact_name, mobile, commission_percent, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)', [$cid, $d['name'], $d['contact'] ?: null, $d['mobile'] ?: null, $d['commission'], $d['active'] ? 'active' : 'disabled', $now]);
                        break;
                    case 'products':
                        DB::exec('INSERT INTO products (company_id, merchant_id, name, sku, price, stock, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', [$cid, $d['merchant_id'], $d['name'], $d['sku'] !== '' ? $d['sku'] : null, $d['price'], $d['stock'], $d['active'] ? 'active' : 'disabled', $now]);
                        break;
                    case 'agents':
                        DB::exec('INSERT INTO agents (company_id, name, business_name, mobile, phone, is_active, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)', [$cid, $d['name'], $d['business'] ?: null, $d['mobile'] ?: null, $d['phone'] ?: null, $d['active'], $now]);
                        break;
                }
            }
            return count($batch);
        });
    }
}
