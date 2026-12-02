<?php
declare(strict_types=1);

namespace App\Services\Sms;

/** پیامیتو — وب‌سرویس REST هم‌شکل SendSMS. untested with real service؛ شکل دقیق را با مستندات پنل خود تطبیق دهید: https://payamito.com */
final class PayamitoDriver extends MelipayamakDriver
{
    protected const URL = 'https://rest.payamito.com/api/SendSMS/SendSMS';
    protected const USER = 'sms_payamito_user';
    protected const PASS = 'sms_payamito_pass';
    protected const FROM = 'sms_payamito_sender';
    protected const PATTERN_URL = 'https://rest.payamito.com/api/SendSMS/BaseServiceNumber';
}
