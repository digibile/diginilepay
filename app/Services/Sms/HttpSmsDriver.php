<?php
declare(strict_types=1);

namespace App\Services\Sms;

use App\Core\Env;
use App\Services\Integrations;

/**
 * پایه‌ی درایورهای پیامک وب‌سرویسی: curl امن (https، timeout، بدون follow) و تبدیل شماره.
 * در محیط local اگر SMS_TEST_BASE (مثلاً http://127.0.0.1:9000) تنظیم شده باشد، میزبان به آن تغییر می‌کند (فقط برای آزمون با سرور ساختگی).
 * هشدار: شکل درخواست درایورها بر پایه‌ی مستندات عمومی هر سرویس نوشته شده و با سرویس واقعی آزمون نشده است (untested with real service).
 */
abstract class HttpSmsDriver implements SmsDriver
{
    public function __construct(protected readonly int $cid = 0)
    {
    }

    protected function cfg(string $key): string
    {
        return Integrations::get($key, $this->cid);
    }

    /** 0912… ← ورودی؛ قالب‌ها: local=09xxxxxxxxx ، intl=989xxxxxxxxx ، plus=+989xxxxxxxxx */
    protected static function mobile(string $m, string $fmt = 'local'): string
    {
        $raw = trim($m);
        $d = preg_replace('/\\D/', '', $raw) ?? '';
        if (str_starts_with($raw, '+') || str_starts_with($d, '00')) {
            if (str_starts_with($d, '00')) {
                $d = substr($d, 2);
            }
            return $fmt === 'intl' ? $d : '+' . $d;
        }
        if (str_starts_with($d, '98') && strlen($d) === 12) {
            $national = substr($d, 2);
        } elseif (strlen($d) === 11 && str_starts_with($d, '09')) {
            $national = substr($d, 1);
        } elseif (strlen($d) === 10 && str_starts_with($d, '9')) {
            $national = $d;
        } else {
            $national = substr($d, -10);
        }
        return match ($fmt) { 'intl' => '98' . $national, 'plus' => '+98' . $national, default => '0' . $national };
    }
    /** @param array<string,string> $headers @return array{0:int,1:?array,2:string} [http, json, curlError] */
    protected function request(string $url, array $headers, string $body, ?string $basicAuth = null): array
    {
        $test = Env::get('APP_ENV') === 'local' ? (string) Env::get('SMS_TEST_BASE', '') : '';
        if ($test !== '') {
            $p = parse_url($url);
            $url = rtrim($test, '/') . ($p['path'] ?? '/');
        } elseif (!str_starts_with($url, 'https://')) {
            return [0, null, 'فقط https مجاز است'];
        }
        $h = [];
        foreach ($headers as $k => $v) {
            $h[] = $k . ': ' . $v;
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_TIMEOUT => 15, CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_FOLLOWLOCATION => false, CURLOPT_HTTPHEADER => $h,
        ] + ($basicAuth !== null ? [CURLOPT_USERPWD => $basicAuth] : []));
        $res = curl_exec($ch);
        $err = curl_error($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        $j = is_string($res) ? json_decode($res, true) : null;
        return [$http, is_array($j) ? $j : null, $err];
    }

    protected static function fail(string $msg = 'ارتباط با سرویس پیامک برقرار نشد.'): array
    {
        // پیام خالی یعنی خطای شبکه/Timeout (بدون پاسخ): باید «نامشخص» تشخیص داده شود نه رد قطعی
        return ['ok' => false, 'ref' => '', 'error' => mb_substr($msg !== '' ? $msg : 'ارتباط با سرویس پیامک برقرار نشد.', 0, 160)];
    }

    protected static function ok(string $ref = ''): array
    {
        return ['ok' => true, 'ref' => mb_substr($ref, 0, 60), 'error' => ''];
    }

    protected function need(string ...$keys): ?array
    {
        foreach ($keys as $k) {
            if ($this->cfg($k) === '') {
                return self::fail('تنظیمات سرویس پیامک کامل نیست.');
            }
        }
        return null;
    }
}
