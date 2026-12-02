<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Audit;
use App\Core\Database as DB;
use App\Core\UserError;

/**
 * مدارک مشتری: بارگذاری (کارمند) و بررسی (کاربر دیگر). فایل‌ها مثل پیوست تیکت اعتبارسنجی و بیرون از وب‌روت ذخیره می‌شوند.
 * مدرک ردشده‌ی نوع «کارت ملی» با بارگذاری تازه جایگزین می‌شود؛ شرط «سیاست اعتباری» فقط وجود مدرک تأییدشده را می‌سنجد.
 */
final class DocumentService
{
    public const TYPES = ['national_card' => 'کارت ملی', 'selfie' => 'عکس با کارت ملی', 'income' => 'گواهی/فیش درآمد', 'address' => 'مدرک نشانی', 'other' => 'سایر'];
    public const REQUIRED = ['national_card'];
    public const STATUS = ['pending' => 'در انتظار بررسی', 'approved' => 'تأییدشده', 'rejected' => 'ردشده'];
    public const SUB = 'docs';

    /** @return list<string> کد مدارک الزامی طبق سیاست اعتباری (پیش‌فرض: کارت ملی) */
    public static function required(int $companyId): array
    {
        $csv = (string) (DB::scalar('SELECT required_docs FROM credit_policies WHERE company_id = ?', [$companyId]) ?? '');
        $list = array_values(array_filter(array_map('trim', explode(',', $csv)), static fn ($t) => isset(self::TYPES[$t])));
        return $list ?: self::REQUIRED;
    }

    /** @return list<string> نام فارسی مدارک الزامی که هنوز تأیید نشده‌اند */
    public static function missing(int $companyId, int $customerId): array
    {
        $out = [];
        foreach (self::required($companyId) as $t) {
            if (!DB::scalar("SELECT 1 FROM customer_documents WHERE company_id = ? AND customer_id = ? AND doc_type = ? AND status = 'approved'", [$companyId, $customerId, $t])) {
                $out[] = self::TYPES[$t];
            }
        }
        return $out;
    }

    /** @param list<array{tmp:string,name:string,mime:string}> $files خروجی TicketFileService::validate */
    public static function store(int $companyId, int $customerId, string $type, array $files, int $userId, string $source = 'staff'): int
    {
        if (!isset(self::TYPES[$type])) {
            throw new UserError('نوع مدرک نامعتبر است.');
        }
        if (!$files) {
            throw new UserError('فایل مدرک را انتخاب کنید.');
        }
        $dir = BASE_PATH . '/storage/uploads/' . $companyId . '/' . self::SUB;
        if (!is_dir($dir) && !@mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new UserError('پوشه‌ی ذخیره‌ی مدارک قابل نوشتن نیست (storage/uploads).');
        }
        $n = 0;
        foreach ($files as $f) {
            $isPdf = $f['mime'] === 'application/pdf';
            $name = bin2hex(random_bytes(16)) . ($isPdf ? '.pdf' : '.png');
            if ($isPdf) {
                $ok = @copy($f['tmp'], $dir . '/' . $name);
            } else {
                $src = match ($f['mime']) {
                    'image/png' => @imagecreatefrompng($f['tmp']),
                    'image/jpeg' => @imagecreatefromjpeg($f['tmp']),
                    default => @imagecreatefromwebp($f['tmp']),
                };
                $ok = $src && imagepng($src, $dir . '/' . $name, 6);
            }
            if (!$ok) {
                continue;
            }
            @chmod($dir . '/' . $name, 0640);
            $id = DB::insert('INSERT INTO customer_documents (company_id, customer_id, doc_type, filename, original, mime, size, status, uploaded_by, source, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$companyId, $customerId, $type, $name, $f['name'], $isPdf ? 'application/pdf' : 'image/png', (int) filesize($dir . '/' . $name), 'pending', $userId, $source, date('Y-m-d H:i:s')]);
            Audit::log('document.upload', 'customer', $customerId, ['document' => $id, 'type' => $type, 'source' => $source], $companyId);
            $n++;
        }
        if ($n === 0) {
            throw new UserError('ذخیره‌ی فایل ناموفق بود.');
        }
        return $n;
    }

    /** @throws UserError */
    public static function decide(int $companyId, int $id, bool $approve, int $userId, string $reason): void
    {
        $d = DB::one('SELECT * FROM customer_documents WHERE id = ? AND company_id = ?', [$id, $companyId]) ?? throw new UserError('مدرک یافت نشد.');
        if ($d['status'] !== 'pending') {
            throw new UserError('این مدرک قبلاً بررسی شده است.');
        }
        if ((int) $d['uploaded_by'] === $userId) {
            throw new UserError('بارگذارنده نمی‌تواند مدرک خودش را بررسی کند؛ کاربر دیگری لازم است.');
        }
        $reason = trim($reason);
        if (!$approve && mb_strlen($reason) < 3) {
            throw new UserError('برای رد کردن، دلیل را بنویسید.');
        }
        $n = DB::exec("UPDATE customer_documents SET status = ?, reject_reason = ?, reviewed_by = ?, reviewed_at = ? WHERE id = ? AND company_id = ? AND status = 'pending'",
            [$approve ? 'approved' : 'rejected', $approve ? null : mb_substr($reason, 0, 250), $userId, date('Y-m-d H:i:s'), $id, $companyId]);
        if ($n !== 1) {
            throw new UserError('هم‌زمان توسط کاربر دیگری بررسی شد.');
        }
        Audit::log('document.' . ($approve ? 'approve' : 'reject'), 'customer', (int) $d['customer_id'], ['document' => $id, 'type' => $d['doc_type']], $companyId);
    }
}
