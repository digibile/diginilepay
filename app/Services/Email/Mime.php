<?php
declare(strict_types=1);

namespace App\Services\Email;

/** ساخت پیام ایمیل UTF-8 (RFC 5322 / RFC 2047) با جلوگیری کامل از تزریق هدر. */
final class Mime
{
    /** حذف هر CR/LF/NUL و کاراکتر کنترلی از مقدار هدر */
    public static function clean(string $v): string
    {
        return trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $v));
    }

    /** آدرس ساده و امن یا null (CR/LF/فاصله/<>/کاما پذیرفته نمی‌شود) */
    public static function address(string $a): ?string
    {
        $a = trim($a);
        if ($a === '' || strlen($a) > 190 || preg_match('/[\x00-\x20\x7F<>,;"\\\\]/', $a) || !filter_var($a, FILTER_VALIDATE_EMAIL)) {
            return null;
        }
        return $a;
    }

    /** RFC 2047 (B-encoding) با برش امن UTF-8؛ متن ASCII ساده بدون تغییر می‌ماند. */
    public static function encodeWord(string $text): string
    {
        $text = self::clean($text);
        if ($text === '' || preg_match('/^[\x20-\x7E]*$/', $text)) {
            return $text;
        }
        $words = [];
        $cur = '';
        foreach (preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $ch) {
            if (strlen($cur) + strlen($ch) > 42) {
                $words[] = $cur;
                $cur = '';
            }
            $cur .= $ch;
        }
        if ($cur !== '') {
            $words[] = $cur;
        }
        return implode("\r\n ", array_map(static fn (string $w) => '=?UTF-8?B?' . base64_encode($w) . '?=', $words));
    }

    /** نام نمایشی فرستنده/گیرنده: همیشه RFC2047 یا quoted-string */
    public static function displayName(string $name): string
    {
        $name = self::clean($name);
        if ($name === '') {
            return '';
        }
        if (!preg_match('/^[\x20-\x7E]*$/', $name)) {
            return self::encodeWord($name);
        }
        return '"' . addcslashes($name, '"\\') . '"';
    }

    /** dot-stuffing برای مرحله‌ی DATA (RFC 5321 §4.5.2) */
    public static function dotStuff(string $data): string
    {
        return (string) preg_replace('/^\./m', '..', $data);
    }

    /**
     * @param array{from:string,from_name?:string,to:string,subject:string,body:string,reply_to?:string,host?:string} $m  آدرس‌ها باید قبلاً با address() معتبر شده باشند
     */
    public static function build(array $m): string
    {
        $from = self::address($m['from']);
        $to = self::address($m['to']);
        if ($from === null || $to === null) {
            throw new \InvalidArgumentException('آدرس ایمیل نامعتبر است.');
        }
        $dom = substr(strrchr($from, '@') ?: '@localhost', 1);
        $fromName = self::displayName($m['from_name'] ?? '');
        $h = [
            'Date: ' . date('r'),
            'From: ' . ($fromName !== '' ? $fromName . ' <' . $from . '>' : $from),
            'To: <' . $to . '>',
            'Subject: ' . self::encodeWord($m['subject']),
        ];
        $rt = isset($m['reply_to']) && $m['reply_to'] !== '' ? self::address($m['reply_to']) : null;
        if ($rt !== null) {
            $h[] = 'Reply-To: <' . $rt . '>';
        }
        $h[] = 'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $dom . '>';
        $h[] = 'MIME-Version: 1.0';
        $h[] = 'Content-Type: text/plain; charset=UTF-8';
        $h[] = 'Content-Transfer-Encoding: base64';
        $h[] = 'Auto-Submitted: auto-generated';
        $body = str_replace(["\r\n", "\r"], "\n", $m['body']);
        $body = str_replace("\n", "\r\n", $body);
        return implode("\r\n", $h) . "\r\n\r\n" . chunk_split(base64_encode($body), 76, "\r\n");
    }
}
