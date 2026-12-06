<?php
declare(strict_types=1);

// آزمون خالص فرم‌ساز/صفحه‌ساز (انواع جدید، پاک‌سازی، اعتبارسنجی، رندر امن)
putenv('DB_DSN=sqlite::memory:');
putenv('APP_ENV=local');
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Services\Builder\FormSchema as F;
use App\Services\Builder\PageBlocks as P;

$fails = 0;
function check(string $n, bool $ok): void
{
    global $fails;
    echo ($ok ? 'ok   ' : 'FAIL ') . $n . "\n";
    $fails += $ok ? 0 : 1;
}

// فرم: انواع جدید
$fields = F::sanitize([
    ['id' => 'f1', 'type' => 'url', 'label' => 'سایت', 'required' => true],
    ['id' => 'f2', 'type' => 'phone', 'label' => 'تلفن', 'required' => true],
    ['id' => 'f3', 'type' => 'postal_code', 'label' => 'کدپستی', 'required' => true],
    ['id' => 'f4', 'type' => 'iban', 'label' => 'شبا', 'required' => true],
    ['id' => 'f5', 'type' => 'time', 'label' => 'ساعت', 'required' => true],
    ['id' => 'f6', 'type' => 'rating', 'label' => 'امتیاز', 'required' => true, 'default' => '4'],
    ['id' => 'f7', 'type' => 'text', 'label' => 'x', 'width' => 'third', 'default' => 'پیش‌فرض'],
]);
check('sanitize keeps 7 fields', count($fields) === 7);
check('third width kept', $fields[6]['width'] === 'third' && $fields[6]['default'] === 'پیش‌فرض');
[$e, , ] = F::validate($fields, ['f_f1' => 'https://example.com/a', 'f_f2' => '۰۲۱۱۲۳۴۵۶۷۸', 'f_f3' => '1234567890', 'f_f4' => 'ir06 2960 0000 0010 0324 2000 01', 'f_f5' => '۱۴:۳۰', 'f_f6' => '5', 'f_f7' => 'a']);
check('valid values pass: ' . json_encode($e), $e === []);
[$e] = F::validate($fields, ['f_f1' => 'ftp://x', 'f_f2' => '123', 'f_f3' => '12', 'f_f4' => 'IR062960000000100324200002', 'f_f5' => '25:61', 'f_f6' => '9', 'f_f7' => 'a']);
check('all 6 invalid rejected', count($e) === 6);
$html = F::render($fields, [], [], 'x');
check('rating rendered as 5 radios', substr_count($html, 'type="radio"') === 5 && str_contains($html, 'checked'));
check('third class rendered', str_contains($html, 'bf-third'));

// صفحه: بلوک‌های جدید و پاک‌سازی
$b = P::sanitize([
    ['type' => 'image', 'src' => 'https://evil.example/x.png', 'alt' => 'a'],
    ['type' => 'image', 'src' => '/media?id=12', 'alt' => '<b>x</b>', 'link' => 'javascript:alert(1)'],
    ['type' => 'button', 'items' => [['text' => 'برو', 'url' => 'javascript:alert(1)'], ['text' => 'خوب', 'url' => '/apply', 'style' => 'ghost']]],
    ['type' => 'table', 'head' => 'a | b', 'rows' => ['1 | <script>', '2 | 3']],
    ['type' => 'text', 'heading' => 'h', 'body' => 'b', 'anchor' => 'Bad Anchor!', 'bg' => 'hack', 'align' => 'center'],
    ['type' => 'spacer', 'size' => 'lg'], ['type' => 'plans', 'limit' => '99'], ['type' => 'nope'],
]);
check('unknown block dropped', count($b) === 7);
check('external image src blocked', $b[0]['src'] === '');
check('media src kept', $b[1]['src'] === '/media?id=12' && $b[1]['link'] === '');
check('js: url blocked in button', count($b[2]['items']) === 1 && $b[2]['items'][0]['style'] === 'ghost');
check('bad anchor/bg normalised', $b[4]['anchor'] === '' && $b[4]['bg'] === 'none' && $b[4]['align'] === 'center');
check('plans limit normalised', $b[6]['limit'] === '6');
$out = P::render($b, null, static fn (string $k, array $x): string => '<i>data-' . $k . '</i>');
check('no raw script/js url in output', !str_contains($out, '<script') && !str_contains($out, 'javascript:'));
check('table escapes cells', str_contains($out, '&lt;script&gt;'));
check('data renderer used', str_contains($out, 'data-plans'));
check('style classes present', str_contains($out, 'pb-al-center') && str_contains($out, 'pb-spacer--lg'));
check('defs include style props', in_array('bg', array_column(P::defs()['text']['props'], 'k'), true) && P::defs()['spacer']['props'][0]['k'] === 'size');
echo $fails ? "builder_unit: $fails FAILED\n" : "builder_unit: all passed\n";
exit($fails ? 1 : 0);
