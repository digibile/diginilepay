<?php
declare(strict_types=1);

namespace App\Modules\Voice;

use App\Core\Audit;
use App\Core\Controller;
use App\Services\Integrations;

/**
 * تلفن نرم‌افزاری WebRTC/SIP درون مرورگر (کتابخانه‌ی sip.js باید در public/assets/vendor/sip.min.js باشد).
 * untested with real PBX: این بخش با مرکز تلفن واقعی در محیط توسعه آزمون نشده است.
 */
final class SoftphoneController extends Controller
{
    public const LIB = 'public/assets/vendor/sip.min.js';

    private function cfg(): array
    {
        $c = $this->cid();
        return ['wss' => Integrations::get('voice_webrtc_wss', $c), 'domain' => Integrations::get('voice_webrtc_domain', $c), 'ext' => Integrations::get('voice_webrtc_ext', $c), 'stun' => Integrations::get('voice_webrtc_stun', $c)];
    }

    private function ready(): bool
    {
        $c = $this->cfg();
        return $c['wss'] !== '' && $c['domain'] !== '' && $c['ext'] !== '' && Integrations::secretIsSet('voice_webrtc_pass', $this->cid());
    }

    public function index(): void
    {
        $c = $this->cfg();
        // فقط همین صفحه: اتصال WebSocket به مرکز تلفن و میکروفون مجاز است (CSP و Permissions-Policy سراسری سخت‌گیرانه‌اند)
        $host = parse_url($c['wss'], PHP_URL_HOST);
        $port = parse_url($c['wss'], PHP_URL_PORT);
        $connect = $host ? " wss://{$host}" . ($port ? ":{$port}" : '') : '';
        header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; media-src 'self' blob:; connect-src 'self'{$connect}; frame-ancestors 'none'; form-action 'self'");
        header('Permissions-Policy: camera=(), microphone=(self), geolocation=(), payment=(), usb=()');
        $this->view('softphone/index', ['title' => 'تلفن نرم‌افزاری', 'ready' => $this->ready(), 'lib' => is_file(BASE_PATH . '/' . self::LIB), 'ext' => $c['ext'], 'domain' => $c['domain']], 'softphone');
    }

    /** پیکربندی اتصال برای JS (شامل رمز داخلی)؛ فقط کاربر دارای مجوز و بدون کش. */
    public function config(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        if (!$this->ready()) {
            http_response_code(409);
            echo json_encode(['error' => 'تنظیمات تلفن نرم‌افزاری کامل نیست.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $c = $this->cfg();
        Audit::log('softphone.config', 'company', $this->cid(), ['ext' => $c['ext']]);
        echo json_encode($c + ['pass' => Integrations::get('voice_webrtc_pass', $this->cid())], JSON_UNESCAPED_UNICODE);
        exit;
    }
}
