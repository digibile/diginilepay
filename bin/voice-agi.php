#!/usr/bin/env php
<?php
declare(strict_types=1);

/**
 * پل Asterisk/Issabel/FreePBX ← سامانه (AGI). فقط PHP CLI + افزونه‌ی curl؛ برای تبدیل صدا به ffmpeg یا sox نیاز دارد.
 * استفاده در dialplan:  same => n,AGI(/var/www/digi-bile-pay/bin/voice-agi.php,https://YOUR-DOMAIN/voice/webhook?c=1)
 * توکن امنیتی (همان «توکن امنیتی وب‌هوک» در تنظیمات) را در فایلی فقط‌خواندنی برای کاربر asterisk بگذارید:
 *   /etc/asterisk/dbp-voice.token   (chmod 640، owner asterisk)  یا متغیر محیطی DBP_VOICE_TOKEN.
 * پروتکل AGI: https://docs.asterisk.org/Configuration/Interfaces/Asterisk-Gateway-Interface-AGI/
 * هشدار: untested with real Asterisk — در محیط توسعه Asterisk واقعی نبود؛ ابتدا روی یک داخلی آزمایشی امتحان کنید.
 * خروجی انتقال تماس: متغیر کانال DBP_TRANSFER با شماره‌ی اپراتور انسانی؛ dialplan پس از AGI آن را Dial می‌کند.
 */

const MAX_TURNS_HARD = 30;
const REC_MAX_MS = 15000;

$url = $argv[1] ?? '';
if (!preg_match('#^https?://[A-Za-z0-9.\-]+(:\d{2,5})?/voice/webhook\?c=\d{1,10}$#', $url)) {
    fwrite(STDERR, "آدرس وب‌هوک نامعتبر است\n");
    exit(1);
}
$token = trim((string) (getenv('DBP_VOICE_TOKEN') ?: (is_readable('/etc/asterisk/dbp-voice.token') ? file_get_contents('/etc/asterisk/dbp-voice.token') : '')));
if ($token === '') {
    fwrite(STDERR, "توکن تنظیم نشده است\n");
    exit(1);
}

// ---- AGI ----
$env = [];
while (($line = fgets(STDIN)) !== false) {
    $line = rtrim($line);
    if ($line === '') {
        break;
    }
    [$k, $v] = array_pad(explode(':', $line, 2), 2, '');
    $env[trim($k)] = trim($v);
}
function agi(string $cmd): string
{
    fwrite(STDOUT, $cmd . "\n");
    fflush(STDOUT);
    $r = fgets(STDIN);
    return $r === false ? '' : trim($r);
}
function post(string $url, string $token, array $body): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_TIMEOUT => 40, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $token], CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_UNICODE)]);
    $res = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    $j = is_string($res) ? json_decode($res, true) : null;
    return [$code, is_array($j) ? $j : []];
}
/** صدای پاسخ را به wav ۸کیلوهرتز تک‌کاناله تبدیل و پخش می‌کند؛ بدون ffmpeg/sox فقط wav آماده پخش می‌شود. */
function play(array $r, string $tmp): void
{
    $b64 = (string) ($r['audio_base64'] ?? '');
    $fmt = preg_match('/^(wav|mp3|ogg)$/', (string) ($r['format'] ?? '')) ? $r['format'] : '';
    if ($b64 === '' || $fmt === '') {
        return;
    }
    $in = $tmp . '-in.' . $fmt;
    file_put_contents($in, base64_decode($b64, true) ?: '');
    $out = $tmp . '-out.wav';
    $cmd = trim((string) shell_exec('command -v ffmpeg')) !== ''
        ? 'ffmpeg -y -loglevel error -i ' . escapeshellarg($in) . ' -ar 8000 -ac 1 -acodec pcm_s16le ' . escapeshellarg($out)
        : (trim((string) shell_exec('command -v sox')) !== '' ? 'sox ' . escapeshellarg($in) . ' -r 8000 -c 1 -b 16 ' . escapeshellarg($out) : '');
    if ($cmd !== '') {
        shell_exec($cmd . ' 2>/dev/null');
    } elseif ($fmt === 'wav') {
        copy($in, $out);
    }
    if (is_file($out)) {
        agi('EXEC Playback ' . substr($out, 0, -4));   // Asterisk پسوند را خودش می‌افزاید
    }
    @unlink($in);
    @unlink($out);
}

$callId = preg_replace('/[^A-Za-z0-9._:\-]/', '', $env['agi_uniqueid'] ?? uniqid('c', true)) ?: uniqid('c', true);
$from = preg_replace('/[^0-9+]/', '', $env['agi_callerid'] ?? '') ?: '';
$tmp = sys_get_temp_dir() . '/dbpv-' . bin2hex(random_bytes(6));
agi('ANSWER');
[$code, $r] = post($url, $token, ['event' => 'call.start', 'call_id' => $callId, 'from' => $from]);
if ($code !== 200) {
    agi('EXEC Playback tt-allbusy');
    agi('HANGUP');
    exit(0);
}
play($r, $tmp . '-g');
$action = (string) ($r['action'] ?? 'speak');
for ($turn = 0; $turn < MAX_TURNS_HARD && $action === 'speak'; $turn++) {
    $rec = $tmp . '-rec';
    agi('RECORD FILE ' . $rec . ' wav "#" ' . REC_MAX_MS . ' 0 s=3');
    $bytes = is_file($rec . '.wav') ? (string) file_get_contents($rec . '.wav') : '';
    @unlink($rec . '.wav');
    if (strlen($bytes) < 2000) {
        $action = 'hangup';   // سکوت یا قطع تماس
        break;
    }
    [$code, $r] = post($url, $token, ['event' => 'call.audio', 'call_id' => $callId, 'format' => 'wav', 'audio_base64' => base64_encode($bytes)]);
    if ($code !== 200) {
        break;
    }
    play($r, $tmp . '-t' . $turn);
    $action = (string) ($r['action'] ?? 'speak');
    if ($action === 'transfer' && preg_match('/^[0-9+]{3,20}$/', (string) ($r['number'] ?? ''))) {
        agi('SET VARIABLE DBP_TRANSFER ' . $r['number']);
    }
}
post($url, $token, ['event' => 'call.end', 'call_id' => $callId]);
if ($action !== 'transfer') {
    agi('HANGUP');
}
exit(0);
