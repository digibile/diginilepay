#!/usr/bin/env php
<?php
declare(strict_types=1);

/**
 * دریافت کتابخانه‌ی sip.js (MIT) برای تلفن نرم‌افزاری، با نسخه‌ی ثابت، به public/assets/vendor/sip.min.js (نیاز به اینترنت روی سرور).
 *   php bin/fetch-sipjs.php
 * پس از دانلود SHA-256 فایل چاپ می‌شود؛ آن را با مقدار منتشرشده‌ی همان نسخه در npm (dist.integrity) مقایسه کنید.
 * ساخت این اسکریپت در محیط توسعه با شبکه‌ی واقعی آزمون نشد (دسترسی به رجیستری نبود).
 */
const VERSION = '0.21.2';
// بسته‌ی UMD در نسخه‌های npm: https://cdn.jsdelivr.net/npm/sip.js@0.21.2/dist/sip.min.js (در بعضی نسخه‌ها فقط build ES موجود است)
$url = 'https://cdn.jsdelivr.net/npm/sip.js@' . VERSION . '/dist/sip.min.js';
$dest = dirname(__DIR__) . '/public/assets/vendor/sip.min.js';
$ch = curl_init($url);
curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 60, CURLOPT_FOLLOWLOCATION => false, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS]);
$body = curl_exec($ch);
$code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
curl_close($ch);
if (!is_string($body) || $code !== 200 || strlen($body) < 50000 || !str_contains($body, 'SIP')) {
    fwrite(STDERR, "دانلود ناموفق (HTTP $code). فایل UMD نسخه‌ی " . VERSION . " را دستی در public/assets/vendor/sip.min.js بگذارید.\n");
    exit(1);
}
@mkdir(dirname($dest), 0755, true);
file_put_contents($dest, $body);
echo 'ذخیره شد: ' . $dest . ' (' . strlen($body) . ' بایت)  sha256=' . hash('sha256', $body) . "\n";
