<?php
declare(strict_types=1);

namespace App\Services\Voice;

use App\Core\Database as DB;
use App\Core\Env;
use App\Core\UserError;
use App\Services\CsatService;
use App\Services\Integrations;

/**
 * هستهی تلفن و پاسخگوی صوتی: چرخهی عمر تماس، ذخیرهی امن فایل صوتی، نگهداری/پاکسازی و آزمون اتصال.
 * فایل‌های صوتی فقط در storage/voice/{company}/{نام تصادفی}.{wav|mp3|ogg} (بیرون از وب‌روت) و پخش فقط با مسیر مجازدار.
 * متن مکالمه و کلیدها هرگز در لاگ نمی‌آید.
 */
final class VoiceService
{
    public const STATUSES = ['active' => 'در جریان', 'ended' => 'پایان‌یافته', 'transferred' => 'منتقل‌شده'];
    public const FORMATS = ['wav' => 'audio/wav', 'mp3' => 'audio/mpeg', 'ogg' => 'audio/ogg'];
    public const MAX_AUDIO = 5242880;       // ۵ مگابایت برای هر تکه صدا
    public const MAX_BODY = 8388608;        // ۸ مگابایت کل بدنهی وب‌هوک

    public static function dir(): string
    {
        return BASE_PATH . '/storage/voice';
    }

    /** در حالت شبیه‌ساز فقط APP_ENV=local؛ در production هرگز فعال نمی‌شود. */
    public static function isSimulator(int $cid): bool
    {
        return Integrations::get('voice_provider', $cid) === 'log' && Env::get('APP_ENV') === 'local';
    }

    public static function enabled(int $cid): bool
    {
        if (Integrations::get('voice_enabled', $cid) !== '1') {
            return false;
        }
        $p = Integrations::get('voice_provider', $cid);
        return $p === 'webhook' || $p === 'asterisk_ari' || self::isSimulator($cid);
    }

