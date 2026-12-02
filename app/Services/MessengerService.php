<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database as DB;
use App\Core\Env;
use App\Services\Gateway\Http;

/**
 * هشدار کارکنان در پیام‌رسان‌ها (بله، تلگرام، ایتا، روبیکا، آیگپ، واتس‌اپ، اسلک، دیسکورد، تیمز). پیام فقط رویداد و شماره‌ی رکورد را دارد (بدون نام/موبایل مشتری).
 * ارسال بعد از پاسخ به کاربر انجام می‌شود و در صورت خطا تا 3 بار از طریق bin/notify.php تکرار می‌شود.
 * توجه: untested with real service — این درایورها با سرویس‌های واقعی آزمون نشده‌اند؛ شکل درخواست فقط با سرور ساختگی محلی (MSG_TEST_BASE در APP_ENV=local) بررسی شده است.
 * مستندات: بله https://docs.bale.ai ؛ تلگرام https://core.telegram.org/bots/api#sendmessage ؛ ایتایار https://eitaayar.ir/ ؛
 * روبیکا https://rubika.ir/botapi ؛ آیگپ https://igap.net (مستندات ربات؛ آدرس API از حافظه و تأییدنشده است)؛
 * واتس‌اپ https://developers.facebook.com/docs/whatsapp/cloud-api/reference/messages (متن آزاد فقط در پنجره‌ی ۲۴ ساعته‌ی گفت‌وگو پذیرفته می‌شود)؛
 * اسلک https://api.slack.com/messaging/webhooks ؛ دیسکورد https://discord.com/developers/docs/resources/webhook#execute-webhook ؛
 * تیمز https://learn.microsoft.com/microsoftteams/platform/webhooks-and-connectors/how-to/add-incoming-webhook
 * قرارداد: وب‌هوک‌ها token = آدرس کامل و chat = ''؛ واتس‌اپ token = «phone_id|token».
 */
final class MessengerService
{
    public const EVENTS = ['ticket' => 'تیکت جدید / پاسخ مشتری', 'lead' => 'سرنخ جدید', 'loan' => 'درخواست تسهیلات', 'limit' => 'درخواست تغییر سقف اعتبار', 'payfail' => 'پرداخت آنلاین ناموفق', 'approval' => 'درخواست تأیید دومرحله‌ای'];
    public const CHANNELS = ['bale' => 'بله', 'telegram' => 'تلگرام', 'eitaa' => 'ایتا', 'rubika' => 'روبیکا', 'igap' => 'آیگپ', 'whatsapp' => 'واتس‌اپ', 'slack' => 'اسلک', 'discord' => 'دیسکورد', 'teams' => 'مایکروسافت تیمز', 'log' => 'فایل (آزمایشی)'];
    private const MAX_ATTEMPTS = 3;
    /** دامنه‌های مجاز وب‌هوک: [میزبان دقیق یا پسوند با نقطه‌ی ابتدایی, پیشوند مسیر] */
    private const WEBHOOK_HOSTS = [
        'slack' => [['hooks.slack.com', '/']],
        'discord' => [['discord.com', '/api/webhooks/'], ['discordapp.com', '/api/webhooks/']],
        'teams' => [['webhook.office.com', '/'], ['.logic.azure.com', '/']],
    ];
    private static bool $hooked = false;

