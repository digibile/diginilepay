<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database as DB;

/**
 * قفل ویرایش پس از صدور سند حسابداری: تا وقتی برای یک رکورد سند خورده نشده ویرایش آزاد است؛
 * بعد از سند فقط از مسیر اصلاحی (سند برگشتی/اصلاحی، لغو، تسویه…) ممکن است.
 * خروجی check: null (قابل ویرایش) یا ['reason' => دلیل، 'via' => [برچسب, آدرس]].
 */
final class EditLock
{
    private const VIA_JOURNAL = ['اسناد حسابداری', '/journal'];

    /** تعداد سندهای قطعیِ برگشت‌نخورده‌ی مرتبط با رکورد */
    public static function documents(int $companyId, string $sourceType, int $id): int
    {
        return (int) DB::scalar(
            "SELECT COUNT(*) FROM journal_entries WHERE company_id = ? AND source_type = ? AND source_id = ? AND reversed_by IS NULL AND reversal_of IS NULL",
            [$companyId, $sourceType, $id]
        );
    }

    /** @param array<string,mixed> $row */
    public static function check(int $companyId, string $type, array $row): ?array
    {
        $id = (int) ($row['id'] ?? 0);
        switch ($type) {
            case 'loan':
                if (($row['status'] ?? '') !== 'pending' || self::documents($companyId, 'loan', $id) > 0) {
                    return ['reason' => 'برای این تسهیلات سند حسابداری صادر شده است و ویرایش مستقیم ممکن نیست.', 'via' => ['صفحه‌ی جزئیات تسهیلات (لغو/تسویه) یا ثبت سند اصلاحی در اسناد حسابداری', '/loans/' . $id]];
                }
                if (DB::scalar('SELECT 1 FROM orders WHERE loan_id = ? AND company_id = ?', [$id, $companyId])) {
                    return ['reason' => 'این تسهیلات به یک سفارش فروشگاه وابسته است.', 'via' => ['سفارش مرتبط (لغو یا بازپرداخت)', '/orders']];
                }
                return null;
            case 'cheque':
                if (self::documents($companyId, 'cheque', $id) > 1) {
                    return ['reason' => 'برای این چک پس از ثبت، سند تغییر وضعیت (وصول/پاس/برگشت/پشت‌نویسی) خورده است.', 'via' => ['اسناد حسابداری (سند اصلاحی)', self::VIA_JOURNAL[1]]];
                }
                return null;
            case 'journal':
                if (($row['status'] ?? '') !== 'draft' || ($row['source_type'] ?? '') !== 'manual') {
                    return ['reason' => 'سند قطعی یا سیستمی قابل ویرایش نیست.', 'via' => ['ابطال سند (سند برگشتی) در همین صفحه و ثبت سند جدید', '/journal/' . $id]];
                }
                return null;
            case 'fixed_asset':
                if (($row['status'] ?? '') !== 'active' || DB::scalar('SELECT 1 FROM asset_depreciations WHERE asset_id = ? AND company_id = ?', [$id, $companyId])) {
                    return ['reason' => 'برای این دارایی استهلاک یا واگذاری ثبت شده است و ویرایش مستقیم ممکن نیست.', 'via' => ['صفحه‌ی دارایی (واگذاری) یا سند اصلاحی در اسناد حسابداری', '/fixed-assets/' . $id]];
                }
                return null;
            case 'vat_invoice':
                return ['reason' => 'فاکتور با سند حسابداری قطعی شده است و ویرایش مستقیم ممکن نیست.', 'via' => ['ابطال فاکتور در صفحه‌ی جزئیات و ثبت مجدد', '/vat/' . $id]];
            case 'treasury':
                return ['reason' => 'سند دریافت/پرداخت با صدور سند حسابداری قطعی شده است و ویرایش مستقیم ممکن نیست.', 'via' => ['ابطال سند در صفحه‌ی جزئیات و ثبت مجدد', '/treasury/' . $id]];
            case 'order':
                return ['reason' => 'برای سفارش ثبت‌شده سند صادر می‌شود و ویرایش مستقیم ممکن نیست.', 'via' => ['لغو یا بازپرداخت سفارش در صفحه‌ی جزئیات', '/orders/' . $id]];
        }
        return null;
    }

    /** هنگام ذخیره: اگر قفل است خطا بده */
    public static function assert(int $companyId, string $type, array $row): ?array
    {
        return self::check($companyId, $type, $row);
    }
}
