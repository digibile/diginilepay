<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database as DB;
use App\Core\Env;
use App\Core\Jalali;
use App\Core\UserError;
use App\Core\Validator;

/** داده‌ی صفحه‌ی عمومی: شرکت نمایش‌داده‌شده، طرح‌ها، فروشندگان، محاسبه‌ی قسط و ثبت درخواست اعتبار */
final class SiteService
{
    private const RATE_LIMIT_PER_HOUR = 5;

    /** خدمات معرفی‌شده در سایت؛ متن‌ها فقط قابلیت‌های واقعی سامانه را توصیف می‌کنند و نرخ/شرایط عددی از طرح‌های ثبت‌شده خوانده می‌شود. */
    public const SERVICES = [
        'installment' => ['title' => 'خرید اقساطی', 'icon' => 'cart', 'lead' => 'از فروشگاه‌های طرف قرارداد خرید کنید و مبلغ را در اقساط ماهانه بپردازید.',
            'points' => ['قسط و مجموع پرداختی پیش از ثبت درخواست قابل مشاهده است.', 'امکان پیش‌پرداخت برای کاهش مبلغ اقساط.', 'پیگیری وضعیت درخواست و اقساط در پورتال مشتریان.'], 'cta' => ['/catalog', 'مشاهده محصولات']],
        'loan' => ['title' => 'تسهیلات اعتباری', 'icon' => 'banknote', 'lead' => 'درخواست تسهیلات نقدی با جدول اقساط شفاف و نرخ مشخص هر طرح.',
            'points' => ['بازه‌ی مبلغ و نرخ هر طرح در صفحه‌ی اصلی اعلام می‌شود.', 'تصمیم نهایی پس از بررسی اطلاعات توسط کارشناس اعلام می‌شود.', 'پرداخت اقساط از کیف پول یا درگاه آنلاین.'], 'cta' => ['/#apply', 'ثبت درخواست اعتبار']],
        'wallet' => ['title' => 'کیف پول', 'icon' => 'wallet', 'lead' => 'شارژ کیف پول و پرداخت اقساط از آن، همراه با دفتر کامل تراکنش‌ها.',
            'points' => ['شارژ از طریق درگاه یا لینک پرداخت.', 'پرداخت قسط با یک کلیک از موجودی.', 'همه‌ی تراکنش‌ها در پورتال مشتری ثبت می‌شود.'], 'cta' => ['/portal', 'ورود به پورتال']],
        'early-settlement' => ['title' => 'تسویه‌ی زودهنگام', 'icon' => 'refresh', 'lead' => 'هر زمان بخواهید باقی‌مانده‌ی تسهیلات را تسویه کنید.',
            'points' => ['مبلغ تسویه پیش از پرداخت محاسبه و نمایش داده می‌شود.', 'سود اقساط آینده محاسبه نمی‌شود.', 'ثبت حسابداری و وضعیت وام به‌صورت خودکار انجام می‌شود.'], 'cta' => ['/portal', 'ورود به پورتال']],
    ];

    /** نشانی پایه برای canonical/sitemap: APP_URL، وگرنه میزبان درخواست (فقط اگر الگوی معتبر داشته باشد) */
    public static function baseUrl(): string
    {
        $u = rtrim((string) Env::get('APP_URL', ''), '/');
        if ($u !== '') {
            return $u;
        }
        $h = (string) ($_SERVER['HTTP_HOST'] ?? '');
        if (!preg_match('/^[a-z0-9.-]+(:\d{2,5})?$/i', $h)) {
            return '';
        }
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        return ($https ? 'https://' : 'http://') . $h;
    }

