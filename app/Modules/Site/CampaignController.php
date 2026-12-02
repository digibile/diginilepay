<?php
declare(strict_types=1);

namespace App\Modules\Site;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\Paginator;
use App\Services\NotificationService;

/** کمپین پیامک گروهی روی صف پیامک موجود. سقف مخاطب، یک پیام برای هر مشتری در هر کمپین (dedupe)، ثبت در Audit. */
final class CampaignController extends Controller
{
    public const AUDIENCE = ['overdue' => 'مشتریان دارای قسط معوق', 'upcoming' => 'قسط سررسید تا ۷ روز آینده', 'active' => 'مشتریان دارای تسهیلات فعال'];
    public const STATUS = ['draft' => 'پیش‌نویس', 'queued' => 'در صف ارسال', 'cancelled' => 'لغو'];
    public const MAX = 2000;

    /** @return list<array{id:int,full_name:string,mobile:string}> */
    public static function audience(int $cid, string $kind): array
    {
        $today = date('Y-m-d');
        $base = "FROM customers c JOIN loans l ON l.customer_id = c.id AND l.company_id = c.company_id WHERE c.company_id = ? AND c.status = 'active' AND l.status = 'active' AND c.mobile IS NOT NULL AND c.mobile <> ''";
        $params = [$cid];
        if ($kind === 'overdue') {
            $base .= " AND EXISTS (SELECT 1 FROM installments i WHERE i.loan_id = l.id AND i.status <> 'paid' AND i.due_date < ?)";
            $params[] = $today;
        } elseif ($kind === 'upcoming') {
            $base .= " AND EXISTS (SELECT 1 FROM installments i WHERE i.loan_id = l.id AND i.status <> 'paid' AND i.due_date >= ? AND i.due_date <= ?)";
            array_push($params, $today, date('Y-m-d', strtotime('+7 days')));
        }
        return DB::all("SELECT DISTINCT c.id, c.full_name, c.mobile $base ORDER BY c.id LIMIT " . (self::MAX + 1), $params);
    }

    public function index(): void
    {
        $cid = $this->cid();
        \App\Services\SmsTemplateService::load($cid);
        $pg = Paginator::make((int) DB::scalar('SELECT COUNT(*) FROM sms_campaigns WHERE company_id = ?', [$cid]), (int) $this->input('page', '1'));
        $rows = DB::all('SELECT * FROM sms_campaigns WHERE company_id = ? ORDER BY id DESC LIMIT ? OFFSET ?', [$cid, $pg['per'], $pg['offset']]);
        $counts = [];
        foreach (array_keys(self::AUDIENCE) as $k) {
            $counts[$k] = min(self::MAX, count(self::audience($cid, $k)));
        }
        $this->view('campaigns/index', ['title' => 'کمپین پیامک', 'rows' => $rows, 'pg' => $pg, 'counts' => $counts, 'tpls' => array_map(static fn ($t) => ['id' => (string) $t['code'], 'pattern' => (string) $t['pattern_code'], 'title' => $t['title'], 'provider' => $t['provider'], 'body' => \App\Services\SmsTemplateService::expand(\App\Services\SmsTemplateService::resolve((string) $t['body'], \App\Services\SmsTemplateService::decodeMap($t['var_map'])))], array_filter(DB::all('SELECT code, title, body, provider, var_map, pattern_code FROM sms_templates WHERE company_id = ? AND is_custom = 1 ORDER BY title', [$cid]), static fn ($t) => \App\Services\SmsTemplateService::campaignSafe((string) $t['body'], \App\Services\SmsTemplateService::decodeMap($t['var_map']))))], 'campaigns');
    }

