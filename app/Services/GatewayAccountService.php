<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Crypto;
use App\Core\Database as DB;
use App\Core\UserError;
use App\Services\Gateway\GatewayCatalog;

/** حساب‌های درگاه پرداخت (چندنمونه از یک درگاه). کلیدها رمزشده ذخیره می‌شود و هرگز به مرورگر برنمی‌گردد. */
final class GatewayAccountService
{
    public const MAX = 40;

    public static function list(int $cid): array
    {
        return DB::all('SELECT id, company_id, provider, label, bank, sandbox, is_active, is_default, sort_order, note, last_test_at, last_test_ok, created_at FROM payment_gateway_accounts WHERE company_id = ? ORDER BY is_default DESC, sort_order, id', [$cid]);
    }

    public static function find(int $cid, int $id): ?array
    {
        return DB::one('SELECT id, company_id, provider, label, bank, sandbox, is_active, is_default, sort_order, note, last_test_at, last_test_ok FROM payment_gateway_accounts WHERE id = ? AND company_id = ?', [$id, $cid]);
    }

    /** @return array<string,string> */
    public static function settings(int $cid, int $id): array
    {
        $blob = DB::scalar('SELECT settings_enc FROM payment_gateway_accounts WHERE id = ? AND company_id = ?', [$id, $cid]);
        $j = is_string($blob) ? Crypto::decrypt($blob) : null;
        $a = $j !== null ? json_decode($j, true) : null;
        return is_array($a) ? array_map('strval', $a) : [];
    }

    /** فیلدی که برچسبش «در صورت نیاز» دارد اختیاری است. */
    private static function optional(string $label): bool
    {
        return str_contains($label, 'در صورت نیاز');
    }

    /** @param array<string,mixed> $in @return array{vals: array<string,string>, label:string, bank:?string, sandbox:int, note:?string, sort:int} */
    private static function clean(string $provider, array $in, array $old = []): array
    {
        $cat = GatewayCatalog::providers()[$provider] ?? throw new UserError('درگاه نامعتبر است.');
        $label = trim((string) ($in['label'] ?? ''));
        if (mb_strlen($label) < 2 || mb_strlen($label) > 80) {
            throw new UserError('نام نمایشی درگاه را بنویسید (۲ تا ۸۰ نویسه؛ مثل «سپ — رفاه»).');
        }
        $sandbox = $cat['sandbox'] && !empty($in['sandbox']) ? 1 : 0;
        $vals = [];
        foreach ($cat['fields'] as $k => [$lab, $secret]) {
            $v = trim((string) ($in['f'][$k] ?? ''));
            if ($v === '' && $old !== [] && ($old[$k] ?? '') !== '') {
                $v = $old[$k]; // خالی = نگه‌داشتن مقدار قبلی (کلیدها هرگز نمایش داده نمی‌شوند)
            }
            if (mb_strlen($v) > 400) {
                throw new UserError($lab . ' بیش از حد طولانی است.');
            }
            if ($v === '' && !self::optional($lab) && !($sandbox && $provider === 'zibal')) {
                throw new UserError($lab . ' را وارد کنید.');
            }
            if ($v !== '') {
                $vals[$k] = $v;
            }
        }
        $bank = (string) ($in['bank'] ?? '');
        $bank = isset(GatewayCatalog::BANKS[$bank]) ? $bank : ($cat['bank'] ?? null);
        $note = trim((string) ($in['note'] ?? ''));
        return ['vals' => $vals, 'label' => $label, 'bank' => $bank, 'sandbox' => $sandbox, 'note' => $note !== '' ? mb_substr($note, 0, 200) : null, 'sort' => max(1, min(999, (int) ($in['sort_order'] ?? 100)))];
    }

