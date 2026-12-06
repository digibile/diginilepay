<?php
declare(strict_types=1);

// آزمون هسته‌ی پیامک: failover امن، نامشخص ≠ ناموفق، idempotency، سقف تلاش OTP، پترن (با سرور ساختگی؛ نه سرویس واقعی)
putenv('DB_DSN=sqlite::memory:');
putenv('APP_ENV=local');
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Crypto;
use App\Core\Database as DB;
use App\Core\Migrator;
use App\Services\Integrations;
use App\Services\NotificationService;
use App\Services\SmsAccountService;
use App\Services\SmsHealth;
use App\Services\SmsManager;

$fails = 0;
$total = 0;
function check(string $n, bool $ok): void { global $fails, $total; $total++; if (!$ok) { $fails++; echo "FAIL  $n\n"; } }

Migrator::run(BASE_PATH . '/database/migrations');
DB::exec("INSERT INTO companies (code, name, status) VALUES ('SC', 'sms core', 'active')");
$cid = (int) DB::scalar("SELECT id FROM companies WHERE code='SC'");
$log = tempnam(sys_get_temp_dir(), 'mock');
$port = 9158;
$startMock = static function () use ($port, $log) {
    $p = proc_open(['php', '-S', "127.0.0.1:$port", dirname(__DIR__) . '/tests/mock-http.php'], [['pipe', 'r'], ['file', '/dev/null', 'w'], ['file', '/dev/null', 'w']], $pipes, null, ['MOCK_LOG' => $log, 'PATH' => (string) getenv('PATH')]);
    usleep(600000);
    return $p;
};
$proc = $startMock();
putenv("SMS_TEST_BASE=http://127.0.0.1:$port");
$lastReq = static function () use ($log): array { clearstatcache(); $l = array_values(array_filter(explode("\n", (string) file_get_contents($log)))); return json_decode((string) ($l[count($l) - 1] ?? ''), true) ?: []; };
$msg = static fn (int $id): array => DB::one('SELECT * FROM sms_messages WHERE id = ?', [$id]) ?? [];
$mkAcc = static function (string $prov, string $label, int $pri, array $vals, int $otp = 1) use ($cid): int {
    return DB::insert('INSERT INTO sms_provider_accounts (company_id, provider, label, priority, is_active, allow_otp, settings_enc, created_at) VALUES (?, ?, ?, ?, 1, ?, ?, ?)', [$cid, $prov, $label, $pri, $otp, Crypto::encrypt((string) json_encode($vals)), date('Y-m-d H:i:s')]);
};

// A) پیش‌فرض ناقص (رد قطعی) ← پشتیبان سالم: failover و ثبت مبدأ
Integrations::save($cid, ['sms_driver' => 'melipayamak'], 1); // بدون نام کاربری/رمز ⇒ رد قطعی
$acc = $mkAcc('ippanel', 'پشتیبان ایپنل', 5, ['sms_ippanel_key' => 'BK', 'sms_ippanel_sender' => '+983000']);
$r = SmsManager::send($cid, '09121234567', 'سلام', ['request_id' => 'a-1']);
$m = $msg($r['id']);
check('failover: definitive refusal moves on to the next account and is accepted', $r['ok'] && $m['status'] === 'accepted' && $m['provider'] === 'ippanel' && (int) $m['account_id'] === $acc);
check('failover: origin of the failover is recorded and both attempts are logged', str_contains((string) $m['failover_from'], 'حساب پیش‌فرض') && (int) DB::scalar('SELECT COUNT(*) FROM sms_message_attempts WHERE message_id = ?', [$r['id']]) === 2 && (int) $m['attempts'] === 2);
check('failover: the backup key was used only for that attempt (no leak into stored settings)', Integrations::get('sms_ippanel_key', $cid) === '' && ($lastReq()['headers']['Authorization'] ?? '') === 'BK');

