<?php

namespace App\Services;

use RuntimeException;
use ZipArchive;

/**
 * A very small .xlsx writer. It exists so the export works on a fresh XAMPP
 * install with no extra Composer package: one zip, the minimum OOXML parts,
 * strings stored inline, numbers stored as numbers.
 */
class XlsxWriter
{
    /**
     * @param  array<string, array{headers: array<int, string>, rows: array<int, array<int, string|int|float|null>>}>  $sheets
     */
    public function build(array $sheets): string
    {
        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new ZipArchive();

        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Could not create the spreadsheet archive.');
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypes(count($sheets)));
        $zip->addFromString('_rels/.rels', $this->rootRels());
        $zip->addFromString('xl/workbook.xml', $this->workbook($sheets));
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRels(count($sheets)));
        $zip->addFromString('xl/styles.xml', $this->styles());

        $index = 1;
        foreach ($sheets as $sheet) {
            $zip->addFromString("xl/worksheets/sheet{$index}.xml", $this->sheet($sheet));
            $index++;
        }

        $zip->close();

        $binary = file_get_contents($path);
        @unlink($path);

        return $binary;
    }

    private function contentTypes(int $sheetCount): string
    {
        $overrides = '';
        for ($i = 1; $i <= $sheetCount; $i++) {
            $overrides .= '<Override PartName="/xl/worksheets/sheet'.$i.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .$overrides
            .'</Types>';
    }

    private function rootRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private function workbook(array $sheets): string
    {
        $entries = '';
        $index = 1;
        foreach (array_keys($sheets) as $name) {
            $safe = htmlspecialchars(mb_substr((string) $name, 0, 31), ENT_QUOTES | ENT_XML1);
            $entries .= '<sheet name="'.$safe.'" sheetId="'.$index.'" r:id="rId'.$index.'"/>';
            $index++;
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'.$entries.'</sheets></workbook>';
    }

    private function workbookRels(int $sheetCount): string
    {
        $rels = '';
        for ($i = 1; $i <= $sheetCount; $i++) {
            $rels .= '<Relationship Id="rId'.$i.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$i.'.xml"/>';
        }

        $rels .= '<Relationship Id="rId'.($sheetCount + 1).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'.$rels.'</Relationships>';
    }

    private function styles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
            .'<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
            .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/></cellXfs>'
            .'</styleSheet>';
    }

    private function sheet(array $sheet): string
    {
        $rows = '';
        $rowNumber = 1;

        $headerCells = '';
        foreach (array_values($sheet['headers']) as $column => $header) {
            $headerCells .= $this->cell($column + 1, $rowNumber, $header, true);
        }
        $rows .= '<row r="'.$rowNumber.'">'.$headerCells.'</row>';
        $rowNumber++;

        foreach ($sheet['rows'] as $row) {
            $cells = '';
            foreach (array_values($row) as $column => $value) {
                $cells .= $this->cell($column + 1, $rowNumber, $value, false);
            }
            $rows .= '<row r="'.$rowNumber.'">'.$cells.'</row>';
            $rowNumber++;
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetData>'.$rows.'</sheetData></worksheet>';
    }

    private function cell(int $column, int $row, mixed $value, bool $header): string
    {
        $reference = $this->columnName($column).$row;
        $style = $header ? ' s="1"' : '';

        if ($value === null || $value === '') {
            return '<c r="'.$reference.'"'.$style.'/>';
        }

        if (is_int($value) || is_float($value)) {
            return '<c r="'.$reference.'"'.$style.'><v>'.$value.'</v></c>';
        }

        $text = htmlspecialchars((string) $value, ENT_QUOTES | ENT_XML1);

        return '<c r="'.$reference.'"'.$style.'" t="inlineStr"><is><t xml:space="preserve">'.$text.'</t></is></c>';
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
}
