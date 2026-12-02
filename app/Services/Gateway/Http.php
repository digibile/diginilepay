<?php
declare(strict_types=1);

namespace App\Services\Gateway;

/** فراخوانی JSON برای درگاه‌ها و پیام‌رسان‌ها؛ خطاها بدون اطلاعات محرمانه در storage/logs/gateway.log ثبت می‌شوند. */
final class Http
{
    /** @return array{http:int, json:?array, error:string} */
    public static function json(string $tag, string $url, array $body, array $headers = [], bool $post = true): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_HTTPHEADER => array_merge(['Content-Type: application/json', 'Accept: application/json'], $headers),
        ]);
        if ($post) {
            curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_UNICODE)]);
        }
        $res = curl_exec($ch);
        $err = curl_error($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        $j = is_string($res) ? json_decode($res, true) : null;
        return ['http' => $http, 'json' => is_array($j) ? $j : null, 'error' => $err];
    }

    public static function log(string $tag, string $detail): void
    {
        // آدرس‌ها و توکن‌ها هرگز نباید در detail باشند
        @file_put_contents(BASE_PATH . '/storage/logs/gateway.log', date('c') . " $tag $detail\n", FILE_APPEND | LOCK_EX);
    }
}