    public static function digits(string $s): string
    {
        return strtr($s, ['۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);
    }

    /** شمارهی تماس‌گیرنده: موبایل ایران به شکل 09xxxxxxxxx؛ در غیر این صورت فقط ارقام و + (حداکثر ۲۰). */
    public static function normalizeNumber(string $n): string
    {
        $n = preg_replace('/[^0-9+]/', '', self::digits($n)) ?? '';
        $d = ltrim($n, '+');
        if (preg_match('/^(?:0098|98)(9\d{9})$/', $d, $m) || preg_match('/^0?(9\d{9})$/', $d, $m)) {
            return '0' . $m[1];
        }
        return mb_substr($n, 0, 20);
    }

    public static function maxTurns(int $cid): int
    {
        $n = (int) Integrations::get('voice_max_turns', $cid);
        return $n >= 1 && $n <= 30 ? $n : 8;
    }

    public static function retentionDays(int $cid): int
    {
        $n = (int) Integrations::get('voice_retention_days', $cid);
        return $n >= 1 && $n <= 365 ? $n : 30;
    }

    /** ضبط فقط وقتی مجاز است که روشن باشد و متن اعلام ضبط خالی نباشد (اعلام پیش از ضبط). */
    public static function recordAllowed(int $cid): bool
    {
        return Integrations::get('voice_record', $cid) === '1' && trim(Integrations::get('voice_record_notice', $cid)) !== '';
    }

    public static function log(string $tag, string $detail = ''): void
    {
        // فقط برچسب و کد وضعیت؛ هرگز متن مشتری، کلید یا توکن
        $detail = preg_replace('/[^A-Za-z0-9 _=.:\-]/', '', $detail) ?? '';
        @file_put_contents(BASE_PATH . '/storage/logs/voice.log', date('c') . " $tag " . mb_substr($detail, 0, 160) . "\n", FILE_APPEND | LOCK_EX);
    }

    // ---------- تماس‌ها ----------

    /** @return array{0:array,1:bool} [ردیف تماس، آیا تازه ساخته شد] */
    public static function startCall(int $cid, string $providerCallId, string $from): array
    {
        $row = DB::one('SELECT * FROM voice_calls WHERE company_id = ? AND provider_call_id = ?', [$cid, $providerCallId]);
        if ($row) {
            return [$row, false];
        }
        $num = self::normalizeNumber($from);
        $custId = null;
        if (preg_match('/^09\d{9}$/', $num)) {
            $m = DB::all('SELECT id FROM customers WHERE company_id = ? AND mobile = ? LIMIT 2', [$cid, $num]);
            $custId = count($m) === 1 ? (int) $m[0]['id'] : null;   // شمارهی مشترک بین چند مشتری = بدون تطبیق
        }
        $mode = Integrations::get('voice_ai_mode', $cid);
        $mode = in_array($mode, ['assist', 'auto'], true) ? $mode : 'off';
        $now = date('Y-m-d H:i:s');
        try {
            $id = DB::insert(
                'INSERT INTO voice_calls (company_id, provider_call_id, caller_number, customer_id, status, verified, verify_fails, mode, started_at, duration_sec, recording_consent, created_at)
                 VALUES (?, ?, ?, ?, ?, 0, 0, ?, ?, 0, ?, ?)',
                [$cid, $providerCallId, $num, $custId, 'active', $mode, $now, self::recordAllowed($cid) ? 1 : 0, $now]
            );
        } catch (\PDOException) {
            $row = DB::one('SELECT * FROM voice_calls WHERE company_id = ? AND provider_call_id = ?', [$cid, $providerCallId]);
            if ($row) {
                return [$row, false];
            }
            throw new UserError('ثبت تماس ممکن نشد.');
        }
        return [DB::one('SELECT * FROM voice_calls WHERE id = ?', [$id]) ?? [], true];
    }

    public static function addTurn(int $callId, int $cid, string $role, string $text, ?string $audioPath = null): int
    {
        return (int) DB::tx(function () use ($callId, $cid, $role, $text, $audioPath) {
            $seq = (int) DB::scalar('SELECT COALESCE(MAX(seq), 0) FROM voice_turns WHERE call_id = ?', [$callId]) + 1;
            return DB::insert(
                'INSERT INTO voice_turns (call_id, company_id, seq, role, text, audio_path, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$callId, $cid, $seq, $role, mb_substr($text, 0, 2000), $audioPath, date('Y-m-d H:i:s')]
            );
        });
    }

    public static function callerTurns(int $callId): int
    {
        return (int) DB::scalar("SELECT COUNT(*) FROM voice_turns WHERE call_id = ? AND role = 'caller'", [$callId]);
    }

    /** پایان تماس: مدت، وضعیت و خلاصه. تکرار فراخوانی بی‌اثر است. */
    public static function endCall(array $call): void
    {
        $cid = (int) $call['company_id'];
        $fresh = DB::one('SELECT * FROM voice_calls WHERE id = ? AND company_id = ?', [(int) $call['id'], $cid]);
        if (!$fresh || $fresh['ended_at'] !== null) {
            return;
        }
        $now = date('Y-m-d H:i:s');
        $dur = max(0, strtotime($now) - (int) strtotime((string) $fresh['started_at']));
        $summary = null;
        if ($fresh['mode'] !== 'off') {
            try {
                $summary = VoiceAgent::summarize($fresh);
            } catch (\Throwable) {
                $summary = null;
            }
        }
        DB::exec(
            'UPDATE voice_calls SET status = ?, ended_at = ?, duration_sec = ?, summary = ? WHERE id = ? AND company_id = ? AND ended_at IS NULL',
            [$fresh['status'] === 'transferred' ? 'transferred' : 'ended', $now, $dur, $summary, (int) $fresh['id'], $cid]
        );
        try {
            CsatService::offerForCall($cid, (int) $fresh['id']);
        } catch (\Throwable) {
            // نظرسنجی نباید پایان تماس را خراب کند
        }
        if ($fresh['status'] === 'transferred' && Integrations::get('voice_cb_enabled', $cid) === '1') {
            self::queueCallback($fresh, $summary);
        }
    }

    /** تماس منتقل‌شده به اپراتور انسانی در صف پیگیری ثبت می‌شود (یک‌بار برای هر تماس)؛ خطای صف نباید پایان تماس را خراب کند. */
    private static function queueCallback(array $call, ?string $summary): void
    {
        try {
            $cid = (int) $call['company_id'];
            if (DB::scalar('SELECT 1 FROM callbacks WHERE company_id = ? AND call_id = ?', [$cid, (int) $call['id']])) {
                return;
            }
            $now = date('Y-m-d H:i:s');
            DB::insert(
                'INSERT INTO callbacks (company_id, call_id, customer_id, phone, reason, assignee_id, due_at, status, created_by, created_at) VALUES (?, ?, ?, ?, ?, NULL, ?, ?, NULL, ?)',
                [$cid, (int) $call['id'], $call['customer_id'] ?: null, (string) $call['caller_number'], mb_substr('تماس به اپراتور انسانی منتقل شد' . ($summary ? ': ' . $summary : ''), 0, 500), date('Y-m-d H:i:s', time() + max(1, (int) Integrations::get('voice_cb_hours', $cid)) * 3600), 'open', $now]
            );
        } catch (\Throwable) {
            // جدول صف در نسخه‌های قدیمی‌تر ممکن است نباشد
        }
    }

    // ---------- فایل صوتی ----------

    /** @return string مسیر نسبی ذخیره‌شده در دیتابیس: {company}/{32hex}.{ext} */
    public static function saveAudio(int $cid, string $bytes, string $fmt): string
    {
        if (!isset(self::FORMATS[$fmt]) || $bytes === '' || strlen($bytes) > self::MAX_AUDIO) {
            throw new UserError('فایل صوتی نامعتبر است.');
        }
        $dir = self::dir() . '/' . $cid;
        if (!is_dir($dir) && !@mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new UserError('پوشهی ذخیرهی صدا قابل ساخت نیست.');
        }
        $name = bin2hex(random_bytes(16)) . '.' . $fmt;
        if (@file_put_contents($dir . '/' . $name, $bytes, LOCK_EX) === false) {
            throw new UserError('ذخیرهی فایل صوتی ممکن نشد.');
        }
        @chmod($dir . '/' . $name, 0640);
        return $cid . '/' . $name;
    }

    /** مسیر کامل فقط اگر ساختار مجاز، متعلق به همین شرکت و داخل storage/voice باشد؛ وگرنه null. */
    public static function audioFullPath(string $rel, int $cid): ?string
    {
        if (!preg_match('#^(\d+)/[a-f0-9]{32}\.(wav|mp3|ogg)$#', $rel, $m) || (int) $m[1] !== $cid) {
            return null;
        }
        $root = realpath(self::dir());
        $real = realpath(self::dir() . '/' . $rel);
        if ($root === false || $real === false || !str_starts_with($real, $root . DIRECTORY_SEPARATOR) || !is_file($real)) {
            return null;
        }
        return $real;
    }

    public static function mimeFor(string $rel): string
    {
        return self::FORMATS[strtolower(pathinfo($rel, PATHINFO_EXTENSION))] ?? 'application/octet-stream';
    }

    /** نوع صدا را از امضای فایل تشخیص می‌دهد (به ادعای فرستنده اعتماد نمی‌شود). */
    public static function sniff(string $b): ?string
    {
        if (strlen($b) >= 12 && str_starts_with($b, 'RIFF') && substr($b, 8, 4) === 'WAVE') {
            return 'wav';
        }
        if (str_starts_with($b, 'OggS')) {
            return 'ogg';
        }
        if (str_starts_with($b, 'ID3') || (strlen($b) > 2 && ord($b[0]) === 0xFF && (ord($b[1]) & 0xE0) === 0xE0)) {
            return 'mp3';
        }
        return null;
    }

    /** حذف همهی فایل‌های صوتی یک تماس؛ متن مکالمه می‌ماند. @return int تعداد فایل حذف‌شده */
    public static function deleteCallAudio(int $callId, int $cid): int
    {
        $n = 0;
        foreach (DB::all('SELECT id, audio_path FROM voice_turns WHERE call_id = ? AND company_id = ? AND audio_path IS NOT NULL', [$callId, $cid]) as $t) {
            $f = self::audioFullPath((string) $t['audio_path'], $cid);
            if ($f !== null && @unlink($f)) {
                $n++;
            }
        }
        DB::exec('UPDATE voice_turns SET audio_path = NULL WHERE call_id = ? AND company_id = ?', [$callId, $cid]);
        DB::exec('UPDATE voice_calls SET recording_path = NULL WHERE id = ? AND company_id = ?', [$callId, $cid]);
        return $n;
    }

    /**
     * پاکسازی فایل‌های صوتی قدیمی‌تر از voice_retention_days هر شرکت (متن می‌ماند) و شمارنده‌های قدیمی نرخ‌محدودی.
     * @return array{files:int,hits:int}
     */
    public static function purge(?int $now = null): array
    {
        $now ??= time();
        $files = 0;
        $cids = array_map('intval', array_column(DB::all('SELECT DISTINCT company_id FROM voice_turns WHERE audio_path IS NOT NULL'), 'company_id'));
        if (is_dir(self::dir())) {
            foreach (glob(self::dir() . '/*', GLOB_ONLYDIR) ?: [] as $d) {
                $cids[] = (int) basename($d);
            }
        }
        foreach (array_unique($cids) as $cid) {
            if ($cid <= 0) {
                continue;
            }
            $cut = $now - self::retentionDays($cid) * 86400;
            $cutDt = date('Y-m-d H:i:s', $cut);
            foreach (DB::all('SELECT id, audio_path FROM voice_turns WHERE company_id = ? AND audio_path IS NOT NULL AND created_at < ?', [$cid, $cutDt]) as $t) {
                $f = self::audioFullPath((string) $t['audio_path'], $cid);
                if ($f !== null && @unlink($f)) {
                    $files++;
                }
                DB::exec('UPDATE voice_turns SET audio_path = NULL WHERE id = ? AND company_id = ?', [(int) $t['id'], $cid]);
            }
            DB::exec('UPDATE voice_calls SET recording_path = NULL WHERE company_id = ? AND recording_path IS NOT NULL AND started_at < ?', [$cid, $cutDt]);
            // فایل‌های یتیم (بدون ردیف) که از مهلت گذشته‌اند
            foreach (glob(self::dir() . '/' . $cid . '/*') ?: [] as $f) {
                if (is_file($f) && preg_match('/^[a-f0-9]{32}\.(wav|mp3|ogg)$/', basename($f)) && filemtime($f) < $cut) {
                    if (@unlink($f)) {
                        $files++;
                    }
                }
            }
        }
        $hits = DB::exec('DELETE FROM voice_hits WHERE created_at < ?', [date('Y-m-d H:i:s', $now - 86400)]);
        return ['files' => $files, 'hits' => $hits];
    }

    // ---------- آزمون ----------

    /** TTS یک جمله و دوباره STT. در شبیه‌ساز بدون شبکه. @return array{ok:bool,message:string} */
    public static function selfTest(int $cid): array
    {
        $sentence = 'سلام، این یک آزمون اتصال است.';
        try {
            $audio = SpeechClient::tts($cid, $sentence);
            $heard = SpeechClient::stt($cid, $audio['bytes'], $audio['format']);
        } catch (UserError $e) {
            return ['ok' => false, 'message' => 'آزمون گفتار ناموفق: ' . $e->getMessage()];
        } catch (\Throwable) {
            return ['ok' => false, 'message' => 'آزمون گفتار ناموفق: خطای ارتباط.'];
        }
        if (trim($heard) === '') {
            return ['ok' => false, 'message' => 'تبدیل متن به گفتار انجام شد اما گفتار به متن متنی برنگرداند.'];
        }
        $sim = self::isSimulator($cid);
        if ($sim && trim($heard) !== $sentence) {
            return ['ok' => false, 'message' => 'شبیه‌ساز: متن بازگشتی با متن اصلی یکی نیست.'];
        }
        return ['ok' => true, 'message' => $sim ? 'آزمون موفق (شبیه‌ساز، بدون شبکه): متن به گفتار و دوباره به متن برگشت.' : 'آزمون موفق: یک جمله به گفتار و دوباره به متن تبدیل شد.'];
    }
}