    /** کانال‌های فعال شرکت: کانال => [token, chat] */
    public static function channels(int $cid): array
    {
        $out = [];
        foreach (['bale', 'telegram', 'eitaa'] as $c) {
            $t = Integrations::get("msg_{$c}_token", $cid);
            $chat = Integrations::get("msg_{$c}_chat", $cid);
            if ($t !== '' && $chat !== '') {
                $out[$c] = [$t, $chat];
            }
        }
        foreach (['rubika', 'igap'] as $c) {
            $t = Integrations::get("msg_{$c}_token", $cid);
            $chat = Integrations::get("msg_{$c}_chat", $cid);
            if ($t !== '' && $chat !== '') {
                $out[$c] = [$t, $chat];
            }
        }
        $wt = Integrations::get('msg_whatsapp_token', $cid);
        $wp = Integrations::get('msg_whatsapp_phone_id', $cid);
        $wc = Integrations::get('msg_whatsapp_chat', $cid);
        if ($wt !== '' && $wp !== '' && $wc !== '' && !str_contains($wp, '|')) {
            $out['whatsapp'] = [$wp . '|' . $wt . (($tpl = self::waTpl(Integrations::get('msg_whatsapp_template', $cid))) !== '' ? '|' . $tpl . '|' . self::waLang(Integrations::get('msg_whatsapp_lang', $cid)) : ''), $wc];
        }
        foreach (['slack', 'discord', 'teams'] as $c) {
            $u = Integrations::get("msg_{$c}_url", $cid);
            if ($u !== '' && self::webhookAllowed($c, $u)) {
                $out[$c] = [$u, ''];
            }
        }
        if (Env::get('APP_ENV') === 'local' && Integrations::get('msg_log', $cid) === '1') {
            $out['log'] = ['', ''];
        }
        return $out;
    }

    public static function eventOn(int $cid, string $event): bool
    {
        return in_array($event, array_map('trim', explode(',', Integrations::get('msg_events', $cid))), true);
    }

    /** رویداد را برای همه‌ی کانال‌های فعال صف می‌کند. هرگز استثنا نمی‌اندازد. */
    public static function alert(int $cid, string $event, string $text): int
    {
        try {
            if (!isset(self::EVENTS[$event]) || !self::eventOn($cid, $event)) {
                return 0;
            }
            $n = 0;
            foreach (array_keys(self::channels($cid)) as $ch) {
                DB::exec('INSERT INTO messenger_outbox (company_id, event, channel, body, status, attempts, created_at) VALUES (?, ?, ?, ?, ?, 0, ?)',
                    [$cid, $event, $ch, mb_substr($text, 0, 480), 'queued', date('Y-m-d H:i:s')]);
                $n++;
            }
            if ($n > 0 && !self::$hooked) {
                self::$hooked = true;
                register_shutdown_function(static function () use ($cid) {
                    if (function_exists('fastcgi_finish_request')) {
                        @fastcgi_finish_request();
                    }
                    self::flush($cid, 20);
                });
            }
            return $n;
        } catch (\Throwable) {
            return 0;
        }
    }

    /** @return array{sent:int, failed:int} */
    public static function flush(int $cid, int $limit = 50): array
    {
        $res = ['sent' => 0, 'failed' => 0];
        $ch = self::channels($cid);
        foreach (DB::all("SELECT id, channel, body, attempts FROM messenger_outbox WHERE company_id = ? AND status = 'queued' AND attempts < ? ORDER BY id LIMIT " . (int) $limit, [$cid, self::MAX_ATTEMPTS]) as $r) {
            $o = isset($ch[$r['channel']]) ? self::send($r['channel'], $ch[$r['channel']][0], $ch[$r['channel']][1], $r['body']) : ['ok' => false, 'error' => 'کانال غیرفعال'];
            $a = (int) $r['attempts'] + 1;
            if ($o['ok']) {
                DB::exec("UPDATE messenger_outbox SET status = 'sent', attempts = ?, sent_at = ?, last_error = NULL WHERE id = ?", [$a, date('Y-m-d H:i:s'), $r['id']]);
                $res['sent']++;
            } else {
                DB::exec('UPDATE messenger_outbox SET status = ?, attempts = ?, last_error = ? WHERE id = ?', [$a >= self::MAX_ATTEMPTS ? 'failed' : 'queued', $a, mb_substr($o['error'], 0, 190), $r['id']]);
                $res['failed']++;
            }
        }
        return $res;
    }

    /** نام قالب واتس‌اپ: حروف کوچک/عدد/زیرخط (قاعده‌ی متا)؛ نامعتبر = خالی (متن آزاد). */
    public static function waTpl(string $n): string
    {
        return preg_match('/^[a-z0-9_]{1,512}$/', $n) ? $n : '';
    }

