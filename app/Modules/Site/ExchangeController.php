<?php
declare(strict_types=1);

namespace App\Modules\Site;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\UserError;
use App\Services\DataExchange;

/** مرکز ورودی/خروجی داده (Excel/CSV): فایل نمونه، خروجی کامل، درون‌ریزی با آپلود تکه‌ای با سقف ایمن ۱۰۰ مگابایت برای هر فایل. */
final class ExchangeController extends Controller
{
    private const CHUNK = 524288;
    private const MAX_BYTES = 104857600;
    private const MAX_CHUNKS = 200;

    private static function dir(string $sub = ''): string
    {
        $d = BASE_PATH . '/storage/exchange' . ($sub !== '' ? '/' . $sub : '');
        if (!is_dir($d)) {
            @mkdir($d, 0750, true);
        }
        $ht = BASE_PATH . '/storage/exchange/.htaccess';
        if (!is_file($ht)) {
            @file_put_contents($ht, "Require all denied\n");
        }
        return $d;
    }

    /** @return array<string,array> بخش‌هایی که کاربر مجوزشان را دارد */
    private function allowed(): array
    {
        return array_filter(DataExchange::entities(), static fn ($e) => Auth::can($e['perm']));
    }

    private function entity(string $slug): array
    {
        $all = $this->allowed();
        if (!isset($all[$slug])) {
            throw new \App\Core\HttpException(403);
        }
        return $all[$slug];
    }

    public function index(): void
    {
        $ents = $this->allowed();
        if (!$ents) {
            throw new \App\Core\HttpException(403);
        }
        $this->view('exchange/index', ['title' => 'ورودی و خروجی داده (Excel)', 'ents' => $ents, 'result' => null, 'chunk' => self::CHUNK, 'maxBytes' => self::MAX_BYTES, 'sel' => '', 'errToken' => ''], 'exchange');
    }

    public function template(array $p): never
    {
        $slug = (string) $p['slug'];
        $this->entity($slug);
        $format = $this->input('format', 'xlsx');
        if ($format === 'csv') {
            $this->sendCsv($slug . '-sample.csv', DataExchange::headers($slug), DataExchange::samples($slug));
        }
        $this->sendXlsx($slug . '-sample.xlsx', DataExchange::xlsxFile($slug, DataExchange::samples($slug)));
    }

    public function export(array $p): never
    {
        @set_time_limit(0);
        $slug = (string) $p['slug'];
        $this->entity($slug);
        \App\Core\Audit::log('exchange.export', $slug, null, ['format' => $this->input('format', 'xlsx')]);
        if ($this->input('format', 'xlsx') === 'csv') {
            $this->sendCsv($slug . '-' . date('Ymd') . '.csv', DataExchange::headers($slug), DataExchange::export($slug, $this->cid()));
        }
        $this->sendXlsx($slug . '-' . date('Ymd') . '.xlsx', DataExchange::xlsxFile($slug, DataExchange::export($slug, $this->cid())));
    }

