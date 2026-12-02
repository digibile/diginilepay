<?php
declare(strict_types=1);

// داده نمونهٔ واقعی (۱۰ رکورد در هر بخش) برای شرکت «دیجی بایل پی». فقط برای محیط آزمایشی/نمایشی.
// اجرا: php bin/seed-demo.php   (پس از seed.php؛ اگر مشتری از قبل وجود داشته باشد اجرا نمی‌شود)
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database as DB;
use App\Services\Accounting;
use App\Services\ChequeService;
use App\Services\LoanService;
use App\Services\NotificationService;
use App\Services\PaymentLinkService;

$cid = (int) DB::scalar("SELECT id FROM companies WHERE code = 'DBP'");
if (!$cid) {
    fwrite(STDERR, "ابتدا php bin/seed.php را اجرا کنید.\n");
    exit(1);
}
if (!in_array('--force', $argv ?? [], true) && (int) DB::scalar('SELECT COUNT(*) FROM customers WHERE company_id = ?', [$cid]) > 0) {
    fwrite(STDERR, "برای این شرکت از قبل مشتری ثبت شده؛ داده نمونه ساخته نشد.\n");
    exit(1);
}
$uid = (int) DB::scalar('SELECT id FROM users WHERE company_id = ? ORDER BY id LIMIT 1', [$cid]);
$now = date('Y-m-d H:i:s');
$day = static fn (int $d): string => date('Y-m-d', strtotime(($d >= 0 ? '+' : '') . $d . ' days'));

$names = ['علی رضایی', 'مریم حسینی', 'محمد کریمی', 'زهرا احمدی', 'حسین موسوی', 'فاطمه جعفری', 'رضا نوری', 'سارا قاسمی', 'امیر صادقی', 'نرگس باقری'];
$prefix = ['0012', '0023', '0034', '0045', '0056', '0067', '0078', '0089', '0091', '0102'];
$customers = [];
foreach ($names as $i => $n) {
    $nc = $prefix[$i] . str_pad((string) (345671 + $i * 7), 6, '0', STR_PAD_LEFT);
    $customers[] = DB::insert(
        'INSERT INTO customers (company_id, national_code, full_name, mobile, credit_limit, wallet_balance, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [$cid, substr($nc, 0, 10), $n, '0912' . str_pad((string) (3000101 + $i * 1111), 7, '0', STR_PAD_LEFT), (20 + $i * 5) * 10000000, $i % 3 === 0 ? 5000000 * ($i + 1) : 0, $i === 9 ? 'blocked' : 'active', date('Y-m-d H:i:s', strtotime('-' . (60 - $i * 5) . ' days'))]
    );
}

// پروفایل کامل نمونه برای مشتریان
$cities = [['تهران', 'تهران'], ['اصفهان', 'اصفهان'], ['فارس', 'شیراز'], ['خراسان رضوی', 'مشهد'], ['آذربایجان شرقی', 'تبریز']];
foreach ($customers as $i => $cuId) {
    [$prov, $city] = $cities[$i % 5];
    DB::exec('UPDATE customers SET customer_type = ?, father_name = ?, birth_date = ?, gender = ?, marital = ?, education = ?, email = ?, province = ?, city = ?, address = ?, postal_code = ?, employment_type = ?, job_title = ?, monthly_income = ?, bank_name = ?, emergency_name = ?, emergency_mobile = ?, emergency_relation = ? WHERE id = ?',
        ['real', 'محمود', (1360 + $i) > 0 ? sprintf('%04d-%02d-%02d', 1981 + $i, 3 + $i % 9, 10 + $i) : null, $i % 2 ? 'female' : 'male', $i % 3 ? 'married' : 'single', ['diploma', 'bachelor', 'master'][$i % 3],
            'customer' . ($i + 1) . '@example.com', $prov, $city, 'خیابان نمونه، پلاک ' . (10 + $i), '1' . str_pad((string) (234567 + $i), 9, '0', STR_PAD_LEFT), ['employee', 'self', 'business'][$i % 3], ['کارشناس', 'مدیر فروش', 'حسابدار'][$i % 3],
            (30 + $i * 5) * 1000000, ['ملت', 'ملی', 'صادرات'][$i % 3], 'مخاطب ' . ($i + 1), '0919' . str_pad((string) (1000100 + $i * 321), 7, '0', STR_PAD_LEFT), 'خانواده', $cuId]);
}

