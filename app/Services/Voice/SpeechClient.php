<?php
declare(strict_types=1);

namespace App\Services\Voice;

use App\Core\Env;
use App\Core\UserError;
use App\Services\AiService;
use App\Services\Integrations;

/**
 * کلاینت گفتار و مدل زبانی برای پاسخگوی صوتی.
 * untested with real service — ساخته‌شده از مستندات رسمی:
 *   STT:  https://platform.openai.com/docs/api-reference/audio/createTranscription  (POST {base}/audio/transcriptions، چندبخشی: file, model, language)
 *   TTS:  https://platform.openai.com/docs/api-reference/audio/createSpeech          (POST {base}/audio/speech، JSON: model, input, voice, response_format)
 *   LLM:  https://platform.openai.com/docs/api-reference/chat  و  https://docs.anthropic.com/en/api/messages
 * فقط با سرور ساختگی محلی (tests/voice_mock.php) آزموده شده است. در APP_ENV=local متغیر VOICE_TEST_BASE می‌تواند آدرس پایه را عوض کند؛
 * در production این مسیر غیرفعال است. کلید API هرگز لاگ یا در خطا نمایش داده نمی‌شود.
 * حالت شبیه‌ساز (voice_provider=log، فقط local): STT/TTS/مدل قطعی و بدون شبکه؛ بایت‌های صدا همان متن است.
 */
final class SpeechClient
{
    private const MAX_RESPONSE = 15728640;

    private static function testBase(): string
    {
        return Env::get('APP_ENV') === 'local' ? rtrim((string) Env::get('VOICE_TEST_BASE', ''), '/') : '';
    }

    /** @return array{0:string,1:string} [آدرس پایه، کلید] */
    private static function target(int $cid, string $kind): array
    {
        $tb = self::testBase();
        $baseK = $kind === 'stt' ? 'ai_stt_base_url' : 'ai_tts_base_url';
        $keyK = $kind === 'stt' ? 'ai_stt_key' : 'ai_tts_key';
        $own = rtrim(trim(Integrations::get($baseK, $cid)), '/');
        $main = rtrim(trim(Integrations::get('ai_base_url', $cid)), '/');
        if ($own === '') {
            // خالی = همان سرویس هوش مصنوعی اصلی (فقط سازگار با OpenAI)
            if (AiService::driver($cid) !== 'openai' && $tb === '') {
                throw new UserError('برای گفتار، آدرس API گفتار را در تنظیمات وارد کنید (سرویس اصلی هوش مصنوعی سازگار با OpenAI نیست).');
            }
            $base = $main;
            $key = Integrations::get($keyK, $cid) ?: Integrations::get('ai_api_key', $cid);
        } else {
            $base = $own;
            // کلید اصلی فقط برای همان میزبان اصلی؛ تا کلید به سرویس دیگری نرود
            $key = Integrations::get($keyK, $cid) ?: ($own === $main ? Integrations::get('ai_api_key', $cid) : '');
        }
        if ($tb !== '') {
            return [$tb, $key !== '' ? $key : 'test-key'];
        }
        if ($base === '' || !AiService::safeBase($base)) {
            throw new UserError('آدرس API نامعتبر است (فقط https و میزبان عمومی).');
        }
        if ($key === '') {
            throw new UserError('کلید API تنظیم نشده است.');
        }
        return [$base, $key];
    }