// B) idempotency: همان request_id دوباره ارسال نمی‌شود
$n = (int) DB::scalar('SELECT COUNT(*) FROM sms_messages');
$r2 = SmsManager::send($cid, '09121234567', 'سلام', ['request_id' => 'a-1']);
check('idempotency: same request id is never sent twice', $r2['duplicate'] === true && $r2['id'] === $r['id'] && (int) DB::scalar('SELECT COUNT(*) FROM sms_messages') === $n);

// C) پاسخ نامشخص (قطع شبکه) ⇒ unknown و بدون failover
proc_terminate($proc);
usleep(500000);
Integrations::save($cid, ['sms_driver' => 'ippanel', 'sms_ippanel_key' => 'DK', 'sms_ippanel_sender' => '+983001'], 1);
$r3 = SmsManager::send($cid, '09121234568', 'سلام', ['request_id' => 'c-1']);
check('unknown: no response is recorded as unknown, not failed', $r3['status'] === 'unknown' && !$r3['ok']);
check('unknown: no failover and no second attempt (could double-send)', (int) $msg($r3['id'])['attempts'] === 1 && (int) DB::scalar('SELECT COUNT(*) FROM sms_message_attempts WHERE message_id = ?', [$r3['id']]) === 1);
$proc = $startMock();

// D) OTP: حداکثر دو تلاش و فقط حساب‌های مجاز
Integrations::save($cid, ['sms_driver' => 'melipayamak'], 1);
DB::exec('DELETE FROM sms_provider_accounts');
$mkAcc('melipayamak', 'خراب ۱', 1, []);
$mkAcc('melipayamak', 'خراب ۲', 2, []);
$mkAcc('melipayamak', 'خراب ۳', 3, []);
$ro = SmsManager::send($cid, '09121234569', 'کد', ['type' => 'otp', 'otp_code' => '123456', 'stored_body' => 'کد: ******', 'request_id' => 'o-1']);
check('otp: at most two attempts even with more broken accounts', $ro['status'] === 'failed' && (int) DB::scalar('SELECT COUNT(*) FROM sms_message_attempts WHERE message_id = ?', [$ro['id']]) === 2);
$rn = SmsManager::send($cid, '09121234569', 'متن', ['type' => 'notify', 'request_id' => 'n-1']);
check('notify: up to three attempts', (int) DB::scalar('SELECT COUNT(*) FROM sms_message_attempts WHERE message_id = ?', [$rn['id']]) === 3);
check('otp: the raw code is never stored', !str_contains((string) $msg($ro['id'])['body'], '123456'));
DB::exec('DELETE FROM sms_provider_accounts');
$mkAcc('ippanel', 'بدون OTP', 1, ['sms_ippanel_key' => 'X', 'sms_ippanel_sender' => '+98300'], 0);
check('otp: accounts not allowed for OTP are excluded from the chain', count(SmsAccountService::chain($cid, true)) === 1 && count(SmsAccountService::chain($cid, false)) === 2);

// E) پترن OTP روی حساب پیش‌فرض
DB::exec('DELETE FROM sms_provider_accounts');
Integrations::save($cid, ['sms_driver' => 'ippanel', 'sms_ippanel_key' => 'PK', 'sms_ippanel_sender' => '+98300', 'sms_otp_template' => 'pat123', 'sms_otp_var' => 'code'], 1);
$rp = SmsManager::send($cid, '09121234560', 'کد', ['type' => 'otp', 'otp_code' => '654321', 'stored_body' => 'کد: ******', 'request_id' => 'p-1']);
$rq = $lastReq();
check('pattern: OTP uses the pattern API with the configured variable', $rp['ok'] && str_contains($rq['body'], '"sending_type":"pattern"') && str_contains($rq['body'], 'pat123') && str_contains($rq['body'], '"code":"654321"') && (string) DB::scalar('SELECT mode FROM sms_message_attempts WHERE message_id = ?', [$rp['id']]) === 'pattern');
check('pattern: stored body stays masked', !str_contains((string) $msg($rp['id'])['body'], '654321'));

