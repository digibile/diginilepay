<?php
declare(strict_types=1);

namespace App\Services\Email;

use App\Core\Env;

/**
 * کلاینت SMTP خالص PHP (stream_socket_client): AUTH LOGIN/PLAIN، STARTTLS، SSL ضمنی، بدون رمزنگاری (فقط شبکه‌ی داخلی).
 * مرجع: RFC 5321 (SMTP)، RFC 3207 (STARTTLS)، RFC 4954 (AUTH)، RFC 2047.
 * با سرور ساختگی محلی آزمایش شده؛ untested with real service (سرور SMTP واقعی).
 * خطاها فارسی‌اند و هرگز رمز یا متن پاسخ سرور را شامل نمی‌شوند (فقط کد).
 */
final class SmtpClient
{
    /** @var resource|null */
    private $fp = null;
    /** @var list<string> قابلیت‌های اعلام‌شده در EHLO (بزرگ‌حروف) */
    private array $caps = [];

    public function __construct(private string $host, private int $port, private string $secure, private string $user, private string $pass, private int $timeout = 15)
    {
    }

    /** اتصال به آدرس‌های داخلی مجاز است (رله‌ی سازمانی)؛ حلقه‌ی بازگشت/لینک‌محلی/متادیتا فقط در APP_ENV=local */
    public static function hostAllowed(string $host): bool
    {
        $ip = filter_var($host, FILTER_VALIDATE_IP) ? $host : gethostbyname($host);
        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            return false;
        }
        if (Env::get('APP_ENV') === 'local') {
            return true;
        }
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) && !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            return false;
        }
        $packed = inet_pton($ip);
        if ($packed === false) {
            return false;
        }
        if (strlen($packed) === 4) {
            $a = ord($packed[0]);
            $b = ord($packed[1]);
            return !($a === 127 || $a === 0 || ($a === 169 && $b === 254) || $a >= 224);
        }
        return $ip !== '::1' && $ip !== '::' && !str_starts_with(strtolower($ip), 'fe80');
    }

    private static function isPrivate(string $host): bool
    {
        $ip = filter_var($host, FILTER_VALIDATE_IP) ? $host : gethostbyname($host);
        return filter_var($ip, FILTER_VALIDATE_IP) !== false
            && !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
    }

    /** @throws SmtpException */
    public function deliver(string $from, string $to, string $message): void
    {
        $this->connect();
        try {
            $this->expect(220, 'greeting');
            $this->ehlo();
            if ($this->secure === 'tls') {
                if (!in_array('STARTTLS', $this->caps, true)) {
                    throw new SmtpException('سرور ایمیل STARTTLS را پشتیبانی نمی‌کند (برای جلوگیری از ارسال بدون رمزنگاری متوقف شد).');
                }
                $this->cmd('STARTTLS', 220);
                if (@stream_socket_enable_crypto($this->fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT) !== true) {
                    throw new SmtpException('برقراری ارتباط امن (TLS) با سرور ایمیل ناموفق بود؛ گواهی سرور را بررسی کنید.');
                }
                $this->ehlo();
            }
            if ($this->user !== '') {
                $this->auth();
            }
            $this->cmd('MAIL FROM:<' . $from . '>', 250);
            $this->cmd('RCPT TO:<' . $to . '>', [250, 251]);
            $this->cmd('DATA', 354);
            $data = Mime::dotStuff($message);
            if (!str_ends_with($data, "\r\n")) {
                $data .= "\r\n";
            }
            $this->write($data . ".\r\n");
            $this->expect(250, 'data');
            try {
                $this->cmd('QUIT', 221);
            } catch (SmtpException) {
            }
        } finally {
            $this->close();
        }
    }

    /** آزمون اتصال و احراز هویت بدون ارسال نامه */
    public function probe(): void
    {
        $this->connect();
        try {
            $this->expect(220, 'greeting');
            $this->ehlo();
            if ($this->secure === 'tls') {
                if (!in_array('STARTTLS', $this->caps, true)) {
                    throw new SmtpException('سرور ایمیل STARTTLS را پشتیبانی نمی‌کند.');
                }
                $this->cmd('STARTTLS', 220);
                if (@stream_socket_enable_crypto($this->fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT) !== true) {
                    throw new SmtpException('برقراری ارتباط امن (TLS) با سرور ایمیل ناموفق بود؛ گواهی سرور را بررسی کنید.');
                }
                $this->ehlo();
            }
            if ($this->user !== '') {
                $this->auth();
            }
            $this->cmd('QUIT', 221);
        } finally {
            $this->close();
        }
    }

    private function connect(): void
    {
        if (!self::hostAllowed($this->host)) {
            throw new SmtpException('آدرس سرور ایمیل مجاز نیست.');
        }
        if ($this->secure === 'none' && $this->user !== '' && !self::isPrivate($this->host) && !(Env::get('APP_ENV') === 'local')) {
            throw new SmtpException('ارسال نام کاربری و رمز بدون رمزنگاری فقط برای سرور داخلی مجاز است؛ STARTTLS یا SSL را انتخاب کنید.');
        }
        $ip = filter_var($this->host, FILTER_VALIDATE_IP) ? $this->host : gethostbyname($this->host);
        $ssl = [
            'verify_peer' => true, 'verify_peer_name' => true, 'allow_self_signed' => false,
            'peer_name' => $this->host, 'SNI_enabled' => true, 'SNI_server_name' => $this->host,
            'disable_compression' => true,
        ];
        $ca = Env::get('APP_ENV') === 'local' ? (string) Env::get('EMAIL_TEST_CAFILE', '') : '';   // فقط آزمون محلی
        if ($ca !== '' && is_file($ca)) {
            $ssl['cafile'] = $ca;
        }
        $ctx = stream_context_create(['ssl' => $ssl]);
        $target = ($this->secure === 'ssl' ? 'ssl://' : 'tcp://') . (str_contains($ip, ':') ? '[' . $ip . ']' : $ip) . ':' . $this->port;
        $fp = @stream_socket_client($target, $errno, $errstr, $this->timeout, STREAM_CLIENT_CONNECT, $ctx);
        if ($fp === false) {
            throw new SmtpException($this->secure === 'ssl' ? 'اتصال امن (SSL) به سرور ایمیل برقرار نشد.' : 'اتصال به سرور ایمیل برقرار نشد.');
        }
        stream_set_timeout($fp, $this->timeout);
        $this->fp = $fp;
    }

    private function close(): void
    {
        if (is_resource($this->fp)) {
            @fclose($this->fp);
        }
        $this->fp = null;
    }

    private function ehlo(): void
    {
        $name = preg_replace('/[^A-Za-z0-9.\-]/', '', (string) gethostname()) ?: 'localhost';
        $lines = $this->cmd('EHLO ' . $name, 250);
        $this->caps = [];
        foreach (array_slice($lines, 1) as $l) {
            $this->caps[] = strtoupper(trim(substr($l, 4)));
        }
    }

    private function auth(): void
    {
        $mechs = [];
        foreach ($this->caps as $c) {
            if (str_starts_with($c, 'AUTH ') || str_starts_with($c, 'AUTH=')) {
                $mechs = array_merge($mechs, preg_split('/\s+/', substr($c, 5)) ?: []);
            }
        }
        if (in_array('LOGIN', $mechs, true)) {
            $this->cmd('AUTH LOGIN', 334);
            $this->cmd(base64_encode($this->user), 334, true);
            $this->cmd(base64_encode($this->pass), 235, true, 'نام کاربری یا رمز سرور ایمیل پذیرفته نشد.');
        } elseif (in_array('PLAIN', $mechs, true)) {
            $this->cmd('AUTH PLAIN ' . base64_encode("\0" . $this->user . "\0" . $this->pass), 235, true, 'نام کاربری یا رمز سرور ایمیل پذیرفته نشد.');
        } else {
            throw new SmtpException('سرور ایمیل روش احراز هویت LOGIN یا PLAIN را پشتیبانی نمی‌کند.');
        }
    }

    /** @param int|list<int> $ok  @return list<string> خطوط پاسخ */
    private function cmd(string $line, int|array $ok, bool $secret = false, string $failMsg = ''): array
    {
        $this->write($line . "\r\n");
        return $this->expect($ok, $secret ? 'auth' : strtok($line, ' '), $failMsg);
    }

    private function write(string $data): void
    {
        $len = strlen($data);
        $off = 0;
        while ($off < $len) {
            $n = @fwrite($this->fp, substr($data, $off, 8192));
            if ($n === false || $n === 0) {
                throw new SmtpException('ارسال داده به سرور ایمیل قطع شد.');
            }
            $off += $n;
        }
    }

    /** پاسخ چندخطی RFC 5321: خطوط «250-…» تا خط «250 …» @return list<string> */
    private function read(): array
    {
        $lines = [];
        for ($i = 0; $i < 100; $i++) {
            $l = fgets($this->fp, 2048);
            if ($l === false) {
                $meta = is_resource($this->fp) ? stream_get_meta_data($this->fp) : [];
                throw new SmtpException(!empty($meta['timed_out']) ? 'پاسخ سرور ایمیل به‌موقع نرسید (timeout).' : 'ارتباط با سرور ایمیل ناگهان قطع شد.');
            }
            $l = rtrim($l, "\r\n");
            $lines[] = $l;
            if (!preg_match('/^\d{3}-/', $l)) {
                break;
            }
        }
        return $lines;
    }

    /** @param int|list<int> $ok  @return list<string> */
    private function expect(int|array $ok, string $what, string $failMsg = ''): array
    {
        $lines = $this->read();
        $code = (int) substr($lines[0] ?? '', 0, 3);
        $last = (int) substr((string) end($lines), 0, 3);
        if ($last !== $code || !in_array($code, (array) $ok, true)) {
            throw new SmtpException(($failMsg !== '' ? $failMsg . ' ' : 'سرور ایمیل درخواست را نپذیرفت. ') . '(کد ' . ($code > 0 ? $code : '؟') . ')');
        }
        return $lines;
    }
}