    /** @param iterable<list<mixed>> $rows */
    private function sendCsv(string $name, array $header, iterable $rows): never
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('Cache-Control: no-store');
        $out = fopen('php://output', 'wb');
        fwrite($out, "\xEF\xBB\xBF");
        $safe = static fn ($v) => ($s = (string) $v) !== '' && in_array($s[0], ['=', '+', '-', '@', "\t", "\r"], true) && !preg_match('/^-?\d+$/', $s) ? "'" . $s : $s;
        fputcsv($out, $header, ',', '"', '');
        foreach ($rows as $r) {
            fputcsv($out, array_map($safe, array_values($r)), ',', '"', '');
        }
        fclose($out);
        exit;
    }

    private function sendXlsx(string $name, string $tmp): never
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('Content-Length: ' . filesize($tmp));
        header('Cache-Control: no-store');
        readfile($tmp);
        @unlink($tmp);
        exit;
    }

    private function json(array $j): never
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($j, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /** آپلود تکه‌ای: مستقل از upload_max_filesize و post_max_size هاست (هر تکه ۵۱۲ کیلوبایت). */
    public function chunk(): void
    {
        if (!$this->allowed()) {
            $this->json(['ok' => false, 'error' => 'دسترسی ندارید.']);
        }
        $id = (string) ($_POST['id'] ?? '');
        $i = (int) ($_POST['i'] ?? -1);
        $n = (int) ($_POST['n'] ?? 0);
        $f = $_FILES['part'] ?? null;
        if (!preg_match('/^[a-f0-9]{32}$/', $id) || $i < 0 || $n < 1 || $i >= $n || $n > self::MAX_CHUNKS) {
            $this->json(['ok' => false, 'error' => 'پارامتر آپلود نامعتبر است.']);
        }
        if (!is_array($f) || (int) ($f['error'] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file((string) $f['tmp_name'])) {
            $this->json(['ok' => false, 'error' => 'تکه آپلود نشد (کد ' . (is_array($f) ? (int) ($f['error'] ?? 1) : 4) . ').']);
        }
        if ((int) $f['size'] > self::CHUNK + 1024) {
            $this->json(['ok' => false, 'error' => 'اندازه‌ی تکه بیش از حد مجاز است.']);
        }
        $dir = self::dir('up-' . Auth::companyId() . '-' . $id);
        foreach (glob(self::dir() . '/up-*', GLOB_ONLYDIR) ?: [] as $old) {
            if (filemtime($old) < time() - 86400) {
                array_map('unlink', glob($old . '/*') ?: []);
                @rmdir($old);
            }
        }
        if (!move_uploaded_file((string) $f['tmp_name'], $dir . '/' . $i . '.part')) {
            $this->json(['ok' => false, 'error' => 'ذخیره‌ی تکه روی سرور ممکن نشد (دسترسی نوشتن storage/exchange یا فضای دیسک).']);
        }
        $this->json(['ok' => true]);
    }

    /** پایان آپلود: چسباندن تکه‌ها به یک فایل و بررسی اندازه */
    public function finish(): void
    {
        if (!$this->allowed()) {
            $this->json(['ok' => false, 'error' => 'دسترسی ندارید.']);
        }
        $id = (string) ($_POST['id'] ?? '');
        $n = (int) ($_POST['n'] ?? 0);
        $size = (int) ($_POST['size'] ?? 0);
        if (!preg_match('/^[a-f0-9]{32}$/', $id) || $n < 1 || $n > self::MAX_CHUNKS || $size < 1 || $size > self::MAX_BYTES || $n !== max(1, (int) ceil($size / self::CHUNK))) {
            $this->json(['ok' => false, 'error' => 'پارامتر نامعتبر است.']);
        }
        $dir = self::dir('up-' . Auth::companyId() . '-' . $id);
        $dst = $dir . '/file.dat';
        $out = fopen($dst, 'wb');
        $sum = 0;
        for ($i = 0; $i < $n; $i++) {
            $part = $dir . '/' . $i . '.part';
            if (!is_file($part)) {
                fclose($out);
                $this->json(['ok' => false, 'error' => 'تکه‌ی ' . ($i + 1) . ' از ' . $n . ' نرسیده است؛ دوباره آپلود کنید.']);
            }
            $in = fopen($part, 'rb');
            $sum += (int) stream_copy_to_stream($in, $out);
            fclose($in);
            @unlink($part);
        }
        fclose($out);
        if ($sum > self::MAX_BYTES || $sum !== $size) {
            @unlink($dst);
            $this->json(['ok' => false, 'error' => 'اندازه‌ی فایل دریافتی با فایل اصلی نمی‌خواند؛ دوباره آپلود کنید.']);
        }
        $this->json(['ok' => true]);
    }

    /** بررسی یا ثبت فایل آپلودشده (با آپلود تکه‌ای: upload_id؛ بدون JavaScript: فیلد file معمولی) */
    public function run(): void
    {
        $slug = $this->input('entity');
        $ent = $this->entity($slug);
        $apply = $this->input('mode') === 'import';
        $uid = $this->input('upload_id');
        $dir = null;
        if (preg_match('/^[a-f0-9]{32}$/', $uid) && is_file(self::dir('up-' . Auth::companyId() . '-' . $uid) . '/file.dat')) {
            $dir = self::dir('up-' . Auth::companyId() . '-' . $uid);
            $file = $dir . '/file.dat';
        } else {
            $f = $_FILES['file'] ?? null;
            if (!is_array($f) || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string) $f['tmp_name'])) {
                $this->fail('/exchange', ['فایل را انتخاب کنید (یا آپلود تکه‌ای کامل نشده است).']);
            }
            if ((int) ($f['size'] ?? 0) < 1 || (int) $f['size'] > self::MAX_BYTES) {
                $this->fail('/exchange', ['حداکثر حجم مجاز هر فایل ۱۰۰ مگابایت است.']);
            }
            $uid = bin2hex(random_bytes(16));
            $dir = self::dir('up-' . Auth::companyId() . '-' . $uid);
            $file = $dir . '/file.dat';
            if (!move_uploaded_file((string) $f['tmp_name'], $file)) {
                $this->fail('/exchange', ['ذخیره‌ی فایل روی سرور ممکن نشد.']);
            }
        }
        $errToken = bin2hex(random_bytes(8));
        $errFile = self::dir() . '/err-' . Auth::companyId() . '-' . $errToken . '.csv';
        try {
            $result = DataExchange::process($slug, $file, $this->cid(), $apply, $errFile);
        } catch (UserError $e) {
            $this->fail('/exchange', [$e->getMessage()]);
        }
        if ($apply) {
            array_map('unlink', glob($dir . '/*') ?: []);
            @rmdir($dir);
            $uid = '';
        }
        if ($result['bad'] === 0) {
            @unlink($errFile);
            $errToken = '';
        }
        $this->view('exchange/index', ['title' => 'ورودی و خروجی داده (Excel)', 'ents' => $this->allowed(), 'result' => $result + ['apply' => $apply, 'entity' => $slug, 'label' => $ent['label'], 'upload_id' => $uid], 'chunk' => self::CHUNK, 'maxBytes' => self::MAX_BYTES, 'sel' => $slug, 'errToken' => $errToken], 'exchange');
    }

    /** دانلود گزارش خطای آخرین درون‌ریزی (CSV) */
    public function errors(): never
    {
        $t = $this->input('t');
        $f = self::dir() . '/err-' . Auth::companyId() . '-' . $t . '.csv';
        if (!$this->allowed() || !preg_match('/^[a-f0-9]{16}$/', $t) || !is_file($f)) {
            $this->notFound();
        }
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="import-errors.csv"');
        header('Cache-Control: no-store');
        readfile($f);
        exit;
    }
}
