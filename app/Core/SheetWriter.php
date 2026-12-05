<?php
declare(strict_types=1);

namespace App\Core;

/**
 * ساخت فایل .xlsx به‌صورت جریانی (بدون سقف سطر و بدون نگه‌داشتن همه‌ی سطرها در حافظه): سطرها مستقیم در فایل موقت نوشته می‌شوند.
 * راست‌به‌چپ، سطر عنوان پررنگ و ثابت. ستون «text» همیشه متن می‌ماند (کد ملی/موبایل با صفر ابتدایی). همه‌ی متن‌ها inlineStr‌اند؛ فرمولی اجرا نمی‌شود.
 */
final class SheetWriter
{
    /** @var resource */
    private $fh;
    private string $tmp;
    private int $r = 1;
    /** @var list<string> */
    private array $types;

    /** @param list<string> $header @param list<string> $types هر ستون: 'text' یا 'num' */
    public function __construct(private array $header, array $types = [])
    {
        $this->types = array_values($types) + array_fill(0, count($header), 'text');
        $this->tmp = tempnam(sys_get_temp_dir(), 'xs') ?: throw new UserError('ساخت فایل موقت ممکن نشد.');
        $this->fh = fopen($this->tmp, 'wb');
        $cols = '';
        foreach ($header as $i => $h) {
            $cols .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . min(45, max(14, mb_strlen($h) + 6)) . '" customWidth="1"/>';
        }
        fwrite($this->fh, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetViews><sheetView rightToLeft="1" workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols>' . $cols . '</cols><sheetData>');
        $row = '<row r="1">';
        foreach ($header as $i => $h) {
            $row .= '<c r="' . self::ref($i) . '1" s="1" t="inlineStr"><is><t>' . self::esc($h) . '</t></is></c>';
        }
        fwrite($this->fh, $row . '</row>');
    }

    /** @param list<mixed> $row */
    public function add(array $row): void
    {
        $this->r++;
        $x = '<row r="' . $this->r . '">';
        foreach (array_values($row) as $i => $v) {
            $s = (string) ($v ?? '');
            if ($s === '') {
                continue;
            }
            $ref = self::ref($i) . $this->r;
            if (($this->types[$i] ?? 'text') === 'num' && preg_match('/^-?(0|[1-9]\d{0,14})$/', $s)) {
                $x .= '<c r="' . $ref . '" s="2"><v>' . $s . '</v></c>';
            } else {
                $x .= '<c r="' . $ref . '" t="inlineStr"><is><t xml:space="preserve">' . self::esc($s) . '</t></is></c>';
            }
        }
        fwrite($this->fh, $x . '</row>');
    }

    /** مسیر فایل .xlsx نهایی (فایل موقت؛ پس از ارسال حذف شود) */
    public function finish(string $sheetName = 'داده'): string
    {
        fwrite($this->fh, '</sheetData></worksheet>');
        fclose($this->fh);
        $ns = 'xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"';
        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet ' . $ns . '><fonts count="2"><font><sz val="11"/><name val="Tahoma"/></font><font><b/><sz val="11"/><name val="Tahoma"/></font></fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FFE8ECFA"/></patternFill></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="3"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"><alignment horizontal="center"/></xf><xf numFmtId="3" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
        $name = preg_replace('/[\[\]:*?\/\\\\]/u', ' ', $sheetName) ?: 'Sheet1';
        $out = tempnam(sys_get_temp_dir(), 'xlsx') ?: throw new UserError('ساخت فایل موقت ممکن نشد.');
        $zip = new \ZipArchive();
        $zip->open($out, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook ' . $ns . ' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="' . self::esc(mb_substr($name, 0, 31)) . '" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
        $zip->addFromString('xl/styles.xml', $styles);
        $zip->addFile($this->tmp, 'xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($this->tmp);
        return $out;
    }

    private static function ref(int $i): string
    {
        $s = '';
        for ($i++; $i > 0; $i = intdiv($i - 1, 26)) {
            $s = chr(65 + ($i - 1) % 26) . $s;
        }
        return $s;
    }

    private static function esc(string $v): string
    {
        return htmlspecialchars(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $v) ?? '', ENT_XML1 | ENT_SUBSTITUTE, 'UTF-8');
    }
}
