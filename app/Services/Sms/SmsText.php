<?php
declare(strict_types=1);

namespace App\Services\Sms;

/** شمارش نویسه و بخش‌های پیامک: متن یونیکد (فارسی) 70 نویسه و در چندبخشی 67؛ لاتین 160 و 153. */
final class SmsText
{
    /** @return array{chars:int, unicode:bool, parts:int, per:int} */
    public static function parts(string $text): array
    {
        $unicode = (bool) preg_match('/[^\x00-\x7F]/', $text);
        // در یونیکد هر نویسه‌ی بیرون از BMP (مثل ایموجی) دو واحد حساب می‌شود
        $len = $unicode ? intdiv(strlen((string) mb_convert_encoding($text, 'UTF-16BE', 'UTF-8')), 2) : strlen($text);
        $single = $unicode ? 70 : 160;
        $multi = $unicode ? 67 : 153;
        $parts = $len === 0 ? 0 : ($len <= $single ? 1 : (int) ceil($len / $multi));
        return ['chars' => $len, 'unicode' => $unicode, 'parts' => $parts, 'per' => $len <= $single ? $single : $multi];
    }
}