// F) فقط یک حساب مشخص (تست حساب)
Integrations::save($cid, ['sms_driver' => 'melipayamak', 'sms_otp_template' => ''], 1);
$bk = $mkAcc('ippanel', 'تست حساب', 5, ['sms_ippanel_key' => 'ONLY', 'sms_ippanel_sender' => '+98311']);
$rt = SmsManager::send($cid, '09121234561', 'آزمایش', ['type' => 'test', 'only_account' => $bk, 'request_id' => 't-1']);
check('test: only the chosen account is used (no failover chain)', $rt['ok'] && (int) $msg($rt['id'])['account_id'] === $bk && (int) $msg($rt['id'])['attempts'] === 1);
check('account: last success is stored on the account', DB::scalar('SELECT last_ok_at FROM sms_provider_accounts WHERE id = ?', [$bk]) !== null);

// G) زمان‌بندی، ساعت سکوت و انصراف (کمپین)
Integrations::save($cid, ['sms_driver' => 'ippanel', 'sms_ippanel_key' => 'PK', 'sms_ippanel_sender' => '+98300', 'sms_quiet_from' => '21:00', 'sms_quiet_to' => '08:00'], 1);
$at = fn (string $h) => strtotime('2026-03-10 ' . $h . ':00');
check('quiet: overnight range (23:00 and 03:00 inside, 12:00 outside)', NotificationService::inQuietHours($cid, $at('23:00')) && NotificationService::inQuietHours($cid, $at('03:00')) && !NotificationService::inQuietHours($cid, $at('12:00')));
$future = date('Y-m-d H:i:s', time() + 3600);
$nS = NotificationService::enqueue($cid, null, '09121230001', 'manual', ['body' => 'زمان‌بندی'], 'camp9-1', null, $future);
$nO = NotificationService::enqueue($cid, null, '09121230002', 'manual', ['body' => 'انصراف'], 'camp9-2');
$nN = NotificationService::enqueue($cid, null, '09121230003', 'inst_due', ['name' => 'x', 'seq' => '1', 'amount' => '1', 'due' => 'd'], 'due:9');
DB::exec('INSERT INTO sms_optouts (company_id, mobile, created_at) VALUES (?, ?, ?)', [$cid, '09121230002', date('Y-m-d H:i:s')]);
Integrations::save($cid, ['sms_quiet_from' => '', 'sms_quiet_to' => ''], 1);
NotificationService::dispatch($cid, 50);
$st = fn (int $id) => (string) DB::scalar('SELECT status FROM notifications WHERE id = ?', [$id]);
check('schedule: a future message is not sent early', $st($nS) === 'queued');
check('optout: campaign message to an opted-out mobile is never sent', $st($nO) === 'failed');
check('optout: a transactional message is unaffected', $st($nN) === 'sent');
DB::exec('UPDATE notifications SET scheduled_at = ? WHERE id = ?', [date('Y-m-d H:i:s', time() - 5), $nS]);
$h = date('H:i');
Integrations::save($cid, ['sms_quiet_from' => $h, 'sms_quiet_to' => date('H:i', time() + 7200)], 1);
NotificationService::dispatch($cid, 50);
check('quiet: a due campaign message waits during quiet hours', $st($nS) === 'queued');
$nQ = NotificationService::enqueue($cid, null, '09121230004', 'payment_ok', ['name' => 'x', 'amount' => '1', 'ref' => 'r'], 'pay:9');
NotificationService::dispatch($cid, 50);
check('quiet: transactional messages still go out', $st($nQ) === 'sent');
Integrations::save($cid, ['sms_quiet_from' => '', 'sms_quiet_to' => ''], 1);
NotificationService::dispatch($cid, 50);
check('schedule: sent once due and out of quiet hours', $st($nS) === 'sent');

