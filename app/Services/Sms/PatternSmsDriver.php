<?php
declare(strict_types=1);

namespace App\Services\Sms;

/** درایوری که پیامک «پترن/الگو» (کد تأیید) پشتیبانی می‌کند؛ سرویس‌دهنده‌های ایرانی برای OTP معمولاً متن آزاد را قبول نمی‌کنند. */
interface PatternSmsDriver extends SmsDriver
{
    /** @param array<string,string> $vars نام متغیر => مقدار @return array{ok: bool, ref: string, error: string} */
    public function sendPattern(string $mobile, string $template, array $vars): array;
}
