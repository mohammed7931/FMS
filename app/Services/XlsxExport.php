<?php
namespace App\Services;
/** Small dependency-free XLSX writer; strings are inline text, never formulas. */
final class XlsxExport {
    public function make(array $sheets): string {
        $files=[];$overrides='';$rels='';$tabs='';$i=0;
        foreach($sheets as $name=>$rows){++$i;$path="xl/worksheets/sheet$i.xml";$overrides.='<Override PartName="/'.$path.'" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';$rels.='<Relationship Id="rId'.$i.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$i.'.xml"/>';$tabs.='<sheet name="'.$this->xml($name).'" sheetId="'.$i.'" r:id="rId'.$i.'"/>';$body='';foreach($rows as $row){$body.='<row>';foreach($row as $value){$body.=is_int($value)||is_float($value)?'<c><v>'.$value.'</v></c>':'<c t="inlineStr"><is><t xml:space="preserve">'.$this->xml((string)$value).'</t></is></c>';}$body.='</row>';}$files[$path]='<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetViews><sheetView workbookViewId="0" rightToLeft="1"/></sheetViews><sheetData>'.$body.'</sheetData></worksheet>';}
        $files['[Content_Types].xml']='<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'.$overrides.'</Types>';
        $files['_rels/.rels']='<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>';
        $files['xl/workbook.xml']='<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><bookViews><workbookView/></bookViews><sheets>'.$tabs.'</sheets></workbook>';
        $files['xl/_rels/workbook.xml.rels']='<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'.$rels.'</Relationships>';
        $zip='';$central='';foreach($files as $name=>$data){$offset=strlen($zip);$size=strlen($data);$crc=crc32($data);$len=strlen($name);$zip.=pack('VvvvvvVVVvv',0x04034b50,20,0,0,0,33,$crc,$size,$size,$len,0).$name.$data;$central.=pack('VvvvvvvVVVvvvvvVV',0x02014b50,20,20,0,0,0,33,$crc,$size,$size,$len,0,0,0,0,0,$offset).$name;}
        return $zip.$central.pack('VvvvvVVv',0x06054b50,0,0,count($files),count($files),strlen($central),strlen($zip),0);
    }
    private function xml(string $s):string {return htmlspecialchars(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/','',$s)??'',ENT_XML1|ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
}
