<?php
declare(strict_types=1);

namespace App\Services\Builder;

/** متن امن برای بلوک‌ها: ابتدا escape، سپس فقط پاراگراف، خط جدید و **پررنگ**. هیچ HTML خامی پذیرفته نمی‌شود. */
final class Rich
{
    public static function html(string $s): string
    {
        $paras = preg_split('/\n{2,}/', trim(str_replace("\r", '', $s))) ?: [];
        $out = '';
        foreach ($paras as $p) {
            if ($p === '') {
                continue;
            }
            $h = htmlspecialchars($p, ENT_QUOTES, 'UTF-8');
            $h = preg_replace('/\*\*(.+?)\*\*/su', '<strong>$1</strong>', $h) ?? $h;
            $out .= '<p>' . str_replace("\n", '<br>', $h) . '</p>';
        }
        return $out;
    }

    /** فقط مسیر نسبی (/…) یا https؛ هر چیز دیگر (javascript:، data: …) خالی می‌شود. */
    public static function url(string $u): string
    {
        $u = trim($u);
        if ($u === '' || preg_match('/[\x00-\x20\x7F"<>\\\\]/', $u)) {
            return '';
        }
        if (preg_match('#^/(?!/)#', $u) || preg_match('#^https://[A-Za-z0-9.\-]+(:\d{2,5})?(/\S*)?$#', $u)) {
            return mb_substr($u, 0, 300);
        }
        return '';
    }
}
