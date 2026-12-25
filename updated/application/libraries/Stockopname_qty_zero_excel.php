<?php
defined('BASEPATH') or exit('No direct script access allowed');

// Minimal XLSX writer: all cells are inline strings to preserve codes and prevent formulas.
class Stockopname_qty_zero_excel
{
    public function create(array $headers, array $rows)
    {
        $path = tempnam(sys_get_temp_dir(), 'opname_xlsx_');
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) { unlink($path); throw new RuntimeException('Gagal membuat Excel.'); }
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Master Opname Qty 0" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
        $xml = '<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
        array_unshift($rows, array_combine($headers, $headers));
        foreach ($rows as $index => $row) {
            $number = $index + 1; $xml .= '<row r="'.$number.'">';
            foreach ($headers as $column => $key) {
                $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string)$row[$key]);
                $xml .= '<c r="'.chr(65+$column).$number.'" t="inlineStr"><is><t xml:space="preserve">'.htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</t></is></c>';
            }
            $xml .= '</row>';
        }
        $xml .= '</sheetData><autoFilter ref="A1:G'.count($rows).'"/></worksheet>';
        $zip->addFromString('xl/worksheets/sheet1.xml', $xml);
        if (!$zip->close()) { unlink($path); throw new RuntimeException('Gagal menyimpan Excel.'); }
        return $path;
    }
}
