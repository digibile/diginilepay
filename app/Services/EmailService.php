<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database as DB;
use App\Core\Env;
use App\Services\Email\Mime;
use App\Services\Email\SmtpClient;
use App\Services\Email\SmtpException;
use App\Services\Gateway\Http;

/**
 * ایمیل اطلاع‌رسانی و دستی (نه OTP/رمز عبور). درایورها: smtp (PHP خالص)، log (فقط APP_ENV=local)، off.
 * ایمیل‌ها در email_outbox ثبت می‌شوند؛ ارسال بلافاصله انجام می‌شود و ناموفق‌ها تا 3 بار با flush() (cron) تکرار می‌شوند.
 * SMTP فقط با سرور ساختگی محلی آزمایش شده است؛ untested with real service.
 * مستندات: https://www.rfc-editor.org/rfc/rfc5321 ، https://www.rfc-editor.org/rfc/rfc3207 ، https://www.rfc-editor.org/rfc/rfc2047
 */
final class EmailService
{
    public const MAX_ATTEMPTS = 3;
    public const STATUS_LABELS = ['queued' => 'در صف', 'sent' => 'ارسال شده', 'failed' => 'ناموفق'];

    /** 'smtp' | 'log' | '' (غیرفعال یا ناقص) */
    public static function driver(int $cid): string
    {
        $d = Integrations::get('email_driver', $cid);
        if ($d === 'log') {
            return Env::get('APP_ENV') === 'local' ? 'log' : '';
        }
        if ($d === 'smtp' && Integrations::get('email_smtp_host', $cid) !== '' && Mime::address(Integrations::get('email_from', $cid)) !== null) {
            return 'smtp';
        }
        return '';
    }

    public static function enabled(int $cid): bool
    {
        return self::driver($cid) !== '';
    }

    /** @return array{ok:bool,error:string} */
    public static function sendTest(int $cid, string $to): array
    {
        $to = trim($to);
        if (Mime::address($to) === null) {
            return ['ok' => false, 'error' => 'آدرس ایمیل گیرنده معتبر نیست.'];
        }
        if (!self::enabled($cid)) {
            return ['ok' => false, 'error' => 'سرویس ایمیل غیرفعال یا ناقص است (میزبان و آدرس فرستنده لازم است).'];
        }
        $r = self::deliver($cid, $to, 'ایمیل آزمایشی', "این یک ایمیل آزمایشی از سامانه است.\nاگر آن را می‌بینید، تنظیمات ایمیل درست است.", []);
        return ['ok' => $r['ok'], 'error' => $r['error']];
    }

    /**
     * ثبت در صف و تلاش برای ارسال فوری. opts: reply_to, related_type, related_id, defer (فقط صف)، signature (پیش‌فرض true).
     * @return array{ok:bool,error:string,id:int}
     */
    public static function send(int $cid, string $to, string $subject, string $body, array $opts = []): array
    {
        $to = trim($to);
        if (Mime::address($to) === null) {
            return ['ok' => false, 'error' => 'آدرس ایمیل گیرنده معتبر نیست.', 'id' => 0];
        }
        $subject = mb_substr(Mime::clean($subject), 0, 200);
        if ($subject === '' || trim($body) === '') {
            return ['ok' => false, 'error' => 'موضوع و متن ایمیل الزامی است.', 'id' => 0];
        }
        if (!self::enabled($cid)) {
            return ['ok' => false, 'error' => 'سرویس ایمیل فعال نیست.', 'id' => 0];
        }
        $body = mb_substr($body, 0, 20000);
        $id = DB::insert('INSERT INTO email_outbox (company_id, to_addr, subject, body, status, attempts, related_type, related_id, created_at) VALUES (?, ?, ?, ?, ?, 0, ?, ?, ?)',
            [$cid, $to, $subject, $body, 'queued', isset($opts['related_type']) ? mb_substr((string) $opts['related_type'], 0, 30) : null, isset($opts['related_id']) ? (int) $opts['related_id'] : null, date('Y-m-d H:i:s')]);
        if (!empty($opts['defer'])) {
            return ['ok' => true, 'error' => '', 'id' => $id];
        }
        $r = self::attempt($cid, ['id' => $id, 'to_addr' => $to, 'subject' => $subject, 'body' => $body, 'attempts' => 0], $opts);
        return ['ok' => $r['ok'], 'error' => $r['error'], 'id' => $id];
    }

