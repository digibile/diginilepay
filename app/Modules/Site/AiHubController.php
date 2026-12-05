<?php
declare(strict_types=1);

namespace App\Modules\Site;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Env;
use App\Services\AiService;
use App\Services\Integrations;

/** «نصب هوش مصنوعی»: انتخاب سرویس، ورود کلید، آزمایش واقعی اتصال و تنظیم بخش‌های فعال. فقط کلیدهای ai_* در Integrations را می‌نویسد. */
final class AiHubController extends Controller
{
    public function index(): void
    {
        $cid = $this->cid();
        $presets = AiService::PRESETS;
        $this->view('ai-hub/index', [
            'title' => 'نصب هوش مصنوعی', 'presets' => $presets, 'active' => AiService::activePreset($cid), 'enabled' => AiService::enabled($cid),
            'driver' => AiService::driver($cid), 'model' => Integrations::get('ai_model', $cid), 'base' => Integrations::get('ai_base_url', $cid),
            'keySet' => Integrations::get('ai_api_key', $cid) !== '', 'keyMask' => AiService::maskKey(Integrations::get('ai_api_key', $cid)),
            'areas' => array_filter(array_map('trim', explode(',', Integrations::get('ai_areas', $cid)))), 'allAreas' => AiService::AREAS,
            'limit' => Integrations::get('ai_daily_limit', $cid), 'tone' => Integrations::get('ai_tone', $cid), 'tones' => Integrations::AI_TONES,
            'brand' => Integrations::get('ai_brand_note', $cid), 'used' => AiService::usedToday($cid, Auth::id()), 'isLocal' => Env::get('APP_ENV') === 'local',
        ], 'ai-hub');
    }

    /** نصب = ذخیره‌ی پیش‌تنظیم و کلید، سپس آزمایش واقعی. کلید خالی = نگه‌داشتن کلید فعلی. */
    public function install(): void
    {
        $cid = $this->cid();
        $key = $this->input('preset');
        $p = AiService::PRESETS[$key] ?? null;
        if (!$p) {
            $this->fail('/ai-providers', ['سرویس نامعتبر است.']);
        }
        $apiKey = trim($this->input('api_key'));
        $model = mb_substr(trim($this->input('model')), 0, 80);
        $base = rtrim(trim($this->input('base')), '/');
        if ($p['driver'] === 'openai') {
            $base = $base !== '' ? $base : $p['base'];
            if ($base === '' || !AiService::safeBase($base)) {
                $this->fail('/ai-providers', ['آدرس API باید https و میزبان عمومی باشد.']);
            }
        }
        if ($apiKey === '' && !Integrations::secretIsSet('ai_api_key', $cid)) {
            $this->fail('/ai-providers', ['کلید API را وارد کنید.']);
        }
        if (mb_strlen($apiKey) > 300 || preg_match('/\s/', $apiKey)) {
            $this->fail('/ai-providers', ['کلید API نامعتبر است (فاصله/خط جدید ندارد و حداکثر ۳۰۰ نویسه).']);
        }
        $vals = ['ai_driver' => $p['driver'], 'ai_model' => $model !== '' ? $model : $p['model'], 'ai_api_key' => $apiKey];
        if ($p['driver'] === 'openai') {
            $vals['ai_base_url'] = $base;
        }
        // اگر هنوز بخشی انتخاب نشده، بخش‌های پیش‌فرض فعال می‌شوند
        if (trim(Integrations::get('ai_areas', $cid)) === '') {
            $vals['ai_areas'] = implode(',', array_keys(AiService::AREAS));
        }
        Integrations::save($cid, $vals, Auth::id());
        Audit::log('ai.install', 'company', $cid, ['preset' => $key, 'model' => $vals['ai_model']]);
        $t = AiService::test($cid);
        if ($t['ok']) {
            $this->flash('success', 'هوش مصنوعی نصب شد و اتصال برقرار است (' . $t['ms'] . ' میلی‌ثانیه).');
        } else {
            $this->flash('error', 'تنظیمات ذخیره شد ولی آزمایش اتصال ناموفق بود: ' . $t['msg']);
        }
        $this->redirect('/ai-providers');
    }

    public function test(): void
    {
        $t = AiService::test($this->cid());
        $this->flash($t['ok'] ? 'success' : 'error', $t['ok'] ? 'اتصال برقرار است (' . $t['ms'] . ' میلی‌ثانیه). پاسخ سرویس: ' . $t['msg'] : 'آزمایش ناموفق: ' . $t['msg']);
        $this->redirect('/ai-providers');
    }

    public function disable(): void
    {
        Integrations::save($this->cid(), ['ai_driver' => 'off'], Auth::id());
        Audit::log('ai.disable', 'company', $this->cid());
        $this->flash('success', 'هوش مصنوعی غیرفعال شد (کلید ذخیره‌شده حفظ می‌شود).');
        $this->redirect('/ai-providers');
    }

    public function removeKey(): void
    {
        Integrations::clearSecret($this->cid(), 'ai_api_key');
        Integrations::save($this->cid(), ['ai_driver' => 'off'], Auth::id());
        Audit::log('ai.key.remove', 'company', $this->cid());
        $this->flash('success', 'کلید حذف و هوش مصنوعی غیرفعال شد.');
        $this->redirect('/ai-providers');
    }

    public function settings(): void
    {
        $areas = array_values(array_intersect(array_keys(AiService::AREAS), (array) ($_POST['areas'] ?? [])));
        $limit = max(1, min(1000, (int) $this->input('limit', '30')));
        $tone = isset(Integrations::AI_TONES[$this->input('tone')]) ? $this->input('tone') : 'formal';
        $brand = mb_substr(trim($this->input('brand')), 0, 400);
        Integrations::save($this->cid(), ['ai_areas' => implode(',', $areas), 'ai_daily_limit' => (string) $limit, 'ai_tone' => $tone, 'ai_brand_note' => $brand], Auth::id());
        Audit::log('ai.settings', 'company', $this->cid(), ['areas' => count($areas), 'limit' => $limit, 'tone' => $tone]);
        $this->flash('success', 'تنظیمات دستیار ذخیره شد.');
        $this->redirect('/ai-providers');
    }
}
