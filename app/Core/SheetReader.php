<?php
declare(strict_types=1);

namespace App\Core;

/**
 * خواندن جریانی (streaming) فایل CSV/TSV یا Excel (.xlsx، برگه‌ی اول) بدون سقف تعداد سطر:
 * هر بار فقط یک سطر در حافظه است، پس فایل چند صد مگابایتی هم خوانده می‌شود.
 * CSV با کدگذاری UTF-8 یا ویندوز-۱۲۵۶ (Excel فارسی) و جداکننده‌ی , ; TAB پشتیبانی می‌شود.
 */
final class SheetReader
{
    /** @return \Generator<int,list<string>> کلید = شماره‌ی سطر در فایل (از ۱) */
    public static function rows(string $path): \Generator
    {
        if (!is_file($path)) {
            throw new UserError('فایل پیدا نشد.');
        }
        $magic = (string) @file_get_contents($path, false, null, 0, 4);
        if ($magic === "PK\x03\x04") {
            yield from self::xlsx($path);
        } elseif (str_starts_with($magic, "\xD0\xCF\x11\xE0")) {
            throw new UserError('فایل Excel قدیمی (.xls) پشتیبانی نمی‌شود؛ در Excel با «Save As» به قالب .xlsx یا CSV UTF-8 ذخیره کنید.');
        } else {
            yield from self::csv($path);
        }
    }

    /** @return \Generator<int,list<string>> */
    private static function csv(string $path): \Generator
    {
        $fh = fopen($path, 'rb');
        $sample = (string) fread($fh, 65536);
        rewind($fh);
        if (str_starts_with($sample, "\xEF\xBB\xBF")) {
            fread($fh, 3);
            $sample = substr($sample, 3);
        }
        if (!mb_check_encoding($sample, 'UTF-8') && !mb_check_encoding(substr($sample, 0, -3), 'UTF-8')) {
            stream_filter_append($fh, 'convert.iconv.WINDOWS-1256/UTF-8//IGNORE', STREAM_FILTER_READ);
        }
        $first = strtok($sample, "\n") ?: '';
        $delim = ',';
        foreach ([';', "\t", '|'] as $c) {
            if (substr_count($first, $c) > substr_count($first, $delim)) {
                $delim = $c;
            }
        }
        $n = 0;
        try {
            while (($r = fgetcsv($fh, 0, $delim, '"', '')) !== false) {
                $n++;
                if ($r === [null]) {
                    continue;
                }
                yield $n => array_map(static fn ($v) => trim((string) $v), $r);
            }
        } finally {
            fclose($fh);
        }
    }

    /** @return \Generator<int,list<string>> */
    private static function xlsx(string $path): \Generator
    {
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            throw new UserError('فایل Excel معتبر نیست.');
        }
        $sheet = null;
        $names = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $n = (string) $zip->getNameIndex($i);
            if (preg_match('#^xl/worksheets/sheet\d+\.xml$#', $n)) {
                $names[] = $n;
            }
        }
        natsort($names);
        $sheet = $names ? array_values($names)[0] : null;
        if ($sheet === null) {
            $zip->close();
            throw new UserError('برگه‌ی اول فایل Excel پیدا نشد.');
        }
        $shared = [];
        if ($zip->statName('xl/sharedStrings.xml')) {
            $xr = new \XMLReader();
            $xr->open('zip://' . $path . '#xl/sharedStrings.xml', null, LIBXML_NONET | LIBXML_COMPACT);
            while ($xr->read()) {
                if ($xr->nodeType === \XMLReader::ELEMENT && $xr->name === 'si') {
                    $si = simplexml_import_dom($xr->expand(new \DOMDocument()));
                    $t = '';
                    if (isset($si->t)) {
                        $t = (string) $si->t;
                    } else {
                        foreach ($si->r as $r) {
                            $t .= (string) $r->t;
                        }
                    }
                    $shared[] = $t;
                }
            }
            $xr->close();
        }
        $zip->close();
        $xr = new \XMLReader();
        $xr->open('zip://' . $path . '#' . $sheet, null, LIBXML_NONET | LIBXML_COMPACT);
        $line = 0;
        try {
            while ($xr->read()) {
                if ($xr->nodeType !== \XMLReader::ELEMENT || $xr->name !== 'row') {
                    continue;
                }
                $row = simplexml_import_dom($xr->expand(new \DOMDocument()));
                $line = (int) ($row['r'] ?: $line + 1);
                $cells = [];
                foreach ($row->c as $c) {
                    $type = (string) $c['t'];
                    $v = (string) $c->v;
                    if ($type === 's') {
                        $v = $shared[(int) $v] ?? '';
                    } elseif ($type === 'inlineStr') {
                        $v = (string) $c->is->t;
                    } elseif ($type === 'b') {
                        $v = $v === '1' ? '1' : '0';
                    } elseif (($type === '' || $type === 'n') && is_numeric($v)) {
                        if (str_contains($v, 'E')) {
                            $v = sprintf('%.0f', (float) $v);
                        } elseif (str_contains($v, '.') && abs((float) $v - round((float) $v)) < 1e-6) {
                            $v = (string) (int) round((float) $v);
                        }
                    }
                    $cells[self::col((string) $c['r'])] = trim($v);
                }
                $out = [];
                $max = $cells ? max(array_keys($cells)) : -1;
                for ($i = 0; $i <= $max; $i++) {
                    $out[$i] = $cells[$i] ?? '';
                }
                if ($out) {
                    yield $line => $out;
                }
            }
        } finally {
            $xr->close();
        }
    }

    private static function col(string $ref): int
    {
        $n = 0;
        foreach (str_split(strtoupper(preg_replace('/[^A-Za-z]/', '', $ref) ?? '')) as $ch) {
            $n = $n * 26 + (ord($ch) - 64);
        }
        return max(0, $n - 1);
    }
}