    /** ارسال صف‌شده‌ها (cron). @return array{sent:int,failed:int} */
    public static function flush(int $cid, int $limit = 50): array
    {
        $res = ['sent' => 0, 'failed' => 0];
        if (!self::enabled($cid)) {
            return $res;
        }
        foreach (DB::all("SELECT id, to_addr, subject, body, attempts FROM email_outbox WHERE company_id = ? AND status = 'queued' AND attempts < ? ORDER BY id LIMIT " . max(1, min(500, $limit)), [$cid, self::MAX_ATTEMPTS]) as $row) {
            self::attempt($cid, $row, [])["ok"] ? $res['sent']++ : $res['failed']++;
        }
        return $res;
    }

    /** ناموفق را دوباره در صف می‌گذارد. */
    public static function requeue(int $cid, int $id): bool
    {
        return DB::exec("UPDATE email_outbox SET status = 'queued', attempts = 0, error = NULL WHERE id = ? AND company_id = ? AND status = 'failed'", [$id, $cid]) > 0;
    }

    /** @return array{ok:bool,error:string} */
    private static function attempt(int $cid, array $row, array $opts): array
    {
        $r = self::deliver($cid, (string) $row['to_addr'], (string) $row['subject'], (string) $row['body'], $opts);
        $a = (int) $row['attempts'] + 1;
        if ($r['ok']) {
            DB::exec("UPDATE email_outbox SET status = 'sent', attempts = ?, sent_at = ?, error = NULL WHERE id = ?", [$a, date('Y-m-d H:i:s'), $row['id']]);
        } else {
            DB::exec('UPDATE email_outbox SET status = ?, attempts = ?, error = ? WHERE id = ?', [$a >= self::MAX_ATTEMPTS ? 'failed' : 'queued', $a, mb_substr($r['error'], 0, 190), $row['id']]);
        }
        return $r;
    }

    /** @return array{ok:bool,error:string} */
    private static function deliver(int $cid, string $to, string $subject, string $body, array $opts): array
    {
        $driver = self::driver($cid);
        if ($driver === '') {
            return ['ok' => false, 'error' => 'سرویس ایمیل فعال نیست.'];
        }
        $from = Mime::address(Integrations::get('email_from', $cid));
        if ($from === null) {
            return ['ok' => false, 'error' => 'آدرس فرستنده معتبر نیست.'];
        }
        $sig = ($opts['signature'] ?? true) ? trim(Integrations::get('email_signature', $cid)) : '';
        if ($sig !== '') {
            $body = rtrim($body) . "\n\n-- \n" . $sig;
        }
        $replyTo = (string) ($opts['reply_to'] ?? Integrations::get('email_reply_to', $cid));
        try {
            $msg = Mime::build(['from' => $from, 'from_name' => Integrations::get('email_from_name', $cid), 'to' => $to, 'subject' => $subject, 'body' => $body, 'reply_to' => $replyTo]);
            if ($driver === 'log') {
                @file_put_contents(BASE_PATH . '/storage/logs/email.log', date('c') . " TO:$to\n" . $msg . "\n----\n", FILE_APPEND | LOCK_EX);
                return ['ok' => true, 'error' => ''];
            }
            $secure = Integrations::get('email_smtp_secure', $cid);
            $secure = in_array($secure, ['tls', 'ssl', 'none'], true) ? $secure : 'tls';
            $port = (int) Integrations::get('email_smtp_port', $cid);
            (new SmtpClient(Integrations::get('email_smtp_host', $cid), $port > 0 && $port < 65536 ? $port : 587, $secure, Integrations::get('email_smtp_user', $cid), Integrations::get('email_smtp_pass', $cid)))
                ->deliver($from, $to, $msg);
            return ['ok' => true, 'error' => ''];
        } catch (SmtpException $e) {
            Http::log('email/smtp', 'fail');
            return ['ok' => false, 'error' => $e->getMessage()];
        } catch (\Throwable) {
            Http::log('email/smtp', 'error');
            return ['ok' => false, 'error' => 'خطای ارسال ایمیل.'];
        }
    }
}