    /**
     * @param list<string> $headers  @param string|array<string,mixed> $body
     * @return array{0:int,1:string} [کد HTTP، بدنه]
     */
    private static function http(string $url, array $headers, string|array $body, string $tag): array
    {
        $local = self::testBase() !== '' && str_starts_with($url, self::testBase());
        $ch = curl_init($url);
        $out = '';
        curl_setopt_array($ch, [
            CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 45, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => $local ? (CURLPROTO_HTTP | CURLPROTO_HTTPS) : CURLPROTO_HTTPS,
            CURLOPT_WRITEFUNCTION => static function ($c, string $d) use (&$out): int {
                $out .= $d;
                return strlen($out) > self::MAX_RESPONSE ? 0 : strlen($d);
            },
        ]);
        curl_exec($ch);
        $errno = curl_errno($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        if ($errno !== 0 || $http >= 400 || $http === 0) {
            VoiceService::log($tag, "http=$http curl=$errno");   // نه کلید، نه متن
            throw new UserError($http === 401 || $http === 403 ? 'کلید API پذیرفته نشد؛ تنظیمات را بررسی کنید.' : ($http === 429 ? 'سرویس شلوغ است؛ کمی بعد تلاش کنید.' : 'ارتباط با سرویس برقرار نشد.'));
        }
        return [$http, $out];
    }

    /** گفتار به متن. @throws UserError */
    public static function stt(int $cid, string $bytes, string $format): string
    {
        if (VoiceService::isSimulator($cid)) {
            return trim($bytes);
        }
        if (!isset(VoiceService::FORMATS[$format]) || $bytes === '') {
            throw new UserError('فایل صوتی نامعتبر است.');
        }
        [$base, $key] = self::target($cid, 'stt');
        $model = trim(Integrations::get('ai_stt_model', $cid)) ?: 'whisper-1';
        $lang = Integrations::get('voice_lang', $cid);
        $tmp = tempnam(sys_get_temp_dir(), 'vstt');
        if ($tmp === false) {
            throw new UserError('فایل موقت ساخته نشد.');
        }
        try {
            file_put_contents($tmp, $bytes);
            $fields = ['file' => new \CURLFile($tmp, VoiceService::FORMATS[$format], 'audio.' . $format), 'model' => $model, 'response_format' => 'json'];
            if (preg_match('/^[a-z]{2}$/', $lang)) {
                $fields['language'] = $lang;
            }
            [, $res] = self::http($base . '/audio/transcriptions', ['Authorization: Bearer ' . $key], $fields, 'stt');
        } finally {
            @unlink($tmp);
        }
        $j = json_decode($res, true);
        return is_array($j) && is_string($j['text'] ?? null) ? trim($j['text']) : '';
    }

    /** متن به گفتار. @return array{bytes:string,format:string} @throws UserError */
    public static function tts(int $cid, string $text): array
    {
        $text = mb_substr(trim($text), 0, 1000);
        if ($text === '') {
            throw new UserError('متنی برای تبدیل به گفتار نیست.');
        }
        if (VoiceService::isSimulator($cid)) {
            return ['bytes' => $text, 'format' => 'wav'];
        }
        [$base, $key] = self::target($cid, 'tts');
        $body = [
            'model' => trim(Integrations::get('ai_tts_model', $cid)) ?: 'tts-1',
            'input' => $text,
            'voice' => trim(Integrations::get('ai_tts_voice', $cid)) ?: 'alloy',
            'response_format' => 'mp3',
        ];
        [, $res] = self::http($base . '/audio/speech', ['Authorization: Bearer ' . $key, 'Content-Type: application/json'], (string) json_encode($body, JSON_UNESCAPED_UNICODE), 'tts');
        if ($res === '') {
            throw new UserError('سرویس گفتار پاسخ خالی داد.');
        }
        return ['bytes' => $res, 'format' => VoiceService::sniff($res) ?? 'mp3'];
    }

    public static function chatAvailable(int $cid): bool
    {
        if (VoiceService::isSimulator($cid)) {
            return true;
        }
        return AiService::areaOn('voice', $cid) && in_array(AiService::driver($cid), ['openai', 'anthropic'], true);
    }

    /**
     * فراخوانی مستقیم مدل زبانی (OpenAI-سازگار یا Anthropic). در شبیه‌ساز، پاسخ قطعی بدون شبکه.
     * @throws UserError
     */
    public static function chat(int $cid, string $system, string $user, int $maxTokens = 400): string
    {
        if (VoiceService::isSimulator($cid)) {
            return SimulatedModel::answer($system, $user);
        }
        if (!self::chatAvailable($cid)) {
            throw new UserError('هوش مصنوعی برای پاسخگوی صوتی فعال نیست.');
        }
        $driver = AiService::driver($cid);
        $key = Integrations::get('ai_api_key', $cid);
        $model = trim(Integrations::get('ai_model', $cid));
        $tb = self::testBase();
        if ($driver === 'anthropic') {
            $url = ($tb !== '' ? $tb : 'https://api.anthropic.com') . '/v1/messages';
            $headers = ['Content-Type: application/json', 'x-api-key: ' . $key, 'anthropic-version: 2023-06-01'];
            $body = ['model' => $model !== '' ? $model : 'claude-haiku-5-5', 'max_tokens' => $maxTokens, 'system' => $system, 'messages' => [['role' => 'user', 'content' => $user]]];
        } else {
            $base = $tb !== '' ? $tb : rtrim(Integrations::get('ai_base_url', $cid), '/');
            if ($tb === '' && !AiService::safeBase($base)) {
                throw new UserError('آدرس API نامعتبر است (فقط https و میزبان عمومی).');
            }
            $url = $base . '/chat/completions';
            $headers = ['Content-Type: application/json', 'Authorization: Bearer ' . $key];
            $body = ['model' => $model !== '' ? $model : 'gpt-4o-mini', 'max_tokens' => $maxTokens, 'messages' => [['role' => 'system', 'content' => $system], ['role' => 'user', 'content' => $user]]];
        }
        [, $res] = self::http($url, $headers, (string) json_encode($body, JSON_UNESCAPED_UNICODE), 'llm');
        $j = json_decode($res, true);
        $text = $driver === 'anthropic' ? ($j['content'][0]['text'] ?? null) : ($j['choices'][0]['message']['content'] ?? null);
        if (!is_string($text)) {
            throw new UserError('پاسخ قابل‌استفاده‌ای از مدل دریافت نشد.');
        }
        return $text;
    }
}