$mdata = [['دیجی‌کالا مرکزی', 'کیوان عباسی', 3.5], ['فروشگاه لوازم خانگی پارس', 'بهمن شریفی', 4.0], ['موبایل سنتر تهران', 'پویا فرهادی', 2.5], ['مبل‌ایران', 'سمانه رحیمی', 5.0], ['کامپیوتر آریا', 'آرش منصوری', 3.0],
    ['فرش دستباف کاشان', 'مهدی طاهری', 4.5], ['لوازم یدکی نوین', 'حمید صالحی', 3.0], ['طلا و جواهر سپهر', 'شیرین کاظمی', 2.0], ['پوشاک مدرن', 'الهام ستاری', 6.0], ['ورزش و سلامت آرمان', 'کاوه یزدانی', 3.5]];
$merchants = [];
foreach ($mdata as $i => [$n, $c, $p]) {
    $merchants[] = DB::insert('INSERT INTO merchants (company_id, name, contact_name, mobile, commission_percent, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$cid, $n, $c, '0935' . str_pad((string) (1200100 + $i * 777), 7, '0', STR_PAD_LEFT), (string) $p, 'active', $now]);
}

$pdata = [['گوشی سامسونگ Galaxy A55', 'SM-A55', 189000000], ['یخچال ساید بای ساید', 'RF-SBS', 420000000], ['لپ‌تاپ ایسوس Vivobook', 'AS-VB15', 350000000], ['مبل راحتی ۷ نفره', 'MB-7', 260000000], ['ماشین لباسشویی ۸ کیلویی', 'WM-8', 175000000],
    ['تلویزیون ۵۵ اینچ 4K', 'TV-55', 230000000], ['فرش ۹ متری طرح افشان', 'FR-9', 310000000], ['دوچرخه کوهستان', 'BK-MT', 85000000], ['جاروبرقی رباتیک', 'RV-01', 120000000], ['ست کامل دمبل ورزشی', 'DB-SET', 45000000]];
$products = [];
foreach ($pdata as $i => [$n, $sku, $price]) {
    $products[] = DB::insert('INSERT INTO products (company_id, merchant_id, name, sku, price, stock, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', [$cid, $merchants[$i], $n, $sku, $price, 10 + $i * 3, 'active', $now]);
}

// دسته‌بندی، شهر و نوع فروشگاه (برای کاتالوگ عمومی)
$catNames = [['موبایل و تبلت', 'mobile'], ['لوازم خانگی', 'home'], ['کامپیوتر و لپ‌تاپ', 'box'], ['مبلمان و دکوراسیون', 'home'], ['صوتی و تصویری', 'tag'], ['فرش و کفپوش', 'box'], ['خودرو و ابزار', 'cart'], ['طلا و جواهر', 'banknote'], ['پوشاک', 'tag'], ['ورزش و سلامت', 'box']];
$catIds = [];
foreach ($catNames as $i => [$cn, $ci]) {
    $catIds[] = DB::insert('INSERT INTO categories (company_id, name, icon, sort_order) VALUES (?, ?, ?, ?)', [$cid, $cn, $ci, $i + 1]);
}
$prodCat = [0, 1, 2, 3, 1, 4, 5, 8, 1, 9];
foreach ($products as $i => $pid) {
    DB::exec('UPDATE products SET category_id = ? WHERE id = ?', [$catIds[$prodCat[$i]], $pid]);
}
$cities = ['تهران', 'اصفهان', 'مشهد', 'شیراز', 'تبریز', 'کاشان', 'تهران', 'یزد', 'رشت', 'کرج'];
$kinds = ['online', 'both', 'instore', 'both', 'online', 'instore', 'online', 'instore', 'both', 'online'];
foreach ($merchants as $i => $mid) {
    DB::exec('UPDATE merchants SET city = ?, kind = ?, address = ?, description = ? WHERE id = ?',
        [$cities[$i], $kinds[$i], $kinds[$i] === 'online' ? null : $cities[$i] . '، خیابان اصلی، پلاک ' . (10 + $i * 7), 'عرضه‌ی کالای اصل با گارانتی و امکان خرید اقساطی.', $mid]);
}
$mreq = [['کافه کتاب نگین', 'online'], ['لوازم ورزشی اوج', 'instore'], ['دیجیتال پارس', 'both']];
foreach ($mreq as $i => [$bn, $bk]) {
    DB::insert('INSERT INTO merchant_requests (company_id, business_name, contact_name, mobile, city, kind, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', [$cid, $bn, 'رابط ' . $bn, '0912' . str_pad((string) (7000100 + $i * 321), 7, '0', STR_PAD_LEFT), $cities[$i], $bk, 'new', $now]);
}

$plans = DB::all('SELECT * FROM loan_plans WHERE company_id = ? AND is_active = 1 ORDER BY id', [$cid]);
if (count($plans) < 3) {
    foreach ([['اقساط ۳ ماهه', 3, 18, 1], ['اقساط ۶ ماهه', 6, 22, 1.5], ['اقساط ۱۲ ماهه', 12, 26, 2]] as [$pn, $m, $r, $f]) {
        DB::insert('INSERT INTO loan_plans (company_id, name, months, annual_rate_percent, fee_percent, min_amount, max_amount, is_active, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?)', [$cid, $pn, $m, (string) $r, (string) $f, 10000000, 1000000000, $now]);
    }
    $plans = DB::all('SELECT * FROM loan_plans WHERE company_id = ? AND is_active = 1 ORDER BY id', [$cid]);
}

// ۱۰ تسهیلات/سفارش اقساطی: وضعیت‌های متنوع؛ چند قسط پرداخت‌شده و معوق
$loans = [];
for ($i = 0; $i < 10; $i++) {
    $plan = $plans[$i % count($plans)];
    $total = $pdata[$i][2];
    DB::tx(function () use ($cid, $i, $customers, $merchants, $products, $pdata, $plan, $total, $uid, $now, &$loans) {
        $loanId = LoanService::createPending($cid, $customers[$i], $plan, $total, $uid);
        $commission = (int) round($total * (float) DB::scalar('SELECT commission_percent FROM merchants WHERE id = ?', [$merchants[$i]]) / 100);
        $oid = DB::insert('INSERT INTO orders (company_id, merchant_id, customer_id, payment_type, total, commission_amount, loan_id, status, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$cid, $merchants[$i], $customers[$i], 'installment', $total, $commission, $loanId, 'pending', $uid, $now]);
        DB::exec('INSERT INTO order_items (order_id, product_id, name, unit_price, qty) VALUES (?, ?, ?, ?, 1)', [$oid, $products[$i], $pdata[$i][0], $total]);
        DB::exec('UPDATE products SET stock = stock - 1 WHERE id = ?', [$products[$i]]);
        $loans[] = $loanId;
    });
}
foreach ($loans as $i => $lid) {
    $loan = DB::one('SELECT * FROM loans WHERE id = ?', [$lid]);
    if ($i === 8) {
        continue;                                   // در انتظار تأیید
    }
    if ($i === 9) {
        LoanService::reject($loan, $uid, 'مدارک تکمیل نیست');
        continue;
    }
    DB::tx(fn () => LoanService::activate($loan, $uid));
    // قسط اول: ۰–۳ مورد پرداخت‌شده؛ برای چند وام قسط اول معوق
    $insts = DB::all('SELECT * FROM installments WHERE loan_id = ? ORDER BY seq', [$lid]);
    $paidCount = $i % 4;
    foreach ($insts as $k => $ins) {
        if ($k < $paidCount) {
            DB::exec("UPDATE installments SET paid_amount = amount, status = 'paid', paid_at = ?, due_date = ? WHERE id = ?", [$now, $day(-30 * ($paidCount - $k) - 5), $ins['id']]);
        } elseif ($k === $paidCount && $i % 3 !== 0) {
            DB::exec('UPDATE installments SET due_date = ? WHERE id = ?', [$day(-(3 + $i * 2)), $ins['id']]);   // معوق
        }
    }
    if ($i === 7) {
        foreach ($insts as $ins) {
            DB::exec("UPDATE installments SET paid_amount = amount, status = 'paid', paid_at = ? WHERE id = ?", [$now, $ins['id']]);
        }
        DB::exec("UPDATE loans SET status = 'closed' WHERE id = ?", [$lid]);
    }
}

// میز وصول: پرونده برای مشتریان معوق + پیگیری/قول پرداخت
\App\Services\CollectionCaseService::generate($cid, $uid);
foreach (DB::all("SELECT id, customer_id FROM collection_cases WHERE company_id = ? ORDER BY id", [$cid]) as $k => $case) {
    $inst = DB::one("SELECT i.id FROM installments i JOIN loans l ON l.id = i.loan_id WHERE l.customer_id = ? AND i.status <> 'paid' ORDER BY i.due_date LIMIT 1", [$case['customer_id']]);
    if (!$inst) { continue; }
    DB::exec('UPDATE collection_cases SET stage = ?, assigned_to = ?, next_action_date = ? WHERE id = ?', [['soft', 'hard', 'soft', 'legal'][$k % 4], $uid, $day($k % 3 - 1), $case['id']]);
    DB::insert('INSERT INTO collection_notes (company_id, installment_id, user_id, note, case_id, created_at) VALUES (?, ?, ?, ?, ?, ?)', [$cid, $inst['id'], $uid, 'تماس اول: مشتری وعده پرداخت داد.', $case['id'], date('Y-m-d H:i:s', strtotime('-5 days'))]);
    if ($k % 2 === 0) {
        DB::insert('INSERT INTO collection_notes (company_id, installment_id, user_id, note, promise_date, promise_amount, promise_status, case_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$cid, $inst['id'], $uid, 'قول پرداخت ثبت شد.', $day($k % 4 === 0 ? -2 : 4), 5000000, 'open', $case['id'], date('Y-m-d H:i:s', strtotime('-2 days'))]);
    }
}
\App\Services\CollectionCaseService::evaluatePromises($cid);

// ۱۰ سفارش نقدی کامل (علاوه بر ۱۰ سفارش اقساطی)
for ($i = 0; $i < 10; $i++) {
    $price = $pdata[($i + 3) % 10][2] / 10;
    $total = (int) $price;
    $oid = DB::insert('INSERT INTO orders (company_id, merchant_id, customer_id, payment_type, total, commission_amount, status, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$cid, $merchants[($i + 3) % 10], $customers[$i], 'cash', $total, (int) round($total * 0.03), 'confirmed', $uid, date('Y-m-d H:i:s', strtotime("-$i days"))]);
    DB::exec('INSERT INTO order_items (order_id, product_id, name, unit_price, qty) VALUES (?, ?, ?, ?, 1)', [$oid, $products[($i + 3) % 10], $pdata[($i + 3) % 10][0], $total]);
}

// ۱۰ چک (۵ دریافتی، ۵ صادره)
$counter = (int) DB::scalar("SELECT id FROM accounts WHERE company_id = ? AND code = ?", [$cid, Accounting::MERCHANT]);
$banks = ['ملی', 'ملت', 'صادرات', 'پاسارگاد', 'سامان'];
for ($i = 0; $i < 10; $i++) {
    ChequeService::register($cid, [
        'direction' => $i < 5 ? 'received' : 'issued', 'cheque_no' => (string) (770100 + $i * 13), 'bank_name' => $banks[$i % 5],
        'amount' => (30 + $i * 12) * 1000000, 'issue_date' => $day(-20 + $i), 'due_date' => $day($i * 6 - 12), 'party' => $names[$i],
        'detail_id' => null, 'counter_account_id' => $counter, 'bank_account_id' => null, 'description' => 'بابت اقساط و تسویه فاکتور',
    ], $uid);
}

// ۱۰ سند دستی (هزینه‌ها)
$costs = [['اجاره دفتر', 85000000], ['حقوق کارکنان', 240000000], ['تبلیغات اینترنتی', 36000000], ['هزینه پیامک', 8500000], ['اینترنت و دامنه', 12000000], ['تعمیرات تجهیزات', 21000000], ['حق‌الزحمه حسابداری', 30000000], ['ملزومات اداری', 9500000], ['آب و برق', 7400000], ['بیمه و مالیات', 54000000]];
foreach ($costs as $i => [$d, $a]) {
    Accounting::post($cid, $d . ' ماه جاری', [['5101', $a, 0], [Accounting::CASH, 0, $a]], 'manual', null, $uid, $day(-$i * 2));
}

// ۱۰ درخواست اعتبار از سایت
$leadStatus = ['new', 'new', 'contacted', 'contacted', 'converted', 'new', 'rejected', 'new', 'contacted', 'new'];
foreach ($names as $i => $n) {
    DB::insert('INSERT INTO leads (company_id, full_name, mobile, national_code, requested_amount, plan_id, message, status, ip, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$cid, 'متقاضی ' . $n, '0919' . str_pad((string) (5500100 + $i * 913), 7, '0', STR_PAD_LEFT), null, (15 + $i * 6) * 10000000, $plans[$i % count($plans)]['id'], 'درخواست اعتبار برای خرید لوازم منزل', $leadStatus[$i], '127.0.0.1', date('Y-m-d H:i:s', strtotime("-$i days"))]);
}

// ۱۰ مدرک مشتری (تصویر نمونه‌ی ساده؛ چند وضعیت)
$docDir = BASE_PATH . '/storage/uploads/' . $cid . '/docs';
if (!is_dir($docDir)) {
    @mkdir($docDir, 0750, true);
}
$otherUid = (int) DB::scalar('SELECT id FROM users WHERE company_id = ? AND id <> ? ORDER BY id LIMIT 1', [$cid, $uid]) ?: $uid;
$docTypes = ['national_card', 'selfie', 'income', 'address', 'national_card'];
foreach ($customers as $i => $cuId) {
    $img = imagecreatetruecolor(240, 150);
    imagefill($img, 0, 0, imagecolorallocate($img, 230 - $i * 6, 235, 245));
    imagestring($img, 4, 12, 62, 'DEMO DOCUMENT ' . ($i + 1), imagecolorallocate($img, 60, 70, 140));
    $fn = bin2hex(random_bytes(16)) . '.png';
    imagepng($img, $docDir . '/' . $fn);
    $st = ['approved', 'approved', 'pending', 'rejected', 'pending'][$i % 5];
    DB::insert('INSERT INTO customer_documents (company_id, customer_id, doc_type, filename, original, mime, size, status, reject_reason, uploaded_by, reviewed_by, reviewed_at, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$cid, $cuId, $docTypes[$i % 5], $fn, 'doc-' . ($i + 1) . '.png', 'image/png', (int) filesize($docDir . '/' . $fn), $st, $st === 'rejected' ? 'تصویر ناخوانا است' : null, $uid, $st === 'pending' ? null : $otherUid, $st === 'pending' ? null : date('Y-m-d H:i:s'), date('Y-m-d H:i:s', strtotime('-' . $i . ' days'))]);
}

// ۱۰ لینک پرداخت: روی اقساط وام‌های فعال + شارژ کیف پول
$openInst = DB::all("SELECT i.id, l.customer_id, i.amount FROM installments i JOIN loans l ON l.id = i.loan_id WHERE i.company_id = ? AND i.status = 'due' ORDER BY i.id LIMIT 6", [$cid]);
foreach ($openInst as $r) {
    PaymentLinkService::create($cid, 'installment', (int) $r['customer_id'], (int) $r['id'], (int) $r['amount'], $uid, 'یادآوری قسط');
}
for ($i = count($openInst); $i < 10; $i++) {
    PaymentLinkService::create($cid, 'topup', $customers[$i], null, 10000000 * ($i - 4), $uid, 'شارژ کیف پول');
}

// ۱۰ پیامک
foreach ($customers as $i => $c) {
    $cu = DB::one('SELECT full_name, mobile FROM customers WHERE id = ?', [$c]);
    NotificationService::enqueue($cid, $c, (string) $cu['mobile'], 'loan_active', ['name' => $cu['full_name'], 'amount' => fa(number_format(100000000 + $i * 10000000))], 'demo:' . $c, $uid);
}

// ۱۰ تیکت پشتیبانی + ضامن برای تسهیلات در انتظار + اسنپ‌شات‌های هفتگی پرتفوی (نمونه؛ از وضعیت فعلی در تاریخ‌های گذشته محاسبه می‌شود)
$cats = ['general', 'loan', 'payment', 'order', 'complaint'];
$pris = ['normal', 'high', 'low', 'urgent'];
$subjects = ['سؤال درباره‌ی جدول اقساط', 'پرداخت ناموفق قسط', 'درخواست افزایش سقف اعتبار', 'پیگیری وضعیت سفارش', 'اعتراض به کارمزد', 'تغییر شماره موبایل', 'مغایرت مبلغ پرداختی', 'درخواست تسویه زودهنگام', 'مشکل ورود به پورتال', 'پیگیری بازپرداخت'];
foreach ($customers as $i => $c) {
    $ts = date('Y-m-d H:i:s', strtotime('-' . (10 - $i) . ' days'));
    $st = $i % 5 === 4 ? 'closed' : ($i % 3 === 0 ? 'pending' : 'open');
    $tid = DB::insert('INSERT INTO tickets (company_id, customer_id, subject, category, priority, status, assigned_to, created_by, created_at, updated_at, closed_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$cid, $c, $subjects[$i], $cats[$i % 5], $pris[$i % 4], $st, $uid, $uid, $ts, $ts, $st === 'closed' ? $ts : null]);
    DB::insert('INSERT INTO ticket_messages (company_id, ticket_id, user_id, body, is_internal, created_at) VALUES (?, ?, ?, ?, 0, ?)', [$cid, $tid, $uid, 'مشتری با تلفن تماس گرفت و موضوع را مطرح کرد. ' . $subjects[$i] . '.', $ts]);
    if ($st !== 'open') {
        DB::insert('INSERT INTO ticket_messages (company_id, ticket_id, user_id, body, is_internal, created_at) VALUES (?, ?, ?, ?, 0, ?)', [$cid, $tid, $uid, 'بررسی انجام شد و پاسخ به مشتری اعلام گردید.', $ts]);
    }
}
$pendingLoan = DB::one("SELECT id, customer_id FROM loans WHERE company_id = ? AND status = 'pending' ORDER BY id LIMIT 1", [$cid]);
if ($pendingLoan) {
    DB::insert('INSERT INTO loan_guarantors (company_id, loan_id, full_name, national_code, mobile, relation, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', [$cid, $pendingLoan['id'], 'رضا محمدی', '0499370899', '09123456780', 'برادر', $uid, date('Y-m-d H:i:s')]);
}
for ($w = 9; $w >= 0; $w--) {
    \App\Services\PortfolioService::snapshot($cid, date('Y-m-d', strtotime("-{$w} weeks")));
}

fwrite(STDOUT, "داده نمونه ساخته شد: ۱۰ مشتری، ۱۰ فروشنده، ۱۰ کالا، ۲۰ سفارش، ۱۰ تسهیلات، ۱۰ چک، ۱۰ سند، ۱۰ درخواست اعتبار، ۱۰ لینک پرداخت، ۱۰ پیامک، ۱۰ تیکت، ضامن، اسنپ‌شات‌های پرتفوی، پرونده‌های وصول برای معوقان.\n");
