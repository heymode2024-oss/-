<?php
if (!defined('ABSPATH')) { exit; }

final class HM_Inventory_Exporter {
    public function export_csv($filename, array $rows) {
        HM_Inventory_Utils::csv_headers($filename);
        $out = fopen('php://output', 'w');
        if (empty($rows)) {
            fputcsv($out, ['No data']);
            fclose($out);
            exit;
        }
        fputcsv($out, array_keys(reset($rows)));
        foreach ($rows as $row) {
            fputcsv($out, $row);
        }
        fclose($out);
        exit;
    }

    public function export_xlsx($filename, array $rows, $sheet_name = 'Sheet1') {
        if (!class_exists('ZipArchive')) {
            $this->export_csv(preg_replace('/\.xlsx$/', '.csv', $filename), $rows);
        }
        $tmp = wp_tempnam($filename);
        $zip = new ZipArchive();
        $zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        $headers = !empty($rows) ? array_keys(reset($rows)) : ['No data'];
        $sheetXml = $this->sheet_xml($headers, $rows, $sheet_name);
        $zip->addFromString('[Content_Types].xml', $this->content_types_xml());
        $zip->addFromString('_rels/.rels', $this->rels_xml());
        $zip->addFromString('xl/workbook.xml', $this->workbook_xml($sheet_name));
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbook_rels_xml());
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();

        nocache_headers();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename=' . $filename);
        readfile($tmp);
        @unlink($tmp);
        exit;
    }

    private function xml_escape($value) {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private function col_letter($index) {
        $letter = '';
        while ($index >= 0) {
            $letter = chr(($index % 26) + 65) . $letter;
            $index = intdiv($index, 26) - 1;
        }
        return $letter;
    }

    private function sheet_xml($headers, $rows, $sheet_name) {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $xml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
        $row_num = 1;
        $xml .= '<row r="1">';
        foreach ($headers as $i => $header) {
            $cell = $this->col_letter($i) . $row_num;
            $xml .= '<c r="' . $cell . '" t="inlineStr"><is><t>' . $this->xml_escape($header) . '</t></is></c>';
        }
        $xml .= '</row>';
        $row_num++;
        foreach ($rows as $row) {
            $xml .= '<row r="' . $row_num . '">';
            $i = 0;
            foreach ($headers as $header) {
                $cell = $this->col_letter($i) . $row_num;
                $value = $row[$header] ?? '';
                if (is_numeric($value)) {
                    $xml .= '<c r="' . $cell . '"><v>' . $this->xml_escape($value) . '</v></c>';
                } else {
                    $xml .= '<c r="' . $cell . '" t="inlineStr"><is><t>' . $this->xml_escape($value) . '</t></is></c>';
                }
                $i++;
            }
            $xml .= '</row>';
            $row_num++;
        }
        $xml .= '</sheetData></worksheet>';
        return $xml;
    }

    private function content_types_xml() {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
            <Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
                <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
                <Default Extension="xml" ContentType="application/xml"/>
                <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
                <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
            </Types>';
    }

    private function rels_xml() {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
        <Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
            <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
        </Relationships>';
    }

    private function workbook_xml($sheet_name) {
        $sheet_name = $this->xml_escape($sheet_name);
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
        <workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
            <sheets><sheet name="' . $sheet_name . '" sheetId="1" r:id="rId1"/></sheets>
        </workbook>';
    }

    private function workbook_rels_xml() {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
        <Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
            <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
        </Relationships>';
    }
}
