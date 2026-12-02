<?php
declare(strict_types=1);

namespace App\Services\Sms;

/** ملی‌پیامک (فراپیامک) — REST SendSMS. untested with real service. مستندات: https://www.melipayamak.com/api/ */
class MelipayamakDriver extends HttpSmsDriver implements PatternSmsDriver
{
    protected const PATTERN_URL = 'https://rest.payamak-panel.com/api/SendSMS/BaseServiceNumber';

    protected const URL = 'https://rest.payamak-panel.com/api/SendSMS/SendSMS';
    protected const USER = 'sms_melipayamak_user';
    protected const PASS = 'sms_melipayamak_pass';
    protected const FROM = 'sms_melipayamak_sender';

    /** BaseServiceNumber: bodyId = کد الگو، text = مقدارها با «;» — untested with real service. */
    public function sendPattern(string $mobile, string $template, array $vars): array
    {
        if ($e = $this->need(static::USER, static::PASS)) {
            return $e;
        }
        [$http, $j, $err] = $this->request(static::PATTERN_URL, ['Content-Type' => 'application/x-www-form-urlencoded'],
            http_build_query(['username' => $this->cfg(static::USER), 'password' => $this->cfg(static::PASS), 'to' => self::mobile($mobile), 'bodyId' => (int) $template, 'text' => implode(';', array_map('strval', array_values($vars)))]));
        if ($http === 200 && is_array($j) && !empty($j['Value']) && strlen((string) $j['Value']) > 5) {
            return self::ok((string) $j['Value']);
        }
        return self::fail($err !== '' ? '' : (string) ($j['StrRetStatus'] ?? 'ارسال ناموفق (کد الگو را بررسی کنید)'));
    }

    public function send(string $mobile, string $body): array
    {
        if ($e = $this->need(static::USER, static::PASS, static::FROM)) {
            return $e;
        }
        [$http, $j, $err] = $this->request(static::URL, ['Content-Type' => 'application/x-www-form-urlencoded'],
            http_build_query(['username' => $this->cfg(static::USER), 'password' => $this->cfg(static::PASS), 'to' => self::mobile($mobile), 'from' => $this->cfg(static::FROM), 'text' => $body, 'isFlash' => 'false']));
        // RetStatus=1 یعنی موفق؛ Value شناسه‌ی پیام (بیش از ۱۵ رقم)
        if ($http === 200 && is_array($j) && (int) ($j['RetStatus'] ?? 0) === 1) {
            return self::ok((string) ($j['Value'] ?? ''));
        }
        return self::fail($err !== '' ? '' : (string) ($j['StrRetStatus'] ?? 'ارسال ناموفق'));
    }
}
