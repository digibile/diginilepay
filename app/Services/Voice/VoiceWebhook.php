<?php
declare(strict_types=1);

namespace App\Services\Voice;

use App\Core\Database as DB;
use App\Core\UserError;
use App\Services\Integrations;

/**
 * منطق وب‌هوک تلفن (جدا از HTTP تا قابل آزمون باشد). پروتکل در صفحه‌ی راهنما آمده است:
 *   POST /voice/webhook?c=<شناسه‌ی شرکت>   هدر Authorization: Bearer <voice_secret>   بدنه JSON
 *   {"event":"call.start","call_id":"..","from":"0912.."}
 *   {"event":"call.audio","call_id":"..","audio_base64":"..","format":"wav|mp3|ogg"}
 *   {"event":"call.end","call_id":".."}
 */
final class VoiceWebhook
{
    private const BAD_LIMIT = 30;       // تلاش ناموفق احراز در ۱۰ دقیقه برای هر IP
    private const RATE_PER_MIN = 240;   // درخواست وب‌هوک در دقیقه برای هر شرکت

    /** @return array{0:int,1:array<string,mixed>} [کد HTTP، بدنه‌ی JSON] */
    public static function handle(int $cid, string $authHeader, string $raw, int $contentLength, string $ip): array
    {
        if ($contentLength > VoiceService::MAX_BODY || strlen($raw) > VoiceService::MAX_BODY) {
            return [413, ['error' => 'payload too large']];
        }
        $bucketBad = 'bad:' . substr(hash('sha256', $ip), 0, 24);
        $now = date('Y-m-d H:i:s');
        if ((int) DB::scalar('SELECT COUNT(*) FROM voice_hits WHERE bucket = ? AND created_at >= ?', [$bucketBad, date('Y-m-d H:i:s', time() - 600)]) >= self::BAD_LIMIT) {
            return [429, ['error' => 'too many requests']];
        }
        $secret = $cid > 0 ? Integrations::get('voice_secret', $cid) : '';
        $given = preg_match('/^Bearer\s+(\S{1,300})$/', $authHeader, $m) ? $m[1] : '';
        $company = $cid > 0 ? DB::one("SELECT id FROM companies WHERE id = ? AND status = 'active'", [$cid]) : null;
        // مقایسه‌ی زمان‌ثابت؛ شرکت نامعتبر/توکن خالی هم همان پاسخ 401
        if (!$company || $secret === '' || $given === '' || !hash_equals($secret, $given)) {
            DB::exec('INSERT INTO voice_hits (company_id, bucket, created_at) VALUES (?, ?, ?)', [max(0, $cid), $bucketBad, $now]);
            return [401, ['error' => 'unauthorized']];
        }
        if (!VoiceService::enabled($cid)) {
            return [403, ['error' => 'voice disabled']];
        }
        $bucket = 'ok:' . $cid;
        if ((int) DB::scalar('SELECT COUNT(*) FROM voice_hits WHERE bucket = ? AND created_at >= ?', [$bucket, date('Y-m-d H:i:s', time() - 60)]) >= self::RATE_PER_MIN) {
            return [429, ['error' => 'rate limited']];
        }
        DB::exec('INSERT INTO voice_hits (company_id, bucket, created_at) VALUES (?, ?, ?)', [$cid, $bucket, $now]);
        if (random_int(1, 100) === 1) {
            DB::exec('DELETE FROM voice_hits WHERE created_at < ?', [date('Y-m-d H:i:s', time() - 86400)]);
        }
        $j = json_decode($raw, true);
        if (!is_array($j)) {
            return [400, ['error' => 'invalid json']];
        }
        return self::dispatch($cid, $j);
    }

    /** @param array<string,mixed> $j  @return array{0:int,1:array<string,mixed>} */
    public static function dispatch(int $cid, array $j): array
    {
        $event = is_string($j['event'] ?? null) ? $j['event'] : '';
        $callId = is_string($j['call_id'] ?? null) ? $j['call_id'] : '';
        if (!preg_match('/^[A-Za-z0-9._:\-]{1,100}$/', $callId)) {
            return [400, ['error' => 'invalid call_id']];
        }
        try {
            return match ($event) {
                'call.start' => self::start($cid, $callId, is_string($j['from'] ?? null) ? $j['from'] : ''),
                'call.audio' => self::audio($cid, $callId, $j),
                'call.end' => self::end($cid, $callId),
                default => [400, ['error' => 'unknown event']],
            };
        } catch (UserError $e) {
            return [422, ['error' => $e->getMessage()]];
        } catch (\Throwable) {
            VoiceService::log('webhook-error', $event);
            return [500, ['error' => 'internal error']];
        }
    }

    /** @return array<string,mixed> */
    private static function speak(int $cid, string $text, string $action, string $number = ''): array
    {
        $out = ['text' => $text, 'audio_base64' => '', 'format' => '', 'action' => $action, 'number' => $number];
        if ($text !== '' && in_array($action, ['speak', 'hangup', 'transfer'], true)) {
            try {
                $a = SpeechClient::tts($cid, $text);
                $out['audio_base64'] = base64_encode($a['bytes']);
                $out['format'] = $a['format'];
            } catch (\Throwable) {
                // بدون صدا هم متن برمی‌گردد؛ مرکز تلفن می‌تواند خودش بخواند
            }
        }
        return $out;
    }

