<?php
declare(strict_types=1);

namespace App\Modules\Site;

use App\Core\Controller;
use App\Core\Database as DB;
use App\Services\Integrations;
use App\Services\MessengerService;

/** نمای یکجای درگاه‌های پرداخت اینترنتی و پیام‌رسان‌ها: وضعیت هر کدام، آزمون اتصال و آخرین رویدادها (تنظیم کلیدها در «تنظیمات ارتباطات»). */
final class ChannelsController extends Controller
{
    public function messengers(): void
    {
        $cid = $this->cid();
        $ready = MessengerService::channels($cid);
        $events = array_map('trim', explode(',', Integrations::get('msg_events', $cid)));
        $stat = [];
        foreach (DB::all('SELECT channel, status, COUNT(*) n FROM messenger_outbox WHERE company_id = ? GROUP BY channel, status', [$cid]) as $r) {
            $stat[$r['channel']][$r['status']] = (int) $r['n'];
        }
        $recent = DB::all('SELECT channel, event, status, attempts, last_error, created_at FROM messenger_outbox WHERE company_id = ? ORDER BY id DESC LIMIT 15', [$cid]);
        $this->view('channels/messengers', ['title' => 'پیام‌رسان‌ها', 'channels' => MessengerService::CHANNELS, 'ready' => array_keys($ready), 'events' => $events, 'allEvents' => MessengerService::EVENTS, 'stat' => $stat, 'recent' => $recent], 'channels');
    }
}
