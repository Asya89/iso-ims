<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class Iso27001ReportExporter
{
    /**
     * @param  array<string, mixed>  $report
     */
    public function excel(array $report, string $filename): StreamedResponse
    {
        $rows = $this->sheetRows($report);
        $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new ZipArchive;
        $zip->open($tmp, ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', $this->contentTypes());
        $zip->addFromString('_rels/.rels', $this->rels());
        $zip->addFromString('xl/workbook.xml', $this->workbook());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRels());
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->sheet($rows));
        $zip->close();

        return response()->streamDownload(function () use ($tmp) {
            echo file_get_contents($tmp);
            @unlink($tmp);
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * @param  array<string, mixed>  $report
     */
    public function pdf(array $report, string $filename): StreamedResponse
    {
        $pdf = $this->buildPdf($this->pdfLines($report));

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf;
        }, $filename, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    /**
     * @param  array<string, mixed>  $report
     * @return list<list<string>>
     */
    private function sheetRows(array $report): array
    {
        $rows = [
            [__('ui.reports.organization'), (string) $report['organization']],
            [__('ui.export.standard'), 'ISO/IEC 27001 · '.__('ui.common.iso_iec_27001_official').(app()->getLocale() === 'hy' ? ' · '.__('ui.common.iso_iec_27001_title') : '')],
            [__('ui.dashboard.reports'), Locale::pick($report['title'] ?? '', $report['title_hy'] ?? '')],
            [__('ui.reports.period'), (string) $report['period']],
            [__('ui.reports.generated_at'), (string) $report['generated_at']],
            [__('ui.reports.records'), (string) $report['statistics']['total']],
            [],
        ];

        foreach ($report['statistics']['by_status'] as $status => $count) {
            $rows[] = [__('ui.common.status').': '.$this->statusLabel((string) $status), (string) $count];
        }

        $rows[] = [];
        $rows[] = array_map(fn (array $column) => Locale::pick($column['label'] ?? '', $column['label_hy'] ?? ''), $report['columns']);

        foreach ($report['rows'] as $row) {
            $rows[] = array_map(fn (array $column) => $this->cell($row, $column['key']), $report['columns']);
        }

        if ($report['rows'] === []) {
            $rows[] = [__('ui.reports.no_records')];
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $report
     * @return list<string>
     */
    private function pdfLines(array $report): array
    {
        $lines = [
            'ISO/IEC 27001',
            __('ui.common.iso_iec_27001_official'),
            ...(app()->getLocale() === 'hy' ? [__('ui.common.iso_iec_27001_title')] : []),
            Locale::pick($report['title'] ?? '', $report['title_hy'] ?? ''),
            __('ui.reports.organization').': '.$report['organization'],
            __('ui.reports.period').': '.$report['period'],
            __('ui.reports.generated_at').': '.$report['generated_at'],
            __('ui.reports.records').': '.$report['statistics']['total'],
            '',
        ];

        foreach ($report['statistics']['by_status'] as $status => $count) {
            $lines[] = __('ui.common.status').' '.$this->statusLabel((string) $status).': '.$count;
        }

        $lines[] = '';

        if ($report['rows'] === []) {
            $lines[] = __('ui.reports.no_records');
        }

        foreach ($report['rows'] as $row) {
            $lines[] = implode(' | ', [
                (string) ($row['date'] ?? ''),
                (string) ($row['reference'] ?? ''),
                Locale::pick($row['category'] ?? '', $row['category_hy'] ?? ''),
                (string) ($row['detail'] ?? ''),
                $this->statusLabel((string) ($row['status'] ?? '')),
                (string) ($row['responsible'] ?? ''),
            ]);
        }

        return $lines;
    }

    /**
     * @param  list<string>  $lines
     */
    private function buildPdf(array $lines): string
    {
        $pages = $this->paginate($lines);
        $images = [];

        foreach ($pages as $pageLines) {
            $image = $this->renderPage($pageLines);
            $images[] = $this->pngToJpeg($image);
            imagedestroy($image);
        }

        $width = 595;
        $height = 842;
        $objects = [];
        $pageCount = count($images);
        $kids = [];

        $objects[] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[] = ''; // pages object filled later

        $nextId = 3;
        $pageObjectIds = [];

        foreach ($images as $jpeg) {
            $pageId = $nextId++;
            $contentId = $nextId++;
            $imageId = $nextId++;
            $pageObjectIds[] = $pageId;
            $kids[] = $pageId.' 0 R';
            $content = "q {$width} 0 0 {$height} 0 0 cm /Im0 Do Q";
            $objects[$pageId - 1] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '.$width.' '.$height.'] /Contents '.$contentId.' 0 R /Resources << /XObject << /Im0 '.$imageId.' 0 R >> >> >>';
            $objects[$contentId - 1] = '<< /Length '.strlen($content)." >>\nstream\n{$content}\nendstream";
            $objects[$imageId - 1] = '<< /Type /XObject /Subtype /Image /Width 1240 /Height 1754 /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length '.strlen($jpeg)." >>\nstream\n{$jpeg}\nendstream";
        }

        $objects[1] = '<< /Type /Pages /Kids ['.implode(' ', $kids).'] /Count '.$pageCount.' >>';
        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n{$object}\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= 'xref
0 '.(count($objects) + 1)."
0000000000 65535 f \n";

        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= 'trailer << /Size '.(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";

        return $pdf;
    }

    /**
     * @param  list<string>  $lines
     * @return list<list<string>>
     */
    private function paginate(array $lines): array
    {
        $font = $this->fontPath();
        $pages = [];
        $current = [];
        $y = 60;

        foreach ($lines as $line) {
            foreach ($this->wrap($line, $font, 16, 1100) as $wrapped) {
                if ($y > 1680) {
                    $pages[] = $current;
                    $current = [];
                    $y = 60;
                }
                $current[] = $wrapped;
                $y += 28;
            }
        }

        $pages[] = $current ?: [''];

        return $pages;
    }

    /**
     * @param  list<string>  $lines
     */
    private function renderPage(array $lines): \GdImage
    {
        $image = imagecreatetruecolor(1240, 1754);
        $white = imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 15, 23, 42);
        imagefilledrectangle($image, 0, 0, 1240, 1754, $white);

        $font = $this->fontPath();
        $y = 60;

        foreach ($lines as $line) {
            imagettftext($image, 16, 0, 60, $y, $black, $font, $line);
            $y += 28;
        }

        return $image;
    }

    /**
     * @return list<string>
     */
    private function wrap(string $text, string $font, int $size, int $maxWidth): array
    {
        $words = preg_split('/\s+/u', $text) ?: [$text];
        $lines = [];
        $current = '';

        foreach ($words as $word) {
            $trial = trim($current.' '.$word);
            $box = imagettfbbox($size, 0, $font, $trial);
            $width = abs(($box[2] ?? 0) - ($box[0] ?? 0));

            if ($width > $maxWidth && $current !== '') {
                $lines[] = $current;
                $current = $word;
            } else {
                $current = $trial;
            }
        }

        if ($current !== '') {
            $lines[] = $current;
        }

        return $lines ?: [''];
    }

    private function pngToJpeg(\GdImage $image): string
    {
        ob_start();
        imagejpeg($image, null, 90);

        return (string) ob_get_clean();
    }

    private function fontPath(): string
    {
        $candidates = [
            '/usr/share/fonts/truetype/noto/NotoSansArmenian-Regular.ttf',
            '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
        ];

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        abort(500, __('ui.errors.unicode_font'));
    }

    /**
     * @param  list<list<string>>  $rows
     */
    private function sheet(array $rows): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';

        foreach ($rows as $rowIndex => $row) {
            $xml .= '<row r="'.($rowIndex + 1).'">';

            foreach ($row as $columnIndex => $value) {
                $cell = $this->columnName($columnIndex + 1).($rowIndex + 1);
                $xml .= '<c r="'.$cell.'" t="inlineStr"><is><t>'.$this->escape((string) $value).'</t></is></c>';
            }

            $xml .= '</row>';
        }

        return $xml.'</sheetData></worksheet>';
    }

    private function columnName(int $index): string
    {
        $name = '';

        while ($index > 0) {
            $index--;
            $name = chr(65 + ($index % 26)).$name;
            $index = intdiv($index, 26);
        }

        return $name;
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function contentTypes(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'</Types>';
    }

    private function rels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private function workbook(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="ISO27001" sheetId="1" r:id="rId1"/></sheets></workbook>';
    }

    private function workbookRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'</Relationships>';
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function cell(array $row, string $key): string
    {
        if ($key === 'category_hy') {
            return Locale::pick($row['category'] ?? '', $row['category_hy'] ?? '');
        }

        if ($key === 'status') {
            return $this->statusLabel((string) ($row['status'] ?? ''));
        }

        return (string) ($row[$key] ?? '');
    }

    private function statusLabel(string $status): string
    {
        $translated = __('ui.status.'.$status);

        return $translated === 'ui.status.'.$status ? $status : $translated;
    }
}