    public function store(): void
    {
        $cid = $this->cid();
        \App\Services\SmsTemplateService::load($cid);
        $name = mb_substr($this->input('name'), 0, 120);
        $aud = $this->input('audience');
        $body = mb_substr($this->input('body'), 0, 400);
        $err = [];
        if ($name === '') {
            $err[] = 'نام کمپین را بنویسید.';
        }
        if (!isset(self::AUDIENCE[$aud])) {
            $err[] = 'مخاطب نامعتبر است.';
        }
        if (mb_strlen($body) < 10) {
            $err[] = 'متن پیام دست‌کم ۱۰ نویسه باشد.';
        }
        if (preg_match_all('/\{(\w+)\}/', $body, $m) && array_diff($m[1], ['name', 'company'])) {
            $err[] = 'فقط جاینگهدارهای {name} و {company} مجازند.';
        }
        $tplCode = mb_substr(trim($this->input('template_code')), 0, 30);
        if ($tplCode !== '') {
            $t = DB::one('SELECT body, var_map FROM sms_templates WHERE code = ? AND company_id = ? AND is_custom = 1', [$tplCode, $cid]);
            if ($t === null) {
                $err[] = 'قالب انتخاب‌شده معتبر نیست.';
            } elseif (\App\Services\SmsTemplateService::expand(\App\Services\SmsTemplateService::resolve((string) $t['body'], \App\Services\SmsTemplateService::decodeMap($t['var_map']))) !== $body) {
                $tplCode = ''; // متن پس از انتخاب قالب ویرایش شده؛ پترن فقط برای متن عیناً برابر قالب است
            }
        }
        if ($err) {
            $this->fail('/campaigns', $err);
        }
        $id = DB::insert('INSERT INTO sms_campaigns (company_id, name, audience, body, status, total, created_by, created_at, template_code) VALUES (?, ?, ?, ?, ?, 0, ?, ?, ?)', [$cid, $name, $aud, $body, 'draft', Auth::id(), date('Y-m-d H:i:s'), $tplCode !== '' ? $tplCode : null]);
        Audit::log('campaign.create', 'sms_campaign', (int) $id);
        $this->flash('success', 'کمپین به‌صورت پیش‌نویس ساخته شد؛ پیش از ارسال بررسی کنید.');
        $this->redirect('/campaigns/' . $id);
    }

    public function show(array $p): void
    {
        $cid = $this->cid();
        $c = DB::one('SELECT * FROM sms_campaigns WHERE id = ? AND company_id = ?', [(int) $p['id'], $cid]) ?? $this->notFound();
        $like = 'camp' . (int) $c['id'] . '-%';
        $stat = ['queued' => 0, 'sent' => 0, 'failed' => 0];
        foreach (DB::all('SELECT status, COUNT(*) AS n FROM notifications WHERE company_id = ? AND dedupe_key LIKE ? GROUP BY status', [$cid, $like]) as $r) {
            $stat[$r['status']] = (int) $r['n'];
        }
        $aud = $c['status'] === 'draft' ? self::audience($cid, $c['audience']) : [];
        $first = $aud[0]['full_name'] ?? 'نمونه';
        $skip = 0;
        foreach ($aud as $a) {
            if (DB::scalar('SELECT 1 FROM sms_optouts WHERE company_id = ? AND mobile = ?', [$cid, $a['mobile']])) {
                $skip++;
            }
        }
        $pt = \App\Services\Sms\SmsText::parts(NotificationService::render('manual', ['body' => str_replace(['{name}', '{company}'], [$first, (string) DB::scalar('SELECT name FROM companies WHERE id = ?', [$cid])], $c['body'])], $cid));
        $this->view('campaigns/show', [
            'parts' => $pt, 'skip' => $skip, 'quiet' => NotificationService::inQuietHours($cid),
            'title' => 'کمپین ' . $c['name'], 'c' => $c, 'stat' => $stat, 'count' => min(self::MAX, count($aud)), 'over' => count($aud) > self::MAX,
            'preview' => NotificationService::render('manual', ['body' => str_replace(['{name}', '{company}'], [$first, (string) DB::scalar('SELECT name FROM companies WHERE id = ?', [$cid])], $c['body'])], $cid),
        ], 'campaigns');
    }

