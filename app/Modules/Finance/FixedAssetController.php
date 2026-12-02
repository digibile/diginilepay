<?php
declare(strict_types=1);

namespace App\Modules\Finance;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\Fields;
use App\Core\Jalali;
use App\Core\UserError;
use App\Core\Validator;
use App\Services\Accounting;

/** دارایی ثابت: استهلاک ماهانه‌ی خط‌مستقیم (از ماه تحصیل)، سند یک‌جا برای هر ماه، واگذاری با سود/زیان */
final class FixedAssetController extends Controller
{
    public function index(): void
    {
        $rows = DB::all('SELECT f.*, COALESCE((SELECT SUM(d.amount) FROM asset_depreciations d WHERE d.asset_id = f.id), 0) AS accum, (SELECT COUNT(*) FROM asset_depreciations d WHERE d.asset_id = f.id) AS months FROM fixed_assets f WHERE f.company_id = ? ORDER BY f.status, f.code', [$this->cid()]);
        $cost = 0;
        $accum = 0;
        foreach ($rows as $r) {
            if ($r['status'] === 'active') {
                $cost += (int) $r['cost'];
                $accum += (int) $r['accum'];
            }
        }
        [$jy, $jm] = Jalali::yearMonth(date('Y-m-d'));
        $this->view('fixed-assets/index', ['title' => 'دارایی ثابت', 'rows' => $rows, 'cost' => $cost, 'accum' => $accum, 'jy' => $jy, 'jm' => $jm], 'accounting');
    }

    public function create(): void
    {
        $this->view('fixed-assets/form', ['title' => 'ثبت دارایی ثابت', 'a' => null, 'accounts' => $this->accounts()], 'accounting');
    }

    public function edit(array $p): void
    {
        $a = $this->find($p['id']);
        $lock = \App\Services\EditLock::check($this->cid(), 'fixed_asset', $a);
        if ($lock) {
            $this->fail('/fixed-assets/' . $a['id'], [$lock['reason'] . ' ' . $lock['via'][0]]);
        }
        $this->view('fixed-assets/form', ['title' => 'ویرایش دارایی', 'a' => $a, 'accounts' => $this->accounts()], 'accounting');
    }

    public function store(): void
    {
        $this->persist(null);
    }

    public function update(array $p): void
    {
        $a = $this->find($p['id']);
        if (\App\Services\EditLock::check($this->cid(), 'fixed_asset', $a)) {
            $this->fail('/fixed-assets/' . $a['id'], ['این دارایی استهلاک یا واگذاری دارد و ویرایش مستقیم ممکن نیست.']);
        }
        $this->persist($a);
    }