    public static function create(int $cid, int $userId, string $provider, array $in): int
    {
        if ((int) DB::scalar('SELECT COUNT(*) FROM payment_gateway_accounts WHERE company_id = ?', [$cid]) >= self::MAX) {
            throw new UserError('حداکثر ' . self::MAX . ' حساب درگاه مجاز است.');
        }
        $c = self::clean($provider, $in);
        $now = date('Y-m-d H:i:s');
        // پیش‌فرض فقط درگاهی می‌شود که درایور دارد و هنوز پیش‌فرضی نیست
        $first = \App\Services\Gateway\Gateways::driverFor($provider, $cid) !== null && (int) DB::scalar('SELECT COUNT(*) FROM payment_gateway_accounts WHERE company_id = ? AND is_default = 1', [$cid]) === 0;
        return DB::insert('INSERT INTO payment_gateway_accounts (company_id, provider, label, bank, settings_enc, sandbox, is_active, is_default, sort_order, note, created_by, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, 1, ?, ?, ?, ?, ?, ?)',
            [$cid, $provider, $c['label'], $c['bank'], Crypto::encrypt((string) json_encode($c['vals'], JSON_UNESCAPED_UNICODE)), $c['sandbox'], $first ? 1 : 0, $c['sort'], $c['note'], $userId, $now, $now]);
    }

    public static function update(int $cid, int $id, array $in): void
    {
        $a = self::find($cid, $id) ?? throw new UserError('درگاه پیدا نشد.');
        $c = self::clean((string) $a['provider'], $in, self::settings($cid, $id));
        DB::exec('UPDATE payment_gateway_accounts SET label = ?, bank = ?, settings_enc = ?, sandbox = ?, sort_order = ?, note = ?, updated_at = ? WHERE id = ? AND company_id = ?',
            [$c['label'], $c['bank'], Crypto::encrypt((string) json_encode($c['vals'], JSON_UNESCAPED_UNICODE)), $c['sandbox'], $c['sort'], $c['note'], date('Y-m-d H:i:s'), $id, $cid]);
    }

    public static function setActive(int $cid, int $id, bool $on): void
    {
        DB::exec('UPDATE payment_gateway_accounts SET is_active = ? WHERE id = ? AND company_id = ?', [$on ? 1 : 0, $id, $cid]);
        if (!$on) {
            DB::exec('UPDATE payment_gateway_accounts SET is_default = 0 WHERE id = ? AND company_id = ?', [$id, $cid]);
        }
    }

    public static function setDefault(int $cid, int $id): void
    {
        $a = self::find($cid, $id) ?? throw new UserError('درگاه پیدا نشد.');
        if ((int) $a['is_active'] !== 1) {
            throw new UserError('ابتدا درگاه را فعال کنید.');
        }
        if (\App\Services\Gateway\Gateways::driverFor((string) $a['provider'], $cid) === null) {
            throw new UserError('این درگاه درایور ندارد و نمی‌تواند پیش‌فرض شود.');
        }
        DB::tx(function () use ($cid, $id) {
            DB::exec('UPDATE payment_gateway_accounts SET is_default = 0 WHERE company_id = ?', [$cid]);
            DB::exec('UPDATE payment_gateway_accounts SET is_default = 1 WHERE id = ? AND company_id = ?', [$id, $cid]);
        });
    }

    public static function delete(int $cid, int $id): void
    {
        if ((int) DB::scalar('SELECT COUNT(*) FROM payment_requests WHERE gateway_account_id = ? AND company_id = ?', [$id, $cid]) > 0) {
            throw new UserError('با این درگاه پرداخت ثبت شده است؛ به‌جای حذف، آن را غیرفعال کنید.');
        }
        DB::exec('DELETE FROM payment_gateway_accounts WHERE id = ? AND company_id = ?', [$id, $cid]);
        MediaService::remove($cid, 'gwlogo', $id);
    }

    public static function markTest(int $cid, int $id, bool $ok): void
    {
        DB::exec('UPDATE payment_gateway_accounts SET last_test_at = ?, last_test_ok = ? WHERE id = ? AND company_id = ?', [date('Y-m-d H:i:s'), $ok ? 1 : 0, $id, $cid]);
    }

    /** مقدارهای جایگزین تنظیمات یکپارچه‌سازی برای درایورهای پیاده‌شده (زرین‌پال/زیبال/آی‌دی‌پی) */
    public static function overrides(int $cid, array $acct): array
    {
        $cat = GatewayCatalog::providers()[$acct['provider']] ?? null;
        if (!$cat || empty($cat['integ'])) {
            return [];
        }
        $vals = self::settings($cid, (int) $acct['id']);
        $ov = [];
        foreach ($cat['integ'] as $field => $ikey) {
            $ov[$ikey] = $field === '_sandbox' ? ((int) $acct['sandbox'] === 1 ? '1' : '') : (string) ($vals[$field] ?? '');
        }
        return $ov;
    }
}