    public function send(array $p): void
    {
        $cid = $this->cid();
        $c = DB::one("SELECT * FROM sms_campaigns WHERE id = ? AND company_id = ? AND status = 'draft'", [(int) $p['id'], $cid]) ?? $this->notFound();
        if ($this->input('confirm') !== '1') {
            $this->fail('/campaigns/' . $c['id'], ['برای ارسال، تأیید را علامت بزنید.']);
        }
        $aud = self::audience($cid, $c['audience']);
        if (count($aud) > self::MAX) {
            $this->fail('/campaigns/' . $c['id'], ['مخاطبان بیش از سقف ' . self::MAX . ' نفر است؛ مخاطب را محدودتر کنید.']);
        }
        // زمان‌بندی (اختیاری): تاریخ شمسی + ساعت؛ باید آینده و حداکثر ۳۰ روز بعد باشد
        $at = null;
        $date = trim($this->input('send_date'));
        $time = trim($this->input('send_time', '09:00'));
        if ($date !== '') {
            $g = \App\Core\Jalali::parse(\App\Core\Fields::digits($date));
            $time = \App\Core\Fields::digits($time);
            if ($g === null || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)) {
                $this->fail('/campaigns/' . $c['id'], ['تاریخ (مثال 1405/02/10) یا ساعت (مثال 09:30) معتبر نیست.']);
            }
            $ts = strtotime($g . ' ' . $time . ':00');
            if ($ts === false || $ts < time() + 60 || $ts > time() + 30 * 86400) {
                $this->fail('/campaigns/' . $c['id'], ['زمان ارسال باید از یک دقیقه‌ی دیگر تا ۳۰ روز آینده باشد.']);
            }
            $at = date('Y-m-d H:i:s', $ts);
        }
        // قفل منطقی: فقط یک درخواست می‌تواند پیش‌نویس را به «صف» ببرد (دوبار کلیک/درخواست هم‌زمان)
        if (DB::exec("UPDATE sms_campaigns SET status = 'queued', queued_at = ? WHERE id = ? AND company_id = ? AND status = 'draft'", [date('Y-m-d H:i:s'), $c['id'], $cid]) !== 1) {
            $this->redirect('/campaigns/' . $c['id']);
        }
        $company = (string) DB::scalar('SELECT name FROM companies WHERE id = ?', [$cid]);
        foreach ($aud as $a) {
            $text = str_replace(['{name}', '{company}'], [$a['full_name'], $company], $c['body']);
            if (DB::scalar('SELECT 1 FROM sms_optouts WHERE company_id = ? AND mobile = ?', [$cid, $a['mobile']])) {
                continue; // انصراف داده؛ هرگز ارسال نمی‌شود
            }
            NotificationService::enqueue($cid, (int) $a['id'], (string) $a['mobile'], 'manual', ['body' => $text], 'camp' . (int) $c['id'] . '-' . (int) $a['id'], Auth::id(), $at);
        }
        $n = (int) DB::scalar('SELECT COUNT(*) FROM notifications WHERE company_id = ? AND dedupe_key LIKE ?', [$cid, 'camp' . (int) $c['id'] . '-%']);
        DB::exec('UPDATE sms_campaigns SET total = ?, scheduled_at = ? WHERE id = ? AND company_id = ?', [$n, $at, $c['id'], $cid]);
        Audit::log('campaign.send', 'sms_campaign', (int) $c['id'], ['recipients' => $n]);
        if ($at === null) {
            NotificationService::dispatch($cid, 50);
        }
        $this->flash('success', $at !== null ? 'ارسال به ' . fa((string) $n) . ' نفر برای ' . \App\Core\Jalali::format(substr($at, 0, 10)) . ' ساعت ' . substr($at, 11, 5) . ' زمان‌بندی شد (با کرون bin/notify.php فرستاده می‌شود).' : 'ارسال به ' . fa((string) $n) . ' نفر در صف قرار گرفت؛ باقی با کرون (bin/notify.php) فرستاده می‌شود.');
        $this->redirect('/campaigns/' . $c['id']);
    }

    public function cancel(array $p): void
    {
        $cid = $this->cid();
        $c = DB::one("SELECT * FROM sms_campaigns WHERE id = ? AND company_id = ? AND status IN ('draft','queued')", [(int) $p['id'], $cid]) ?? $this->notFound();
        DB::exec("UPDATE notifications SET status = 'failed', last_error = 'لغو کمپین' WHERE company_id = ? AND status = 'queued' AND dedupe_key LIKE ?", [$cid, 'camp' . (int) $c['id'] . '-%']);
        DB::exec("UPDATE sms_campaigns SET status = 'cancelled' WHERE id = ? AND company_id = ?", [$c['id'], $cid]);
        Audit::log('campaign.cancel', 'sms_campaign', (int) $c['id']);
        $this->flash('success', 'کمپین لغو شد؛ پیام‌های ارسال‌نشده متوقف شدند.');
        $this->redirect('/campaigns/' . $c['id']);
    }
}
