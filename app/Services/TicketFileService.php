<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database as DB;
use App\Core\UserError;

/**
 * پیوست تیکت: PNG/JPG/WebP (بازسازی با GD برای حذف محتوای پنهان و EXIF) و PDF (بررسی نوع واقعی و امضای %PDF).
 * حداکثر 3 فایل در هر پیام، هر فایل تا 2 مگابایت؛ نام تصادفی، ذخیره در storage/uploads/{شرکت}/tickets بیرون از وب‌روت.
 */
final class TicketFileService
{
    public const MAX_FILES = 3;
    public const MAX_BYTES = 2 * 1024 * 1024;
    private const IMG = ['image/png', 'image/jpeg', 'image/webp'];

    public static function dir(int $companyId): string
    {
        return BASE_PATH . '/storage/uploads/' . $companyId . '/tickets';
    }

    /** @return list<array{tmp:string,name:string,mime:string}> فایل‌های معتبر $_FILES['files']؛ در خطا UserError */
    public static function validate(?array $field): array
    {
        if (!$field || !isset($field['name'])) {
            return [];
        }
        $out = [];
        foreach ((array) $field['name'] as $i => $name) {
            $err = (int) (((array) $field['error'])[$i] ?? UPLOAD_ERR_NO_FILE);
            if ($err === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
                throw new UserError('حجم هر پیوست حداکثر 2 مگابایت است.');
            }
            $tmp = (string) (((array) $field['tmp_name'])[$i] ?? '');
            if ($err !== UPLOAD_ERR_OK || !is_uploaded_file($tmp)) {
                throw new UserError('بارگذاری پیوست ناموفق بود.');
            }
            if ((int) filesize($tmp) > self::MAX_BYTES) {
                throw new UserError('حجم هر پیوست حداکثر 2 مگابایت است.');
            }
            $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($tmp);
            if (!in_array($mime, self::IMG, true) && $mime !== 'application/pdf') {
                throw new UserError('فقط تصویر PNG، JPG، WebP یا فایل PDF مجاز است.');
            }
            if ($mime === 'application/pdf' && file_get_contents($tmp, false, null, 0, 5) !== '%PDF-') {
                throw new UserError('فایل PDF معتبر نیست.');
            }
            if (in_array($mime, self::IMG, true)) {
                if (!extension_loaded('gd')) {
                    throw new UserError('افزونه‌ی GD روی سرور فعال نیست؛ پیوست تصویر ممکن نیست.');
                }
                $info = @getimagesize($tmp);
                if (!$info || $info[0] < 1 || $info[1] < 1 || $info[0] > 8000 || $info[1] > 8000) {
                    throw new UserError('ابعاد تصویر پیوست معتبر نیست.');
                }
            }
            UploadScanner::check($tmp);
            $out[] = ['tmp' => $tmp, 'name' => self::cleanName((string) $name), 'mime' => $mime];
        }
        if (count($out) > self::MAX_FILES) {
            throw new UserError('حداکثر ' . self::MAX_FILES . ' پیوست در هر پیام مجاز است.');
        }
        return $out;
    }

    private static function cleanName(string $n): string
    {
        $n = preg_replace('/[\x00-\x1f\x7f\\\\\/"<>|:*?]+/u', '', basename($n)) ?? '';
        return mb_substr(trim($n) !== '' ? trim($n) : 'file', 0, 100);
    }

    /** @param list<array{tmp:string,name:string,mime:string}> $files خروجی validate */
    public static function save(int $companyId, int $ticketId, int $messageId, array $files): int
    {
        if (!$files) {
            return 0;
        }
        $dir = self::dir($companyId);
        if (!is_dir($dir) && !@mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new UserError('پوشه‌ی ذخیره‌ی پیوست‌ها قابل نوشتن نیست (storage/uploads).');
        }
        $n = 0;
        foreach ($files as $f) {
            $isPdf = $f['mime'] === 'application/pdf';
            $name = bin2hex(random_bytes(16)) . ($isPdf ? '.pdf' : '.png');
            $path = $dir . '/' . $name;
            if ($isPdf) {
                $ok = @copy($f['tmp'], $path);
            } else {
                $src = match ($f['mime']) {
                    'image/png' => @imagecreatefrompng($f['tmp']),
                    'image/jpeg' => @imagecreatefromjpeg($f['tmp']),
                    default => @imagecreatefromwebp($f['tmp']),
                };
                if (!$src) {
                    continue;
                }
                imagesavealpha($src, true);
                $ok = imagepng($src, $path, 6);
            }
            if (!$ok) {
                continue;
            }
            @chmod($path, 0640);
            DB::exec('INSERT INTO ticket_attachments (company_id, ticket_id, message_id, filename, original, mime, size, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$companyId, $ticketId, $messageId, $name, $f['name'], $isPdf ? 'application/pdf' : 'image/png', (int) filesize($path), date('Y-m-d H:i:s')]);
            $n++;
        }
        return $n;
    }

    /** @param list<int> $messageIds @return array<int,list<array>> message_id => پیوست‌ها */
    public static function forMessages(int $companyId, array $messageIds): array
    {
        if (!$messageIds) {
            return [];
        }
        $in = implode(',', array_fill(0, count($messageIds), '?'));
        $out = [];
        foreach (DB::all("SELECT id, message_id, original, mime, size FROM ticket_attachments WHERE company_id = ? AND message_id IN ($in) ORDER BY id", array_merge([$companyId], array_map('intval', $messageIds))) as $r) {
            $out[(int) $r['message_id']][] = $r;
        }
        return $out;
    }

    /** ارسال فایل به مرورگر (همیشه دانلود، نه نمایش درون‌صفحه) */
    public static function send(array $a, string $sub = 'tickets'): never
    {
        $file = BASE_PATH . '/storage/uploads/' . (int) $a['company_id'] . '/' . $sub . '/' . basename((string) $a['filename']);
        if (!is_file($file)) {
            http_response_code(404);
            exit;
        }
        $ext = $a['mime'] === 'application/pdf' ? 'pdf' : 'png';
        $dl = preg_replace('/[^\p{L}\p{N}._ \-]+/u', '_', (string) $a['original']) ?? 'file';
        $dl = pathinfo($dl, PATHINFO_FILENAME) . '.' . $ext;
        header('Content-Type: ' . $a['mime']);
        header('Content-Length: ' . (int) filesize($file));
        header('Content-Disposition: attachment; filename="attachment.' . $ext . '"; filename*=UTF-8\'\'' . rawurlencode($dl));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        header("Content-Security-Policy: default-src 'none'; sandbox");
        readfile($file);
        exit;
    }
}
