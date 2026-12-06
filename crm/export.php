<?php
declare(strict_types=1);
if(!is_file(__DIR__.'/vendor/autoload.php')){http_response_code(503);exit('Spreadsheet package missing. Run composer install.');}
require_once __DIR__.'/vendor/autoload.php';
$rows=$pdo->query('SELECT l.*,n.name niche FROM leads l JOIN niches n ON n.id=l.niche_id ORDER BY n.name,l.id')->fetchAll();
$groups=[];foreach($rows as $r)$groups[$r['niche']][]=$r;
$book=new PhpOffice\PhpSpreadsheet\Spreadsheet();$book->removeSheetByIndex(0);
$defaults=['Business Name','Niche','City','Website','Google Maps','Email','Phone','Reviews','Rating','Main Keyword','Google Position','SEO Problem','Lead Score','Contacted','Follow-up','Reply','Audit','Status','Notes'];
foreach($groups as $name=>$items){
 $sheet=$book->createSheet();$safe=substr(preg_replace('/[\\\\\/\?\*\[\]:]/',' ',$name),0,31);$sheet->setTitle($safe?:'Leads');
 $headers=[];foreach($items as $item){$original=json_decode($item['original_data']??'{}',true);if(is_array($original))foreach(array_keys($original) as $key)if(!in_array($key,$headers,true))$headers[]=$key;}
 if(!$headers)$headers=$defaults;
 foreach(['Status','Contacted','Follow-up','Reply','Notes'] as $extra){$found=false;foreach($headers as $h){if(strtolower(trim($h))===strtolower($extra)){$found=true;break;}}if(!$found)$headers[]=$extra;}
 $sheet->fromArray($headers,null,'A1');
 foreach($items as $ri=>$item){$orig=json_decode($item['original_data']??'{}',true);if(!is_array($orig))$orig=[];$norm=[];foreach($orig as $k=>$v)$norm[strtolower(trim((string)$k))]=$v;
  $values=[];foreach($headers as $head){$key=strtolower(trim($head));$value=$norm[$key]??'';
   if(in_array($key,['business name','business','company','name'],true))$value=$item['business_name'];
   elseif(in_array($key,['niche','industry'],true))$value=$item['niche'];
   elseif(in_array($key,['website','website url','url'],true))$value=$item['website'];
   elseif(in_array($key,['email','email address'],true))$value=$item['email'];
   elseif(in_array($key,['phone','telephone'],true))$value=$item['phone'];
   elseif(in_array($key,['city','town'],true))$value=$item['city'];
   elseif($key==='status')$value=$item['pipeline_status'];
   elseif($key==='contacted')$value=$item['last_contacted_at'];
   elseif($key==='follow-up'||$key==='follow up')$value=$item['next_followup_at'];
   elseif($key==='reply')$value=$item['reply_notes']?:$item['replied_at'];
   elseif($key==='notes')$value=$item['reply_notes'];
   $values[]=$value;
  }
  $sheet->fromArray($values,null,'A'.($ri+2));
 }
 $sheet->freezePane('A2');$sheet->getStyle('1:1')->getFont()->setBold(true);$sheet->setAutoFilter($sheet->calculateWorksheetDimension());
}
if(!$groups){$sheet=$book->createSheet();$sheet->setTitle('Leads');$sheet->fromArray($defaults,null,'A1');}
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="grabuild-leads-updated.xlsx"');
(new PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save('php://output');
exit;
