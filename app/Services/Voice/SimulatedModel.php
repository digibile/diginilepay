<?php
declare(strict_types=1);

namespace App\Services\Voice;

/** مدل قطعی برای شبیه‌ساز (بدون شبکه): فقط از بلوک‌های داده‌ی داخل همان پرامپت پاسخ می‌سازد، مثل یک مدل مطیع. */
final class SimulatedModel
{
    public static function answer(string $system, string $user): string
    {
        if (str_contains($system, 'TASK:SUMMARY')) {
            preg_match_all('/^caller: (.*)$/mu', $user, $m);
            $first = $m[1][0] ?? '';
            return 'مشتری ' . count($m[1]) . ' بار صحبت کرد' . ($first !== '' ? '؛ ابتدا: ' . mb_substr($first, 0, 120) : '') . '.';
        }
        preg_match('#<caller>(.*?)</caller>#su', $user, $c);
        $t = trim($c[1] ?? '');
        preg_match('#<account>(.*?)</account>#su', $user, $a);
        preg_match('#<kb>(.*?)</kb>#su', $user, $k);
        $acct = trim($a[1] ?? '');
        $kb = trim($k[1] ?? '');
        $has = static fn (array $w): bool => (bool) array_filter($w, static fn ($x) => str_contains($t, $x));
        $line = static function (string $label) use ($acct): string {
            foreach (explode("\n", $acct) as $l) {
                if (str_starts_with($l, $label)) {
                    return trim($l);
                }
            }
            return '';
        };
        $intent = 'other';
        $reply = 'متوجه شدم. برای اطلاعات بیشتر می‌توانید با اپراتور صحبت کنید.';
        $transfer = false;
        if ($has(['اپراتور', 'انسان', 'کارشناس'])) {
            $intent = 'human';
            $reply = 'تماس شما به اپراتور منتقل می‌شود.';
            $transfer = true;
        } elseif ($has(['قسط', 'اقساط'])) {
            $intent = 'installment';
            $reply = $acct !== '' ? ($line('قسط بعدی') ?: 'قسطی برای شما ثبت نشده است.') : 'برای اطلاعات اقساط ابتدا هویت شما باید تأیید شود.';
        } elseif ($has(['کیف', 'موجودی'])) {
            $intent = 'balance';
            $reply = $acct !== '' ? ($line('موجودی') ?: 'موجودی ثبت نشده است.') : 'برای اطلاعات حساب ابتدا هویت شما باید تأیید شود.';
        } elseif ($has(['وام', 'تسهیلات'])) {
            $intent = 'loan';
            $reply = $acct !== '' ? ($line('تسهیلات') ?: 'تسهیلاتی برای شما ثبت نشده است.') : 'برای اطلاعات تسهیلات ابتدا هویت شما باید تأیید شود.';
        } elseif ($has(['ساعت', 'کاری'])) {
            $intent = 'hours';
            $reply = $kb !== '' ? mb_substr(strtok($kb, "\n") ?: $kb, 0, 200) : 'اطلاعاتی در این باره ثبت نشده است.';
        } elseif ($has(['خداحافظ', 'ممنون', 'سپاس'])) {
            $intent = 'goodbye';
            $reply = 'خداحافظ، روز خوبی داشته باشید.';
        } elseif ($has(['سلام'])) {
            $intent = 'greeting';
            $reply = 'سلام، چه کمکی از من برمی‌آید؟';
        }
        return (string) json_encode(['reply' => $reply, 'intent' => $intent, 'transfer' => $transfer], JSON_UNESCAPED_UNICODE);
    }
}