    /** @return array{id:int,name:string}|null */
    public static function company(): ?array
    {
        $code = Env::get('PUBLIC_COMPANY_CODE', '');
        if ($code) {
            $c = DB::one("SELECT id, COALESCE(NULLIF(brand_name, ''), name) AS name FROM companies WHERE code = ? AND status = 'active'", [$code]);
            if ($c) {
                return ['id' => (int) $c['id'], 'name' => $c['name']];
            }
        }
        $c = DB::one("SELECT c.id, COALESCE(NULLIF(c.brand_name, ''), c.name) AS name FROM companies c WHERE c.status = 'active'
                      AND EXISTS (SELECT 1 FROM loan_plans p WHERE p.company_id = c.id AND p.is_active = 1) ORDER BY c.id LIMIT 1");
        if (!$c) {
            // نصب تازه: هنوز طرح فعالی ثبت نشده؛ سایت عمومی با حالت «خالی» بالا می‌آید به‌جای 404
            $c = DB::one("SELECT id, COALESCE(NULLIF(brand_name, ''), name) AS name FROM companies WHERE status = 'active' ORDER BY id LIMIT 1");
        }
        return $c ? ['id' => (int) $c['id'], 'name' => $c['name']] : null;
    }

    /** @return list<array<string,mixed>> */
    public static function plans(int $cid): array
    {
        $plans = DB::all('SELECT id, name, months, annual_rate_percent, fee_percent, min_amount, max_amount FROM loan_plans WHERE company_id = ? AND is_active = 1 ORDER BY months, id', [$cid]);
        foreach ($plans as &$p) {
            $p['sample'] = self::monthly((int) $p['min_amount'], (int) $p['months'], (float) $p['annual_rate_percent']);
        }
        return $plans;
    }

    /** @return list<array<string,mixed>> */
    public static function merchants(int $cid, int $limit = 8): array
    {
        return DB::all(
            "SELECT m.id, m.name, (SELECT COUNT(*) FROM products p WHERE p.merchant_id = m.id AND p.status = 'active' AND p.stock > 0) AS products
             FROM merchants m WHERE m.company_id = ? AND m.status = 'active' ORDER BY products DESC, m.id LIMIT " . (int) $limit,
            [$cid]
        );
    }

    /** @param list<array<string,mixed>> $plans @return list<array<string,mixed>> */
    public static function products(int $cid, array $plans, int $limit = 8): array
    {
        $rows = DB::all(
            "SELECT p.id, p.name, p.price, m.name AS merchant FROM products p JOIN merchants m ON m.id = p.merchant_id
             WHERE p.company_id = ? AND p.status = 'active' AND p.stock > 0 AND m.status = 'active' ORDER BY p.id DESC LIMIT " . (int) $limit,
            [$cid]
        );
        $imgs = MediaService::urls($cid, 'product', array_map('intval', array_column($rows, 'id')));
        foreach ($rows as &$r) {
            $r['image'] = $imgs[(int) $r['id']] ?? null;
            $r['plan'] = null;
            foreach (array_reverse($plans) as $pl) { // طولانی‌ترین طرح مناسب
                if ((int) $r['price'] >= (int) $pl['min_amount'] && (int) $r['price'] <= (int) $pl['max_amount']) {
                    $r['plan'] = $pl;
                    $r['monthly'] = self::monthly((int) $r['price'], (int) $pl['months'], (float) $pl['annual_rate_percent']);
                    break;
                }
            }
        }
        return $rows;
    }

    public static function monthly(int $principal, int $months, float $rate): int
    {
        $s = LoanCalculator::schedule($principal, $months, $rate, date('Y-m-d'));
        return (int) $s[0]['amount'];
    }

    /** @return array<string,mixed> نتیجه‌ی محاسبه یا ['error' => پیام] */
    public static function quote(int $cid, int $planId, int $amount, int $down = 0): array
    {
        $price = $amount;
        if ($down < 0 || $down >= $amount) {
            return ['error' => 'پیش‌پرداخت باید کمتر از مبلغ کالا باشد.'];
        }
        $amount -= $down;
        $p = DB::one('SELECT id, name, months, annual_rate_percent, fee_percent, min_gap_days, min_amount, max_amount FROM loan_plans WHERE id = ? AND company_id = ? AND is_active = 1', [$planId, $cid]);
        if (!$p) {
            return ['error' => 'طرح انتخاب‌شده معتبر نیست.'];
        }
        if ($amount < (int) $p['min_amount'] || $amount > (int) $p['max_amount']) {
            return ['error' => 'مبلغ برای این طرح باید بین ' . money((int) $p['min_amount']) . ' و ' . money((int) $p['max_amount']) . ' باشد.'];
        }
        $today = date('Y-m-d');
        $sch = LoanCalculator::schedule($amount, (int) $p['months'], (float) $p['annual_rate_percent'], $today, (int) ($p['min_gap_days'] ?? 0));
        $t = LoanCalculator::totals($sch);
        $fee = LoanCalculator::fee($amount, (float) $p['fee_percent']);
        return [
            'price' => money($price), 'down' => money($down), 'financed' => money($amount),
            'plan' => $p['name'], 'expires_at' => date('c', time() + 900), 'quote_id' => substr(hash_hmac('sha256', $planId . '|' . $price . '|' . $down . '|' . intdiv(time(), 900), (string) Env::get('APP_KEY', 'site')), 0, 12),
            'monthly' => money((int) $sch[0]['amount']),
            'interest' => money((int) $t['interest']),
            'fee' => money($fee),
            'total' => money((int) $t['payable'] + $fee),
            'months' => fa((string) $p['months']),
            'first_due' => Jalali::format($sch[0]['due_date']),
            'rows' => array_map(static fn ($r) => ['seq' => fa((string) $r['seq']), 'due' => Jalali::format($r['due_date']), 'amount' => money((int) $r['amount'])], $sch),
        ];
    }

    /** @param array<string,string> $in */
    public static function createLead(int $cid, array $in, string $ip): int
    {
        $name = trim((string) preg_replace('/\s+/u', ' ', $in['full_name'] ?? ''));
        $mobile = $in['mobile'] ?? '';
        $nc = $in['national_code'] ?? '';
        $amountRaw = $in['requested_amount'] ?? '';
        $planId = (int) ($in['plan_id'] ?? 0);
        $msg = trim($in['message'] ?? '');
        if (mb_strlen($name) < 3) {
            throw new UserError('نام و نام خانوادگی را وارد کنید.');
        }
        if (!Validator::mobile($mobile)) {
            throw new UserError('شماره موبایل باید با 09 شروع شود و 11 رقم باشد.');
        }
        if ($nc !== '' && !Validator::nationalCode($nc)) {
            throw new UserError('کد ملی معتبر نیست.');
        }
        $amount = null;
        if (preg_replace('/\D/', '', $amountRaw) !== '') {
            $amount = Validator::amount($amountRaw) ?? throw new UserError('مبلغ درخواستی معتبر نیست.');
        }
        if ($planId && !DB::scalar('SELECT id FROM loan_plans WHERE id = ? AND company_id = ? AND is_active = 1', [$planId, $cid])) {
            $planId = 0;
        }
        $since = date('Y-m-d H:i:s', time() - 3600);
        if ((int) DB::scalar('SELECT COUNT(*) FROM leads WHERE ip = ? AND created_at >= ?', [$ip, $since]) >= self::RATE_LIMIT_PER_HOUR) {
            throw new UserError('تعداد درخواست‌ها از این شبکه زیاد است؛ کمی بعد دوباره تلاش کنید.');
        }
        if (DB::scalar("SELECT id FROM leads WHERE company_id = ? AND mobile = ? AND status = 'new' AND created_at >= ?", [$cid, $mobile, date('Y-m-d H:i:s', time() - 86400)])) {
            throw new UserError('درخواست شما قبلاً ثبت شده و در انتظار بررسی است.');
        }
        $leadId = DB::insert(
            'INSERT INTO leads (company_id, full_name, mobile, national_code, requested_amount, plan_id, message, status, ip, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$cid, $name, $mobile, $nc !== '' ? $nc : null, $amount, $planId ?: null, $msg !== '' ? mb_substr($msg, 0, 500) : null, 'new', $ip, date('Y-m-d H:i:s')]
        );
        MessengerService::alert((int) $cid, 'lead', 'سرنخ جدید #' . $leadId . ' از فرم سایت — /leads/' . $leadId);
        return $leadId;
    }

    /** داده‌ی مشترک هدر/فوتر صفحات عمومی */
    public static function layout(?array $company): array
    {
        $cid = $company['id'] ?? 0;
        return [
            'brand' => $company['name'] ?? 'دیجی بایل پی',
            'contact' => SiteContent::get($cid),
            'loggedIn' => \App\Core\Auth::check(),
            'logo' => $company ? MediaService::url($cid, 'logo') : null,
            'categories' => $company ? self::categories($cid) : [],
            'merchants' => $company ? self::merchants($cid, 1) : [],
        ];
    }

    /** @return list<array<string,mixed>> */
    public static function categories(int $cid): array
    {
        return DB::all(
            "SELECT c.id, c.name, c.icon, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.status = 'active' AND p.stock > 0) AS products
             FROM categories c WHERE c.company_id = ? ORDER BY c.sort_order, c.id",
            [$cid]
        );
    }

    /** @return list<string> */
    public static function cities(int $cid): array
    {
        return array_column(DB::all("SELECT DISTINCT city FROM merchants WHERE company_id = ? AND status = 'active' AND city IS NOT NULL AND city <> '' ORDER BY city", [$cid]), 'city');
    }

    /** @return array{rows:list<array<string,mixed>>,total:int} */
    public static function shops(int $cid, string $q, string $city, string $kind, int $limit, int $offset): array
    {
        $where = "m.company_id = ? AND m.status = 'active'";
        $par = [$cid];
        if ($q !== '') {
            $where .= ' AND (m.name LIKE ? OR m.description LIKE ?)';
            $par[] = '%' . $q . '%';
            $par[] = '%' . $q . '%';
        }
        if ($city !== '') {
            $where .= ' AND m.city = ?';
            $par[] = $city;
        }
        if (in_array($kind, ['online', 'instore'], true)) {
            $where .= " AND (m.kind = ? OR m.kind = 'both')";
            $par[] = $kind;
        }
        $total = (int) DB::scalar("SELECT COUNT(*) FROM merchants m WHERE $where", $par);
        $rows = DB::all(
            "SELECT m.id, m.name, m.city, m.kind, m.address, m.description,
                    (SELECT COUNT(*) FROM products p WHERE p.merchant_id = m.id AND p.status = 'active' AND p.stock > 0) AS products
             FROM merchants m WHERE $where ORDER BY products DESC, m.id LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset,
            $par
        );
        return ['rows' => $rows, 'total' => $total];
    }

    public static function shop(int $cid, int $id): ?array
    {
        return DB::one("SELECT id, name, city, kind, address, description FROM merchants WHERE id = ? AND company_id = ? AND status = 'active'", [$id, $cid]);
    }

    public static function kindLabel(string $k): string
    {
        return ['online' => 'آنلاین', 'instore' => 'حضوری', 'both' => 'آنلاین و حضوری'][$k] ?? 'آنلاین';
    }

    /**
     * جست‌وجو/فیلتر کاتالوگ.
     * @param array{q?:string,cat?:int,merchant?:int,min?:int,max?:int,sort?:string,stock?:bool} $f
     * @return array{rows:list<array<string,mixed>>,total:int}
     */
    public static function catalog(int $cid, array $f, array $plans, int $limit, int $offset): array
    {
        $where = "p.company_id = ? AND p.status = 'active' AND m.status = 'active'";
        $par = [$cid];
        if (!empty($f['stock'])) {
            $where .= ' AND p.stock > 0';
        }
        if (($f['q'] ?? '') !== '') {
            $where .= ' AND (p.name LIKE ? OR p.sku LIKE ? OR m.name LIKE ?)';
            array_push($par, '%' . $f['q'] . '%', '%' . $f['q'] . '%', '%' . $f['q'] . '%');
        }
        if (!empty($f['cat'])) {
            $where .= ' AND p.category_id = ?';
            $par[] = (int) $f['cat'];
        }
        if (!empty($f['merchant'])) {
            $where .= ' AND p.merchant_id = ?';
            $par[] = (int) $f['merchant'];
        }
        if (!empty($f['min'])) {
            $where .= ' AND p.price >= ?';
            $par[] = (int) $f['min'];
        }
        if (!empty($f['max'])) {
            $where .= ' AND p.price <= ?';
            $par[] = (int) $f['max'];
        }
        $order = ['price_asc' => 'p.price ASC, p.id DESC', 'price_desc' => 'p.price DESC, p.id DESC'][$f['sort'] ?? ''] ?? 'p.id DESC';
        $total = (int) DB::scalar("SELECT COUNT(*) FROM products p JOIN merchants m ON m.id = p.merchant_id WHERE $where", $par);
        $rows = DB::all(
            "SELECT p.id, p.name, p.price, p.stock, p.merchant_id, m.name AS merchant FROM products p JOIN merchants m ON m.id = p.merchant_id
             WHERE $where ORDER BY $order LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset,
            $par
        );
        return ['rows' => self::decorate($cid, $rows, $plans), 'total' => $total];
    }

    /** تصویر و کمترین قسط ماهانه‌ی طرح مناسب را به ردیف‌های محصول اضافه می‌کند. */
    public static function decorate(int $cid, array $rows, array $plans): array
    {
        $imgs = MediaService::urls($cid, 'product', array_map('intval', array_column($rows, 'id')));
        foreach ($rows as &$r) {
            $r['image'] = $imgs[(int) $r['id']] ?? null;
            $r['plan'] = null;
            foreach (array_reverse($plans) as $pl) {
                if ((int) $r['price'] >= (int) $pl['min_amount'] && (int) $r['price'] <= (int) $pl['max_amount']) {
                    $r['plan'] = $pl;
                    $r['monthly'] = self::monthly((int) $r['price'], (int) $pl['months'], (float) $pl['annual_rate_percent']);
                    break;
                }
            }
        }
        return $rows;
    }

    public static function product(int $cid, int $id): ?array
    {
        $p = DB::one(
            "SELECT p.id, p.name, p.sku, p.price, p.stock, p.status, p.category_id, p.merchant_id, m.name AS merchant, m.status AS merchant_status, m.city, c.name AS category
             FROM products p JOIN merchants m ON m.id = p.merchant_id LEFT JOIN categories c ON c.id = p.category_id
             WHERE p.id = ? AND p.company_id = ?",
            [$id, $cid]
        );
        if ($p) {
            $p['image'] = MediaService::url($cid, 'product', $id);
        }
        return $p;
    }

    /** @return array{products:list<array<string,mixed>>,shops:list<array<string,mixed>>} */
    public static function search(int $cid, string $q, array $plans): array
    {
        $c = self::catalog($cid, ['q' => $q, 'stock' => true], $plans, 8, 0);
        return ['products' => $c['rows'], 'shops' => self::shops($cid, $q, '', '', 6, 0)['rows'], 'total' => $c['total']];
    }

    /** طرح‌های واجد شرایط یک مبلغ همراه با نتیجه‌ی محاسبه (پیش‌پرداخت اختیاری) */
    public static function eligibleQuotes(int $cid, int $price, int $down, array $plans): array
    {
        $out = [];
        foreach ($plans as $pl) {
            $q = self::quote($cid, (int) $pl['id'], $price, $down);
            if (!isset($q['error'])) {
                $out[] = ['plan' => $pl, 'quote' => $q];
            }
        }
        return $out;
    }

    /** @param array<string,string> $in */
    public static function createMerchantRequest(int $cid, array $in, string $ip): int
    {
        $biz = trim((string) preg_replace('/\s+/u', ' ', $in['business_name'] ?? ''));
        $contact = trim((string) preg_replace('/\s+/u', ' ', $in['contact_name'] ?? ''));
        $mobile = $in['mobile'] ?? '';
        $kind = in_array($in['kind'] ?? '', ['online', 'instore', 'both'], true) ? $in['kind'] : 'online';
        $site = trim($in['website'] ?? '');
        if (mb_strlen($biz) < 2) {
            throw new UserError('نام کسب‌وکار را وارد کنید.');
        }
        if (mb_strlen($contact) < 3) {
            throw new UserError('نام و نام خانوادگی رابط را وارد کنید.');
        }
        if (!Validator::mobile($mobile)) {
            throw new UserError('شماره موبایل باید با 09 شروع شود و 11 رقم باشد.');
        }
        if ($site !== '' && !preg_match('#^(https?://)?[\w.-]+\.[a-z]{2,}(/\S*)?$#iu', $site)) {
            throw new UserError('نشانی وب‌سایت معتبر نیست.');
        }
        if ((int) DB::scalar('SELECT COUNT(*) FROM merchant_requests WHERE ip = ? AND created_at >= ?', [$ip, date('Y-m-d H:i:s', time() - 3600)]) >= self::RATE_LIMIT_PER_HOUR) {
            throw new UserError('تعداد درخواست‌ها از این شبکه زیاد است؛ کمی بعد دوباره تلاش کنید.');
        }
        if (DB::scalar("SELECT id FROM merchant_requests WHERE company_id = ? AND mobile = ? AND status = 'new' AND created_at >= ?", [$cid, $mobile, date('Y-m-d H:i:s', time() - 86400)])) {
            throw new UserError('درخواست شما قبلاً ثبت شده و در انتظار بررسی است.');
        }
        return DB::insert(
            'INSERT INTO merchant_requests (company_id, business_name, contact_name, mobile, city, kind, website, message, status, ip, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$cid, mb_substr($biz, 0, 150), mb_substr($contact, 0, 150), $mobile, ($c = mb_substr(trim($in['city'] ?? ''), 0, 60)) !== '' ? $c : null, $kind, $site !== '' ? mb_substr($site, 0, 190) : null,
                ($m = mb_substr(trim($in['message'] ?? ''), 0, 500)) !== '' ? $m : null, 'new', $ip, date('Y-m-d H:i:s')]
        );
    }
}
