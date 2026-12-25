<?php

namespace App\Support;

use App\Models\Iso27001RegisterRecord;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class Iso27001RegisterExporter
{
    /**
     * @param  Collection<int, Iso27001RegisterRecord>  $records
     */
    public function excel(Collection $records, string $filename): StreamedResponse
    {
        $rows = [$this->headerRow()];

        foreach ($records as $record) {
            $rows[] = $this->recordRow($record);
        }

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

    public function pdf(Iso27001RegisterRecord $record, string $filename): StreamedResponse
    {
        $pdf = $this->buildPdf($this->pdfLines($record));

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf;
        }, $filename, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    /**
     * @return list<string>
     */
    private function headerRow(): array
    {
        return [
            __('ui.export.id'),
            __('ui.export.date'),
            __('ui.export.standard'),
            __('ui.export.template'),
            __('ui.export.status'),
            __('ui.export.responsible'),
            __('ui.export.revision'),
            __('ui.export.data'),
        ];
    }

    /**
     * @return list<string>
     */
    private function recordRow(Iso27001RegisterRecord $record): array
    {
        return [
            (string) $record->id,
            optional($record->record_date)?->toDateString() ?? '',
            'ISO/IEC 27001',
            RegisterTemplateLocalizer::name('iso27001', $record->template?->code, $record->template?->name, $record->template?->name_hy),
            $this->statusLabel($record->status->value),
            $record->responsibleUser?->name ?? '',
            (string) $record->current_revision,
            json_encode($record->data, JSON_UNESCAPED_UNICODE) ?: '',
        ];
    }

    /**
     * @return list<string>
     */
    private function pdfLines(Iso27001RegisterRecord $record): array
    {
        $localized = app(Iso27001RegisterLocalizer::class);
        $lines = [
            'ISO/IEC 27001 '.__('ui.export.record'),
            RegisterTemplateLocalizer::name('iso27001', $record->template?->code, $record->template?->name, $record->template?->name_hy),
            __('ui.export.organization_record', ['id' => $record->id]),
            __('ui.export.date').': '.(optional($record->record_date)?->toDateString() ?? ''),
            __('ui.export.status').': '.$this->statusLabel($record->status->value),
            __('ui.export.responsible').': '.($record->responsibleUser?->name ?? ''),
            __('ui.export.template_version').': '.($record->templateVersion?->version_number ?? ''),
            __('ui.export.revision').': '.$record->current_revision,
            __('ui.common.not_signature'),
            '',
        ];

        foreach (app(Iso27001RegisterSchema::class)->fields($record->schema_snapshot ?? []) as $field) {
            $value = $record->data[$field['key']] ?? null;
            $lines[] = $localized->fieldLabel($field).': '.$this->stringify($value);
        }

        return $lines;
    }

    private function stringify(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        if (is_array($value)) {
            if (array_key_exists('value', $value)) {
                return trim(($value['value'] ?? '').' '.($value['unit'] ?? ''));
            }

            if (array_key_exists('original_filename', $value)) {
                return (string) $value['original_filename'];
            }

            return implode(', ', array_map(fn ($item) => (string) $item, $value));
        }

        return (string) $value;
    }

    /**
     * @param  list<string>  $lines
     */
    private function buildPdf(array $lines): string
    {
        $image = $this->renderPage($lines);
        $jpeg = $this->pngToJpeg($image);
        imagedestroy($image);

        $width = 595;
        $height = 842;
        $objects = [];
        $objects[] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[] = '<< /Type /Pages /Kids [3 0 R] /Count 1 >>';
        $objects[] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '.$width.' '.$height.'] /Contents 4 0 R /Resources << /XObject << /Im0 5 0 R >> >> >>';
        $content = "q {$width} 0 0 {$height} 0 0 cm /Im0 Do Q";
        $objects[] = '<< /Length '.strlen($content)." >>\nstream\n{$content}\nendstream";
        $objects[] = '<< /Type /XObject /Subtype /Image /Width 1240 /Height 1754 /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length '.strlen($jpeg)." >>\nstream\n{$jpeg}\nendstream";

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
            foreach ($this->wrap($line, $font, 18, 1100) as $wrapped) {
                imagettftext($image, 18, 0, 60, $y, $black, $font, $wrapped);
                $y += 32;

                if ($y > 1680) {
                    break 2;
                }
            }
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
                $xml .= '<c r="'.$cell.'" t="inlineStr"><is><t>'.$this->escape($value).'</t></is></c>';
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

    private function statusLabel(string $status): string
    {
        $translated = __('ui.status.'.$status);

        return $translated === 'ui.status.'.$status ? $status : $translated;
    }
}