    public static function waLang(string $l): string
    {
        return preg_match('/^[a-z]{2}(_[A-Z]{2})?$/', $l) ? $l : 'fa';
    }

    /** @return array{ok:bool, error:string} */
    public static function send(string $channel, string $token, string $chat, string $text): array
    {
        if ($channel === 'log') {
            @file_put_contents(BASE_PATH . '/storage/logs/messenger.log', date('c') . ' ' . $text . "\n", FILE_APPEND | LOCK_EX);
            return ['ok' => true, 'error' => ''];
        }
        if (!isset(self::CHANNELS[$channel])) {
            return ['ok' => false, 'error' => 'کانال ناشناخته'];
        }
        try {
            if (in_array($channel, ['rubika', 'igap', 'whatsapp', 'slack', 'discord', 'teams'], true)) {
                return self::sendExtra($channel, $token, $chat, $text);
            }
            if ($channel === 'eitaa') {
                // ایتایار: فرم‌دیتا به https://eitaayar.ir/api/{token}/sendMessage
                $ch = curl_init('https://eitaayar.ir/api/' . rawurlencode($token) . '/sendMessage');
                curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_TIMEOUT => 15, CURLOPT_CONNECTTIMEOUT => 8,
                    CURLOPT_POSTFIELDS => ['chat_id' => $chat, 'text' => $text, 'title' => 'هشدار']]);
                $res = curl_exec($ch);
                $err = curl_error($ch);
                curl_close($ch);
                $j = is_string($res) ? json_decode($res, true) : null;
                $ok = is_array($j) && !empty($j['ok']);
                if (!$ok) {
                    Http::log('messenger/eitaa', $err !== '' ? 'curl: ' . $err : 'bad response');
                }
                return ['ok' => $ok, 'error' => $ok ? '' : 'ارسال ایتا ناموفق'];
            }
            $base = $channel === 'bale' ? 'https://tapi.bale.ai/bot' : 'https://api.telegram.org/bot';
            $r = Http::json("messenger/$channel", $base . $token . '/sendMessage', ['chat_id' => $chat, 'text' => $text]);
            $ok = $r['json'] !== null && !empty($r['json']['ok']);
            if (!$ok) {
                Http::log("messenger/$channel", $r['error'] !== '' ? 'curl: ' . $r['error'] : 'http ' . $r['http']); // توکن در آدرس است؛ هرگز ثبت نمی‌شود
            }
            return ['ok' => $ok, 'error' => $ok ? '' : 'ارسال ' . (self::CHANNELS[$channel] ?? $channel) . ' ناموفق'];
        } catch (\Throwable) {
            return ['ok' => false, 'error' => 'خطای ارسال'];
        }
    }
    /** آدرس وب‌هوک فقط https و روی دامنه‌ی رسمی همان سرویس (جلوگیری از SSRF) */
    public static function webhookAllowed(string $channel, string $url): bool
    {
        $p = parse_url($url);
        if (!is_array($p) || ($p['scheme'] ?? '') !== 'https' || isset($p['user']) || isset($p['pass']) || isset($p['port']) || empty($p['host']) || preg_match('/[\x00-\x20\x7F]/', $url)) {
            return false;
        }
        $host = strtolower((string) $p['host']);
        $path = (string) ($p['path'] ?? '/');
        foreach (self::WEBHOOK_HOSTS[$channel] ?? [] as [$h, $prefix]) {
            $hostOk = $h[0] === '.' ? (strlen($host) > strlen($h) && str_ends_with($host, $h)) : $host === $h;
            if ($hostOk && str_starts_with($path, $prefix) && strlen($path) > strlen($prefix)) {
                return true;
            }
        }
        return false;
    }

    /** @return array{ok:bool,error:string} */
    private static function sendExtra(string $channel, string $token, string $chat, string $text): array
    {
        $headers = ['Content-Type: application/json', 'Accept: application/json'];
        $body = [];
        switch ($channel) {
            case 'rubika':   // POST https://botapi.rubika.ir/v3/{token}/sendMessage {chat_id,text}
                $url = 'https://botapi.rubika.ir/v3/' . rawurlencode($token) . '/sendMessage';
                $body = ['chat_id' => $chat, 'text' => $text];
                break;
            case 'igap':     // POST https://api.igap.net/bot{token}/sendMessage {chat_id,text} (شکل تأییدنشده)
                $url = 'https://api.igap.net/bot' . rawurlencode($token) . '/sendMessage';
                $body = ['chat_id' => $chat, 'text' => $text];
                break;
            case 'whatsapp':
                [$phoneId, $tok, $tpl, $lang] = array_pad(explode('|', $token, 4), 4, '');
                if ($phoneId === '' || $tok === '' || !ctype_digit($phoneId) || !ctype_digit($chat)) {
                    return ['ok' => false, 'error' => 'تنظیمات واتس‌اپ ناقص است'];
                }
                $url = 'https://graph.facebook.com/v21.0/' . $phoneId . '/messages';
                $headers[] = 'Authorization: Bearer ' . $tok;
                if ($tpl !== '') {
                    // قالب تأییدشده‌ی متا (Template Message): متن هشدار در تنها متغیر بدنه ({{1}}) می‌نشیند؛ مجاز خارج از پنجره‌ی ۲۴ ساعته. untested with real service.
                    // مستندات: https://developers.facebook.com/docs/whatsapp/cloud-api/guides/send-message-templates
                    $param = mb_substr(trim(preg_replace('/\s+/u', ' ', $text) ?? ''), 0, 900);
                    $body = ['messaging_product' => 'whatsapp', 'to' => $chat, 'type' => 'template', 'template' => ['name' => $tpl, 'language' => ['code' => self::waLang($lang)],
                        'components' => [['type' => 'body', 'parameters' => [['type' => 'text', 'text' => $param]]]]]];
                } else {
                    $body = ['messaging_product' => 'whatsapp', 'to' => $chat, 'type' => 'text', 'text' => ['body' => $text]];
                }
                break;
            default:         // slack / discord / teams: آدرس وب‌هوک
                if (!self::webhookAllowed($channel, $token)) {
                    return ['ok' => false, 'error' => 'آدرس وب‌هوک مجاز نیست'];
                }
                $url = $token;
                $body = $channel === 'discord' ? ['content' => mb_substr($text, 0, 1900)] : ['text' => $text];
        }
        $test = Env::get('APP_ENV') === 'local' ? rtrim((string) Env::get('MSG_TEST_BASE', ''), '/') : '';   // فقط آزمون محلی
        if ($test !== '') {
            $url = $test . (string) parse_url($url, PHP_URL_PATH);
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_TIMEOUT => 15, CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_FOLLOWLOCATION => false, CURLOPT_PROTOCOLS => $test !== '' ? (CURLPROTO_HTTP | CURLPROTO_HTTPS) : CURLPROTO_HTTPS,
            CURLOPT_HTTPHEADER => $headers, CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_UNICODE),
        ]);
        $res = curl_exec($ch);
        $err = curl_error($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        $j = is_string($res) ? json_decode($res, true) : null;
        $ok = match ($channel) {
            'rubika' => $http === 200 && is_array($j) && strtoupper((string) ($j['status'] ?? '')) === 'OK',
            'igap' => $http === 200 && (!is_array($j) || !isset($j['ok']) || $j['ok']),
            'whatsapp' => $http === 200 && is_array($j) && !empty($j['messages']),
            default => $http >= 200 && $http < 300,
        };
        if (!$ok) {
            Http::log("messenger/$channel", $err !== '' ? 'curl: ' . $err : 'http ' . $http);   // آدرس/توکن هرگز ثبت نمی‌شود
        }
        return ['ok' => $ok, 'error' => $ok ? '' : 'ارسال ' . self::CHANNELS[$channel] . ' ناموفق'];
    }
}