// H) کمپین با کد الگو (پترن): فقط وقتی سامانه‌ی ارسال با سامانه‌ی قالب یکی است
$cu = DB::insert("INSERT INTO customers (company_id, full_name, national_code, mobile, status, created_at) VALUES (?, 'علی رضایی', '0012345679', '09121230010', 'active', ?)", [$cid, date('Y-m-d H:i:s')]);
DB::exec("INSERT INTO sms_templates (company_id, code, body, updated_at, title, is_custom, provider, pattern_code, var_map) VALUES (?, 'c_pat', '{name} عزیز از {company}', ?, 'پترن', 1, 'ippanel', 'pat777', ?)", [$cid, date('Y-m-d H:i:s'), json_encode(['name' => 'name', 'company' => 'company'])]);
$cp = DB::insert("INSERT INTO sms_campaigns (company_id, name, audience, body, status, total, created_at, template_code) VALUES (?, 'k', 'all', '{name} عزیز از {company}', 'queued', 1, ?, 'c_pat')", [$cid, date('Y-m-d H:i:s')]);
$nP = NotificationService::enqueue($cid, $cu, '09121230010', 'manual', ['body' => 'علی رضایی عزیز از sms core'], 'camp' . $cp . '-' . $cu);
NotificationService::dispatch($cid, 50);
$rq = $lastReq();
check('campaign pattern: same provider sends via pattern with mapped variables', $st($nP) === 'sent' && str_contains($rq['body'] ?? '', 'pat777') && str_contains($rq['body'] ?? '', 'علی رضایی') || str_contains($rq['body'] ?? '', '\u0639'));
Integrations::save($cid, ['sms_driver' => 'melipayamak', 'sms_melipayamak_user' => 'u', 'sms_melipayamak_pass' => 'p', 'sms_melipayamak_sender' => '3000'], 1);
$mode = fn (int $nid) => (string) DB::scalar('SELECT a.mode FROM sms_message_attempts a JOIN sms_messages m ON m.id = a.message_id WHERE m.notification_id = ? ORDER BY a.id DESC LIMIT 1', [$nid]);
check('campaign pattern: attempt is logged as pattern mode', $mode($nP) === 'pattern');
DB::exec('DELETE FROM sms_provider_accounts');
DB::exec('DELETE FROM sms_message_attempts WHERE provider = \'melipayamak\''); // سابقه‌ی شکست‌های قبلی قطع‌کننده را فعال نکند
$nT = NotificationService::enqueue($cid, $cu, '09121230011', 'manual', ['body' => 'متن کامل'], 'camp' . $cp . '-' . ($cu + 1));
DB::exec('INSERT INTO sms_optouts (company_id, mobile, created_at) VALUES (?, ?, ?)', [$cid, '09121230099', date('Y-m-d H:i:s')]);
NotificationService::dispatch($cid, 50);
check('campaign pattern: different provider falls back to plain text (never a foreign pattern code)', $mode($nT) === 'text');

// I) قطع‌کننده‌ی مدار و سلامت
DB::exec('DELETE FROM sms_message_attempts');
DB::exec('DELETE FROM sms_provider_accounts');
Integrations::save($cid, ['sms_driver' => 'melipayamak', 'sms_melipayamak_user' => '', 'sms_melipayamak_pass' => '', 'sms_melipayamak_sender' => ''], 1);
$bk2 = $mkAcc('ippanel', 'پشتیبان سلامت', 5, ['sms_ippanel_key' => 'HK', 'sms_ippanel_sender' => '+98300']);
check('breaker: healthy default is not tripped at first', !SmsHealth::tripped($cid, null, 'melipayamak'));
for ($i = 1; $i <= 3; $i++) {
    SmsManager::send($cid, '09121230' . (200 + $i), 'x', ['request_id' => 'h-' . $i]);
}
check('breaker: three consecutive refusals trip the default account', SmsHealth::tripped($cid, null, 'melipayamak') && SmsHealth::state($cid, null, 'melipayamak') === 'down');
check('breaker: tripped account moves to the end of the chain (not removed)', ($c = SmsAccountService::chain($cid, false)) && count($c) === 2 && $c[0]['id'] === $bk2 && ($c[1]['tripped'] ?? false) === true);
$r4 = SmsManager::send($cid, '09121230204', 'x', ['request_id' => 'h-4']);
check('breaker: next message goes straight to the healthy account with one attempt', $r4['ok'] && (int) $msg($r4['id'])['attempts'] === 1 && (int) $msg($r4['id'])['account_id'] === $bk2);
check('breaker: cooldown expiry probes the account again', !SmsHealth::tripped($cid, null, 'melipayamak', time() + 3600));
$st2 = SmsHealth::stats($cid, $bk2, 'ippanel');
check('health: stats count real attempts and rate', $st2['total'] >= 1 && $st2['rate'] === 100 && SmsHealth::state($cid, $bk2, 'ippanel') === 'ok');
check('health: no attempts means idle', SmsHealth::state($cid, 999999, 'ippanel') === 'idle');

