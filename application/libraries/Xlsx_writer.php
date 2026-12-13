<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Writes a one-sheet Excel workbook (.xlsx) from a grid of cells and sends
 * it as a download. Cells are ['v' => value, 's' => style, 'f' => formula|NULL];
 * formulas are kept, so the workbook stays editable and recalculates in Excel.
 */
class Xlsx_writer
{
    /** Style name => index into cellXfs in styles.xml (see styles()). */
    const STYLES = array(
        'text' => 0, 'bold' => 1, 'header' => 2, 'money' => 3, 'pct' => 4, 'qty' => 5, 'int' => 6,
        'input' => 7, 'total' => 8, 'label' => 9, 'total_pct' => 10, 'total_qty' => 11,
    );

    /**
     * @param array[] $rows   rows of cells (column index => cell or NULL)
     * @param int[]   $widths column widths
     */
    public function download($filename, $sheet_name, array $rows, array $widths)
    {
        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip  = new ZipArchive();
        $zip->open($path, ZipArchive::OVERWRITE);
        foreach ($this->parts($sheet_name, $rows, $widths) as $name => $xml) {
            $zip->addFromString($name, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n" . $xml);
        }
        $zip->close();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: no-store');
        readfile($path);
        unlink($path);
        exit;
    }

    private function parts($sheet_name, array $rows, array $widths)
    {
        $main = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $rels = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $type = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships/';

        return array(
            '[Content_Types].xml' => '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                . '<Default Extension="xml" ContentType="application/xml"/>'
                . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
                . '</Types>',
            '_rels/.rels' => '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="' . $type . 'officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/_rels/workbook.xml.rels' => '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="' . $type . 'worksheet" Target="worksheets/sheet1.xml"/>'
                . '<Relationship Id="rId2" Type="' . $type . 'styles" Target="styles.xml"/></Relationships>',
            'xl/workbook.xml' => '<workbook xmlns="' . $main . '" xmlns:r="' . $rels . '"><sheets>'
                . '<sheet name="' . $this->escape(substr($sheet_name, 0, 31)) . '" sheetId="1" r:id="rId1"/>'
                . '</sheets><calcPr calcId="0" fullCalcOnLoad="1"/></workbook>',
            'xl/styles.xml'           => $this->styles($main),
            'xl/worksheets/sheet1.xml' => $this->sheet($main, $rows, $widths),
        );
    }

    private function sheet($main, array $rows, array $widths)
    {
        $cols = '';
        foreach ($widths as $i => $width) {
            $cols .= sprintf('<col min="%d" max="%d" width="%s" customWidth="1"/>', $i + 1, $i + 1, $width);
        }

        $data = '';
        foreach ($rows as $r => $cells) {
            $data .= '<row r="' . ($r + 1) . '">';
            foreach ($cells as $c => $cell) {
                if ($cell !== NULL) {
                    $data .= $this->cell(chr(ord('A') + $c) . ($r + 1), $cell);
                }
            }
            $data .= '</row>';
        }

        return '<worksheet xmlns="' . $main . '"><cols>' . $cols . '</cols><sheetData>' . $data . '</sheetData>'
            . '<pageSetup orientation="landscape" fitToWidth="1" fitToHeight="0"/></worksheet>';
    }

    private function cell($ref, array $cell)
    {
        $style = isset(self::STYLES[$cell['s']]) ? self::STYLES[$cell['s']] : 0;
        $attrs = 'r="' . $ref . '" s="' . $style . '"';

        if ($cell['f'] !== NULL) {
            return '<c ' . $attrs . '><f>' . $this->escape($cell['f']) . '</f><v>' . (float) $cell['v'] . '</v></c>';
        }
        if (is_int($cell['v']) || is_float($cell['v'])) {
            return '<c ' . $attrs . '><v>' . $cell['v'] . '</v></c>';
        }
        return '<c ' . $attrs . ' t="inlineStr"><is><t>' . $this->escape((string) $cell['v']) . '</t></is></c>';
    }

    /**
     * Fonts: 0 normal, 1 bold, 2 bold white. Fills: 2 red header, 3 dark blue
     * label, 4 pink input (like the template). Number formats: 164 money,
     * 165 percent, 166 quantity, 3 whole number.
     */
    private function styles($main)
    {
        $xf = function ($num, $font, $fill, $wrap = FALSE) {
            return sprintf('<xf numFmtId="%d" fontId="%d" fillId="%d" borderId="%d" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"%s</xf>',
                $num, $font, $fill, $fill > 0 || $font > 0 ? 1 : 0,
                $wrap ? ' applyAlignment="1"><alignment wrapText="1" horizontal="center" vertical="center"/>' : '>');
        };
        $fill = function ($rgb) {
            return '<fill><patternFill patternType="solid"><fgColor rgb="' . $rgb . '"/><bgColor indexed="64"/></patternFill></fill>';
        };

        return '<styleSheet xmlns="' . $main . '">'
            . '<numFmts count="3"><numFmt numFmtId="164" formatCode="#,##0.00;-#,##0.00;&quot;-&quot;"/>'
            . '<numFmt numFmtId="165" formatCode="0.0%"/><numFmt numFmtId="166" formatCode="#,##0.##"/></numFmts>'
            . '<fonts count="3"><font><sz val="10"/><name val="Calibri"/></font><font><b/><sz val="10"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font></fonts>'
            . '<fills count="5"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            . $fill('FFE02127') . $fill('FF44546A') . $fill('FFFCE4D6') . '</fills>'
            . '<borders count="2"><border/><border><left style="thin"><color rgb="FFBFBFBF"/></left><right style="thin"><color rgb="FFBFBFBF"/></right>'
            . '<top style="thin"><color rgb="FFBFBFBF"/></top><bottom style="thin"><color rgb="FFBFBFBF"/></bottom></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="12">'
            . $xf(0, 0, 0) . $xf(0, 1, 0) . $xf(0, 2, 2, TRUE) . $xf(164, 0, 0) . $xf(165, 0, 0) . $xf(166, 0, 0) . $xf(3, 0, 0)
            . $xf(164, 0, 4) . $xf(164, 1, 0) . $xf(0, 2, 3) . $xf(165, 1, 0) . $xf(166, 1, 0)
            . '</cellXfs></styleSheet>';
    }

    private function escape($text)
    {
        return htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
