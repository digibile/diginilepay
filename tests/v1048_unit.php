<?php
declare(strict_types=1);

// آزمون خالص ۱.۰.۴۸: اسلایدر، چک‌لیست، پیش‌تنظیم‌های هوش مصنوعی (بدون شبکه و بدون پایگاه داده)
putenv('DB_DSN=sqlite::memory:');
putenv('APP_ENV=local');
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Services\AiService;
use App\Services\ChecklistService as CS;
use App\Services\Integrations;
use App\Services\SlideService as S;

$fails = 0;
function check(string $n, bool $ok): void
{
    global $fails;
    echo ($ok ? 'ok   ' : 'FAIL ') . $n . "\n";
    $fails += $ok ? 0 : 1;
}

// --- اسلایدر
check('safeUrl internal/anchor/https', S::safeUrl('/catalog') === '/catalog' && S::safeUrl('#apply') === '#apply' && S::safeUrl('https://a.ir/x') === 'https://a.ir/x');
check('safeUrl rejects js/data/http/protocol-relative', S::safeUrl('javascript:alert(1)') === '' && S::safeUrl('data:text/html,x') === '' && S::safeUrl('http://a.ir') === '' && S::safeUrl('//evil.com') === '');
[$d, $e] = S::validate(['title' => 'عنوان', 'button_url' => 'javascript:x', 'theme' => 'nope', 'sort_order' => '99999', 'is_active' => '1']);
check('validate flags bad url, normalizes theme/order', count($e) === 1 && $d['theme'] === 'indigo' && $d['sort_order'] === 9999);
[, $e] = S::validate(['title' => '']);
check('validate requires title', count($e) === 1);
[, $e] = S::validate(['title' => str_repeat('ا', 121)]);
check('validate title max', count($e) === 1);
$def = S::defaults(['hero_title' => 'T', 'hero_lead' => 'L']);
check('defaults: 3 slides, first from copy, urls safe', count($def) === 3 && $def[0]['title'] === 'T' && S::safeUrl($def[1]['url']) === $def[1]['url']);

// --- چک‌لیست
$it = CS::parseItems("* الزامی اول\n\n  دوم  \n*\n* سوم");
check('parseItems keys/required/skips blanks', count($it) === 3 && $it[0]['r'] === true && $it[1]['r'] === false && $it[1]['t'] === 'دوم' && $it[2]['k'] === 'i3');
check('itemsText roundtrip', CS::parseItems(CS::itemsText($it)) === $it);
check('parseItems truncates long lines', mb_strlen(CS::parseItems(str_repeat('x', 500))[0]['t']) === 160);
foreach (CS::STARTERS as $s) {
    check('starter valid: ' . $s['name'], isset(CS::SCOPES[$s['scope']]) && count(CS::parseItems($s['items'])) >= 3);
}

// --- هوش مصنوعی
$okAll = true;
foreach (AiService::PRESETS as $k => $p) {
    $okAll = $okAll && isset(Integrations::AI_DRIVERS[$p['driver']]) && ($p['base'] === '' || str_starts_with($p['base'], 'https://'));
}
check('presets: valid drivers and https bases', $okAll);
check('presets include anthropic/gemini/openai/custom', isset(AiService::PRESETS['anthropic'], AiService::PRESETS['gemini'], AiService::PRESETS['openai'], AiService::PRESETS['custom']));
check('maskKey hides short keys', AiService::maskKey('sk-fake') === '••••••••' && AiService::maskKey('') === '');
check('maskKey long shows last 4 only', AiService::maskKey('sk-abcdefghijklmnop1234') === '••••1234');
check('safeBase blocks private/loopback/http', !AiService::safeBase('https://127.0.0.1/v1') && !AiService::safeBase('http://api.openai.com/v1') && !AiService::safeBase('https://10.0.0.5/v1'));

echo $fails === 0 ? "\nهمه‌ی آزمون‌ها گذشت\n" : "\n$fails آزمون ناموفق\n";
exit($fails === 0 ? 0 : 1);
