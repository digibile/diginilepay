<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Env;
use App\Core\UserError;

/**
 * اسکن فایل‌های بارگذاری‌شده با یک دستور بیرونی (مثلاً ClamAV) که در .env تنظیم می‌شود:
 *   UPLOAD_SCAN_CMD="clamscan --no-summary"      (مسیر فایل به انتهای دستور افزوده می‌شود)
 *   UPLOAD_SCAN_FAIL_OPEN=0                      (0: اگر اسکنر خطا بدهد فایل رد شود؛ 1: پذیرفته شود)
 * کد خروج 0 = سالم، 1 = آلوده، غیر از این = خطای اسکنر. بدون تنظیم UPLOAD_SCAN_CMD اسکنی انجام نمی‌شود.
 */
final class UploadScanner
{
    public static function enabled(): bool
    {
        return trim((string) Env::get('UPLOAD_SCAN_CMD', '')) !== '';
    }

    /** @throws UserError */
    public static function check(string $path): void
    {
        $cmd = trim((string) Env::get('UPLOAD_SCAN_CMD', ''));
        if ($cmd === '') {
            return;
        }
        $out = [];
        $code = 0;
        @exec('timeout 30 ' . $cmd . ' ' . escapeshellarg($path) . ' 2>&1', $out, $code);
        if ($code === 0) {
            return;
        }
        if ($code === 1) {
            throw new UserError('فایل توسط اسکنر ویروس رد شد.');
        }
        @file_put_contents(BASE_PATH . '/storage/logs/scan.log', date('c') . " scanner exit=$code\n", FILE_APPEND | LOCK_EX);
        if ((string) Env::get('UPLOAD_SCAN_FAIL_OPEN', '0') !== '1') {
            throw new UserError('اسکن فایل ممکن نشد؛ بعداً دوباره تلاش کنید.');
        }
    }
}