    private static function start(int $cid, string $callId, string $from): array
    {
        [$call, $new] = VoiceService::startCall($cid, $callId, $from);
        if (!$call) {
            return [500, ['error' => 'internal error']];
        }
        $o = VoiceAgent::opening($call);
        $res = self::speak($cid, $o['text'], $o['action']);
        if ($new && $o['text'] !== '') {
            VoiceService::addTurn((int) $call['id'], $cid, 'agent', $o['text'], null);
        }
        return [200, $res + ['verified' => false]];
    }

    private static function end(int $cid, string $callId): array
    {
        $call = DB::one('SELECT * FROM voice_calls WHERE company_id = ? AND provider_call_id = ?', [$cid, $callId]);
        if (!$call) {
            return [404, ['error' => 'unknown call']];
        }
        VoiceService::endCall($call);
        return [200, ['ok' => true]];
    }

    /** @param array<string,mixed> $j */
    private static function audio(int $cid, string $callId, array $j): array
    {
        $call = DB::one('SELECT * FROM voice_calls WHERE company_id = ? AND provider_call_id = ?', [$cid, $callId]);
        if (!$call) {
            return [404, ['error' => 'unknown call']];
        }
        if ($call['ended_at'] !== null) {
            return [409, ['error' => 'call ended']];
        }
        $fmt = is_string($j['format'] ?? null) ? strtolower($j['format']) : '';
        $b64 = is_string($j['audio_base64'] ?? null) ? $j['audio_base64'] : '';
        if (!isset(VoiceService::FORMATS[$fmt])) {
            return [415, ['error' => 'unsupported format; use wav, mp3 or ogg']];
        }
        if ($b64 === '' || strlen($b64) > (int) ceil(VoiceService::MAX_AUDIO * 4 / 3) + 8) {
            return [413, ['error' => 'audio missing or too large']];
        }
        $bytes = base64_decode($b64, true);
        if ($bytes === false || $bytes === '' || strlen($bytes) > VoiceService::MAX_AUDIO) {
            return [400, ['error' => 'invalid base64 audio']];
        }
        $sim = VoiceService::isSimulator($cid);
        if (!$sim && VoiceService::sniff($bytes) !== $fmt) {
            return [415, ['error' => 'audio content does not match declared format']];
        }
        // مرکز تلفن در حالت assist/off پاسخ شنیداری انتظار ندارد؛ فقط رونویسی
        try {
            $heard = SpeechClient::stt($cid, $bytes, $fmt);
        } catch (UserError) {
            $heard = '';
        }
        $record = (int) $call['recording_consent'] === 1 && VoiceService::recordAllowed($cid);
        $path = null;
        if ($record) {
            $path = VoiceService::saveAudio($cid, $bytes, $fmt);
            if (empty($call['recording_path'])) {
                DB::exec('UPDATE voice_calls SET recording_path = ? WHERE id = ? AND company_id = ?', [$path, (int) $call['id'], $cid]);
            }
        }
        $callId2 = (int) $call['id'];
        if (trim($heard) === '') {
            VoiceService::addTurn($callId2, $cid, 'caller', '[نامفهوم]', $path);
            $n = VoiceService::callerTurns($callId2);
            if ($call['mode'] !== 'auto') {
                return [200, self::speak($cid, '', 'none') + ['verified' => false]];
            }
            if ($n > VoiceService::maxTurns($cid)) {
                $r = VoiceAgent::turn($call, '', $n);
            } else {
                $r = ['reply' => VoiceAgent::unclear(), 'action' => 'speak', 'number' => ''];
            }
            return [200, self::reply($cid, $call, $r)];
        }
        VoiceService::addTurn($callId2, $cid, 'caller', VoiceAgent::storeText($call, $heard), $path);
        $n = VoiceService::callerTurns($callId2);
        if ($call['mode'] !== 'auto') {
            return [200, self::speak($cid, '', 'none') + ['verified' => false]];   // assist/off: فقط رونویسی؛ پاسخ را انسان می‌دهد
        }
        $r = VoiceAgent::turn($call, $heard, $n);
        return [200, self::reply($cid, $call, $r)];
    }

    /** @param array{reply:string,action:string,number:string} $r @return array<string,mixed> */
    private static function reply(int $cid, array $call, array $r): array
    {
        $res = self::speak($cid, $r['reply'], $r['action'], $r['number']);
        $path = null;
        if ((int) $call['recording_consent'] === 1 && VoiceService::recordAllowed($cid) && $res['audio_base64'] !== '') {
            try {
                $fmt = in_array($res['format'], ['wav', 'mp3', 'ogg'], true) ? $res['format'] : 'mp3';
                $path = VoiceService::saveAudio($cid, (string) base64_decode($res['audio_base64'], true), $fmt);
            } catch (\Throwable) {
                $path = null;
            }
        }
        VoiceService::addTurn((int) $call['id'], $cid, 'agent', $r['reply'], $path);
        if ($r['action'] === 'transfer') {
            DB::exec("UPDATE voice_calls SET status = 'transferred' WHERE id = ? AND company_id = ? AND ended_at IS NULL", [(int) $call['id'], $cid]);
        }
        $verified = (int) DB::scalar('SELECT verified FROM voice_calls WHERE id = ? AND company_id = ?', [(int) $call['id'], $cid]) === 1;
        return $res + ['verified' => $verified];
    }
}