    private function persist(?array $cur): void
    {
        $back = $cur ? '/fixed-assets/' . $cur['id'] . '/edit' : '/fixed-assets/create';
        $errors = [];
        $code = mb_substr($this->input('code'), 0, 30);
        $name = mb_substr($this->input('name'), 0, 150);
        if ($code === '' || mb_strlen($name) < 2) {
            $errors[] = 'کد و نام دارایی الزامی است.';
        }
        $date = Jalali::parse($this->input('acquire_date'));
        if ($date === null) {
            $errors[] = 'تاریخ تحصیل باید شمسی باشد.';
        }
        $cost = Validator::amount($this->input('cost'));
        $salvageIn = trim(Fields::digits($this->input('salvage', '0')));
        $salvage = in_array($salvageIn, ['', '0'], true) ? 0 : Validator::amount($salvageIn);
        if ($cost === null || $cost <= 0) {
            $errors[] = 'بهای تمام‌شده معتبر نیست.';
        } elseif ($salvage === null || $salvage >= $cost) {
            $errors[] = 'ارزش باقیمانده باید کمتر از بهای تمام‌شده باشد.';
        }
        $life = (int) $this->input('life_months', '0');
        if ($life < 1 || $life > 600) {
            $errors[] = 'عمر مفید (ماه) باید بین 1 و 600 باشد.';
        }
        $ids = array_map('intval', array_column($this->accounts(), 'id'));
        $acc = [(int) $this->input('asset_account_id', '0'), (int) $this->input('accum_account_id', '0'), (int) $this->input('expense_account_id', '0')];
        foreach ($acc as $x) {
            if (!in_array($x, $ids, true)) {
                $errors[] = 'حساب‌ها معتبر نیستند.';
                break;
            }
        }
        if (count(array_unique($acc)) < 3) {
            $errors[] = 'سه حساب دارایی، استهلاک انباشته و هزینه باید متفاوت باشند.';
        }
        if (DB::scalar('SELECT 1 FROM fixed_assets WHERE company_id = ? AND code = ? AND id <> ?', [$this->cid(), $code, $cur['id'] ?? 0])) {
            $errors[] = 'این کد دارایی قبلاً استفاده شده است.';
        }
        if ($errors) {
            $this->fail($back, $errors);
        }
        if ($cur) {
            DB::exec('UPDATE fixed_assets SET code = ?, name = ?, acquire_date = ?, cost = ?, salvage = ?, life_months = ?, asset_account_id = ?, accum_account_id = ?, expense_account_id = ? WHERE id = ? AND company_id = ?', [$code, $name, $date, $cost, $salvage, $life, $acc[0], $acc[1], $acc[2], $cur['id'], $this->cid()]);
            Audit::log('asset.update', 'fixed_asset', (int) $cur['id'], ['cost' => $cost]);
            $id = (int) $cur['id'];
        } else {
            $id = DB::insert('INSERT INTO fixed_assets (company_id, code, name, acquire_date, cost, salvage, life_months, asset_account_id, accum_account_id, expense_account_id, status, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [$this->cid(), $code, $name, $date, $cost, $salvage, $life, $acc[0], $acc[1], $acc[2], 'active', Auth::id(), date('Y-m-d H:i:s')]);
            Audit::log('asset.create', 'fixed_asset', $id, ['cost' => $cost]);
        }
        $this->flash('success', 'دارایی ذخیره شد.');
        $this->redirect('/fixed-assets/' . $id);
    }

    public function show(array $p): void
    {
        $a = $this->find($p['id']);
        $deps = DB::all('SELECT d.*, e.entry_no FROM asset_depreciations d LEFT JOIN journal_entries e ON e.id = d.entry_id WHERE d.asset_id = ? ORDER BY d.period', [$a['id']]);
        $acc = static fn (int $id) => DB::one('SELECT id, code, name FROM accounts WHERE id = ?', [$id]);
        $this->view('fixed-assets/show', ['title' => 'دارایی ' . $a['code'], 'a' => $a, 'deps' => $deps, 'accum' => array_sum(array_column($deps, 'amount')),
            'ac' => [$acc((int) $a['asset_account_id']), $acc((int) $a['accum_account_id']), $acc((int) $a['expense_account_id'])],
            'disposeAccounts' => DB::all("SELECT a.id, a.code, a.name, a.type FROM accounts a WHERE a.company_id = ? AND a.is_active = 1 AND NOT EXISTS (SELECT 1 FROM accounts c WHERE c.parent_id = a.id) ORDER BY a.code", [$this->cid()]),
            'disposeEntry' => $a['dispose_entry_id'] ? DB::one('SELECT id, entry_no FROM journal_entries WHERE id = ?', [$a['dispose_entry_id']]) : null], 'accounting');
    }

    /** محاسبه‌ی استهلاک تا ماه انتخابی؛ یک سند برای هر ماه */
    public function depreciate(): void
    {
        $jy = (int) $this->input('jy', '0');
        $jm = (int) $this->input('jm', '0');
        [$cy, $cm] = Jalali::yearMonth(date('Y-m-d'));
        $upto = $jy * 12 + $jm - 1;
        if ($jy < 1300 || $jm < 1 || $jm > 12 || $upto > $cy * 12 + $cm - 1) {
            $this->fail('/fixed-assets', ['ماه انتخابی معتبر نیست یا در آینده است.']);
        }
        $assets = DB::all("SELECT f.*, (SELECT COUNT(*) FROM asset_depreciations d WHERE d.asset_id = f.id) AS months, (SELECT COALESCE(SUM(d.amount),0) FROM asset_depreciations d WHERE d.asset_id = f.id) AS accum FROM fixed_assets f WHERE f.company_id = ? AND f.status = 'active'", [$this->cid()]);
        $state = [];
        foreach ($assets as $a) {
            [$ay, $am] = Jalali::yearMonth($a['acquire_date']);
            $state[(int) $a['id']] = ['a' => $a, 'next' => $ay * 12 + $am - 1 + (int) $a['months'], 'months' => (int) $a['months'], 'accum' => (int) $a['accum']];
        }
        $docs = 0;
        $total = 0;
        try {
            DB::tx(function () use (&$state, $upto, &$docs, &$total) {
                $start = $state ? min(array_column($state, 'next')) : $upto + 1;
                for ($p = $start; $p <= $upto; $p++) {
                    $lines = [];
                    $recs = [];
                    foreach ($state as $id => &$s) {
                        $a = $s['a'];
                        if ($s['next'] !== $p || $s['months'] >= (int) $a['life_months']) {
                            continue;
                        }
                        $base = intdiv((int) $a['cost'] - (int) $a['salvage'], (int) $a['life_months']);
                        $amt = $s['months'] + 1 === (int) $a['life_months'] ? (int) $a['cost'] - (int) $a['salvage'] - $s['accum'] : $base;
                        if ($amt > 0) {
                            $lines[] = [(int) $a['expense_account_id'], $amt, 0, 'استهلاک ' . $a['code'] . ' ' . $a['name']];
                            $lines[] = [(int) $a['accum_account_id'], 0, $amt, 'استهلاک انباشته ' . $a['code']];
                            $recs[] = [$id, $amt];
                            $total += $amt;
                        }
                        $s['next']++;
                        $s['months']++;
                        $s['accum'] += $amt;
                    }
                    unset($s);
                    if (!$recs) {
                        continue;
                    }
                    $y = intdiv($p, 12);
                    $m = $p % 12 + 1;
                    [$gy, $gm, $gd] = Jalali::toGregorian($y, $m, Jalali::daysInMonth($y, $m));
                    $date = sprintf('%04d-%02d-%02d', $gy, $gm, $gd);
                    $entry = Accounting::postById($this->cid(), 'استهلاک دارایی‌های ثابت ' . Jalali::MONTHS[$m - 1] . ' ' . $y, $lines, 'asset_dep', null, Auth::id(), $date, 'استهلاک ' . $y . '/' . $m);
                    foreach ($recs as [$aid, $amt]) {
                        DB::exec('INSERT INTO asset_depreciations (company_id, asset_id, period, amount, entry_id) VALUES (?, ?, ?, ?, ?)', [$this->cid(), $aid, $p, $amt, $entry]);
                    }
                    $docs++;
                }
                Audit::log('asset.depreciate', 'fixed_asset', 0, ['docs' => $docs, 'total' => $total]);
            });
        } catch (UserError $x) {
            $this->fail('/fixed-assets', [$x->getMessage()]);
        }
        $this->flash($docs ? 'success' : 'info', $docs ? $docs . ' سند استهلاک (جمعاً ' . number_format($total) . ' ریال) صادر شد.' : 'استهلاک جدیدی برای صدور وجود نداشت.');
        $this->redirect('/fixed-assets');
    }

    /** واگذاری: حذف از دارایی‌ها با سند؛ مابه‌التفاوت به حساب سود/زیان */
    public function dispose(array $p): void
    {
        $a = $this->find($p['id']);
        $back = '/fixed-assets/' . $a['id'];
        if ($a['status'] !== 'active') {
            $this->fail($back, ['این دارایی قبلاً واگذار شده است.']);
        }
        $date = Jalali::parse($this->input('disposed_at'));
        $priceIn = trim(Fields::digits($this->input('price', '0')));
        $price = in_array($priceIn, ['', '0'], true) ? 0 : Validator::amount($priceIn);
        $cash = (int) $this->input('cash_account_id', '0');
        $gl = (int) $this->input('gl_account_id', '0');
        $ids = array_map('intval', array_column(DB::all('SELECT id FROM accounts WHERE company_id = ?', [$this->cid()]), 'id'));
        if ($date === null || $price === null || !in_array($gl, $ids, true) || ($price > 0 && !in_array($cash, $ids, true))) {
            $this->fail($back, ['تاریخ، قیمت فروش و حساب‌ها را درست وارد کنید.']);
        }
        $accum = (int) DB::scalar('SELECT COALESCE(SUM(amount),0) FROM asset_depreciations WHERE asset_id = ?', [$a['id']]);
        $book = (int) $a['cost'] - $accum;
        $diff = $price - $book;
        $lines = [[(int) $a['accum_account_id'], $accum, 0, null], [(int) $a['asset_account_id'], 0, (int) $a['cost'], null]];
        if ($price > 0) {
            $lines[] = [$cash, $price, 0, null];
        }
        if ($diff > 0) {
            $lines[] = [$gl, 0, $diff, 'سود واگذاری'];
        } elseif ($diff < 0) {
            $lines[] = [$gl, -$diff, 0, 'زیان واگذاری'];
        }
        try {
            DB::tx(function () use ($a, $lines, $date) {
                $n = DB::exec("UPDATE fixed_assets SET status = 'disposed', disposed_at = ? WHERE id = ? AND company_id = ? AND status = 'active'", [$date, $a['id'], $this->cid()]);
                if ($n !== 1) {
                    throw new UserError('وضعیت دارایی هم‌زمان تغییر کرد.');
                }
                $entry = Accounting::postById($this->cid(), 'واگذاری دارایی ' . $a['code'] . ' ' . $a['name'], $lines, 'asset_disposal', (int) $a['id'], Auth::id(), $date, 'واگذاری ' . $a['code']);
                DB::exec('UPDATE fixed_assets SET dispose_entry_id = ? WHERE id = ?', [$entry, $a['id']]);
                Audit::log('asset.dispose', 'fixed_asset', (int) $a['id'], ['entry' => $entry]);
            });
        } catch (UserError $x) {
            $this->fail($back, [$x->getMessage()]);
        }
        $this->flash('success', 'دارایی واگذار و سند صادر شد.');
        $this->redirect($back);
    }

    /** حساب‌های سطح آخر؛ در صورت نبود، سه حساب پیش‌فرض ساخته می‌شود */
    private function accounts(): array
    {
        foreach ([['1401', 'اموال و تجهیزات (دارایی ثابت)', 'asset'], ['1402', 'استهلاک انباشته', 'asset'], ['5201', 'هزینه استهلاک', 'expense']] as [$c, $n, $t]) {
            if (!DB::scalar('SELECT 1 FROM accounts WHERE company_id = ? AND code = ?', [$this->cid(), $c])) {
                $parent = DB::scalar('SELECT id FROM accounts WHERE company_id = ? AND parent_id IS NULL AND type = ? ORDER BY code LIMIT 1', [$this->cid(), $t]);
                DB::exec('INSERT INTO accounts (company_id, code, name, type, is_system, parent_id) VALUES (?, ?, ?, ?, 0, ?)', [$this->cid(), $c, $n, $t, $parent ?: null]);
            }
        }
        return DB::all('SELECT a.id, a.code, a.name, a.type FROM accounts a WHERE a.company_id = ? AND a.is_active = 1 AND NOT EXISTS (SELECT 1 FROM accounts c WHERE c.parent_id = a.id) ORDER BY a.code', [$this->cid()]);
    }

    private function find(int $id): array
    {
        return DB::one('SELECT * FROM fixed_assets WHERE id = ? AND company_id = ?', [$id, $this->cid()]) ?? $this->notFound();
    }
}