// J) متغیرهای سیستم قالب و سازگاری با کمپین گروهی
check('template vars: rich system variable list with sample values for every key', count(\App\Services\SmsTemplateService::SOURCES) >= 12 && !array_diff_key(\App\Services\SmsTemplateService::SOURCES, \App\Services\SmsTemplateService::SAMPLE));
check('template vars: name/company-only text is campaign-safe', \App\Services\SmsTemplateService::campaignSafe('{name} از {company}', []));
check('template vars: event-only variables are not campaign-safe', !\App\Services\SmsTemplateService::campaignSafe('{name} قسط {amount}', []));
check('template vars: a provider variable mapped to name stays campaign-safe', \App\Services\SmsTemplateService::campaignSafe('{token} عزیز', ['token' => 'name']));

// K) پترن جدا برای ورود/بازیابی و نرمال‌سازی شماره
DB::exec('DELETE FROM sms_provider_accounts');
Integrations::save($cid, ['sms_driver' => 'ippanel', 'sms_ippanel_key' => 'PK', 'sms_ippanel_sender' => '+98300', 'sms_otp_template' => 'genpat', 'sms_otp_template_login' => 'loginpat', 'sms_otp_template_reset' => '', 'sms_otp_var' => 'code', 'sms_quiet_from' => '', 'sms_quiet_to' => ''], 1);
SmsManager::send($cid, '09121230301', 'کد', ['type' => 'otp', 'otp_code' => '111222', 'otp_purpose' => 'login', 'request_id' => 'k-1']);
check('otp pattern: login uses its own pattern', str_contains($lastReq()['body'] ?? '', 'loginpat'));
SmsManager::send($cid, '09121230302', 'کد', ['type' => 'otp', 'otp_code' => '333444', 'otp_purpose' => 'reset', 'request_id' => 'k-2']);
check('otp pattern: reset falls back to the general pattern when its own is empty', str_contains($lastReq()['body'] ?? '', 'genpat') && !str_contains($lastReq()['body'] ?? '', 'loginpat'));
SmsManager::send($cid, '09121230303', 'کد', ['type' => 'otp', 'otp_code' => '555666', 'request_id' => 'k-3']);
check('otp pattern: no purpose uses the general pattern', str_contains($lastReq()['body'] ?? '', 'genpat'));
check('mobile: normalizes Persian digits, +98, 0098, 98 and missing zero', \App\Core\Fields::mobile('۰۹۱۲ ۱۲۳-۴۵۶۷') === '09121234567' && \App\Core\Fields::mobile('+98 912 123 4567') === '09121234567' && \App\Core\Fields::mobile('00989121234567') === '09121234567' && \App\Core\Fields::mobile('989121234567') === '09121234567' && \App\Core\Fields::mobile('9121234567') === '09121234567');
check('mobile: rejects landlines and short numbers', \App\Core\Fields::mobile('02112345678') === '' && \App\Core\Fields::mobile('0912123') === '' && \App\Core\Fields::mobile('') === '');

if (is_resource($proc)) {
    proc_terminate($proc);
}
@unlink($log);
echo $fails === 0 ? "sms-core: all $total checks passed\n" : "sms-core: $fails of $total FAILED\n";
exit($fails === 0 ? 0 : 1);
