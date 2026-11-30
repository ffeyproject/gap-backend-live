<?php

namespace backend\components;

use ZipArchive;

/**
 * Lightweight native .xlsx exporter supporting multiple worksheets,
 * explicit text/number types, borders, alignment, and column widths.
 */
class SimpleXlsxExporter
{
    /**
     * Generate a multi-sheet .xlsx file and send it to the browser, or return temp file path.
     *
     * @param array $sheets Array of ['title' => string, 'headers' => string[], 'rows' => array[], 'colStyles' => int[], 'colWidths' => float[]]
     *                      colStyles indices: 2=center text, 3=left text, 4=right decimal (#,##0.00)
     * @param string $filename Download filename (e.g. 'rekap-label-wo.xlsx')
     * @throws \RuntimeException
     */
    public static function download(array $sheets, $filename)
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'xlsx_');
        $zip = new ZipArchive();
        if ($zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Gagal membuat file Excel (.xlsx).');
        }

        $sheetCount = count($sheets);

        $zip->addFromString('[Content_Types].xml', self::buildContentTypes($sheetCount));
        $zip->addFromString('_rels/.rels', self::buildRootRels());
        $zip->addFromString('xl/_rels/workbook.xml.rels', self::buildWorkbookRels($sheetCount));
        $zip->addFromString('xl/styles.xml', self::buildStyles());
        $zip->addFromString('xl/workbook.xml', self::buildWorkbook($sheets));

        foreach (array_values($sheets) as $idx => $sheet) {
            $sheetXml = self::buildSheet(
                $sheet['headers'],
                $sheet['rows'],
                $sheet['colStyles'] ?? [],
                $sheet['colWidths'] ?? []
            );
            $zip->addFromString('xl/worksheets/sheet' . ($idx + 1) . '.xml', $sheetXml);
        }

        $zip->close();

        if (ob_get_length()) {
            ob_end_clean();
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . basename($filename) . '"');
        header('Content-Length: ' . filesize($tmpFile));
        header('Cache-Control: max-age=0');

        readfile($tmpFile);
        @unlink($tmpFile);
        exit;
    }

    private static function esc($val)
    {
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', (string)$val);
        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private static function colLetter($index)
    {
        $letter = '';
        while ($index >= 0) {
            $letter = chr(65 + ($index % 26)) . $letter;
            $index = intdiv($index, 26) - 1;
        }
        return $letter;
    }

    private static function sanitizeSheetTitle($title, $fallbackIdx)
    {
        $clean = str_replace(['\\', '/', '?', '*', ':', '[', ']'], '-', (string)$title);
        $clean = trim($clean);
        if ($clean === '') {
            $clean = 'Sheet' . ($fallbackIdx + 1);
        }
        return mb_substr($clean, 0, 31, 'UTF-8');
    }

    private static function buildContentTypes($sheetCount)
    {
        $overrides = '';
        for ($i = 1; $i <= $sheetCount; $i++) {
            $overrides .= '<Override PartName="/xl/worksheets/sheet' . $i . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . $overrides
            . '</Types>';
    }

    private static function buildRootRels()
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private static function buildWorkbookRels($sheetCount)
    {
        $rels = '';
        for ($i = 1; $i <= $sheetCount; $i++) {
            $rels .= '<Relationship Id="rId' . $i . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $i . '.xml"/>';
        }
        $styleId = $sheetCount + 1;
        $rels .= '<Relationship Id="rId' . $styleId . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . $rels
            . '</Relationships>';
    }

    private static function buildWorkbook(array $sheets)
    {
        $sheetTags = '';
        $usedNames = [];
        foreach (array_values($sheets) as $idx => $sheet) {
            $name = self::sanitizeSheetTitle($sheet['title'] ?? '', $idx);
            if (isset($usedNames[$name])) {
                $name = mb_substr($name, 0, 28, 'UTF-8') . '-' . ($idx + 1);
            }
            $usedNames[$name] = true;
            $sheetTags .= '<sheet name="' . self::esc($name) . '" sheetId="' . ($idx + 1) . '" r:id="rId' . ($idx + 1) . '"/>';
        }
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>' . $sheetTags . '</sheets>'
            . '</workbook>';
    }

    private static function buildStyles()
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0.00"/></numFmts>'
            . '<fonts count="2">'
            .   '<font><sz val="11"/><name val="Calibri"/></font>'
            .   '<font><b/><sz val="11"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="3">'
            .   '<fill><patternFill patternType="none"/></fill>'
            .   '<fill><patternFill patternType="gray125"/></fill>'
            .   '<fill><patternFill patternType="solid"><fgColor rgb="FFE9EEF5"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            .   '<border><left/><right/><top/><bottom/><diagonal/></border>'
            .   '<border><left style="thin"><color auto="1"/></left><right style="thin"><color auto="1"/></right><top style="thin"><color auto="1"/></top><bottom style="thin"><color auto="1"/></bottom><diagonal/></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="5">'
            .   '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .   '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .   '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .   '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            .   '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>';
    }

    private static function buildSheet(array $headers, array $rows, array $colStyles, array $colWidths)
    {
        $colsXml = '';
        if (!empty($colWidths)) {
            $colsXml = '<cols>';
            foreach ($colWidths as $cIdx => $w) {
                $colNum = $cIdx + 1;
                $colsXml .= '<col min="' . $colNum . '" max="' . $colNum . '" width="' . $w . '" customWidth="1"/>';
            }
            $colsXml .= '</cols>';
        }

        $rowsXml = '<row r="1" ht="24" customHeight="1">';
        foreach ($headers as $cIdx => $header) {
            $ref = self::colLetter($cIdx) . '1';
            $rowsXml .= '<c r="' . $ref . '" s="1" t="inlineStr"><is><t>' . self::esc($header) . '</t></is></c>';
        }
        $rowsXml .= '</row>';

        $rowNum = 2;
        foreach ($rows as $row) {
            $rowsXml .= '<row r="' . $rowNum . '" ht="20" customHeight="1">';
            foreach (array_values($row) as $cIdx => $val) {
                $ref = self::colLetter($cIdx) . $rowNum;
                $style = $colStyles[$cIdx] ?? 3;
                if ($style === 4 && is_numeric($val)) {
                    $rowsXml .= '<c r="' . $ref . '" s="4" t="n"><v>' . (float)$val . '</v></c>';
                } else {
                    $rowsXml .= '<c r="' . $ref . '" s="' . $style . '" t="inlineStr"><is><t>' . self::esc($val) . '</t></is></c>';
                }
            }
            $rowsXml .= '</row>';
            $rowNum++;
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . $colsXml
            . '<sheetData>' . $rowsXml . '</sheetData>'
            . '</worksheet>';
    }
}
