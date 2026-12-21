<?php

namespace App\Services;

class YatiraEquipmentWorkbook
{
    public function create(array $report): string
    {
        $path = tempnam(sys_get_temp_dir(), 'yatira-export-');
        if ($path === false) {
            throw new \RuntimeException('Unable to prepare export.');
        }
        unlink($path);
        $path .= '.zip';
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        try {
            $zip = new YatiraWorkbookArchive;
            $zip->addFromString('[Content_Types].xml', $xml.'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
            $zip->addFromString('_rels/.rels', $xml.'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
            $zip->addFromString('xl/workbook.xml', $xml.'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><bookViews><workbookView/></bookViews><sheets><sheet name="Yatira Report" sheetId="1" r:id="rId1"/></sheets></workbook>');
            $zip->addFromString('xl/_rels/workbook.xml.rels', $xml.'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
            $rows = [[$report['title']], [$report['subtitle']], [$report['period']], ['Generated: '.now()->format('Y-m-d H:i').' '.config('app.timezone')], ...$report['summary'], [], $report['headers'], ...$report['rows']];
            $header = 6 + count($report['summary']);
            $data = '';
            foreach ($rows as $i => $values) {
                $line = $i + 1;
                $data .= '<row r="'.$line.'">';
                foreach ($values as $j => $value) {
                    $column = '';
                    for ($n = $j + 1; $n > 0; $n = intdiv($n - 1, 26)) {
                        $column = chr(65 + ($n - 1) % 26).$column;
                    }
                    $data .= '<c r="'.$column.$line.'"'.(is_int($value) || is_float($value) ? '><v>'.$value.'</v>' : ' t="inlineStr"><is><t xml:space="preserve">'.$this->escape((string) $value).'</t></is>').'</c>';
                }
                $data .= '</row>';
            }
            $zip->addFromString('xl/worksheets/sheet1.xml', $xml.'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetViews><sheetView workbookViewId="0"><pane ySplit="'.$header.'" topLeftCell="A'.($header + 1).'" activePane="bottomLeft" state="frozen"/><selection pane="bottomLeft" activeCell="A'.($header + 1).'" sqref="A'.($header + 1).'"/></sheetView></sheetViews><cols><col min="1" max="'.count($report['headers']).'" width="25" customWidth="1"/></cols><sheetData>'.$data.'</sheetData><pageSetup orientation="landscape"/></worksheet>');
            $zip->save($path);

            return $path;
        } catch (\Throwable $e) {
            if (is_file($path)) {
                unlink($path);
            }
            throw $e;
        }
    }

    private function escape(string $value): string
    {
        return htmlspecialchars(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $value), ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
