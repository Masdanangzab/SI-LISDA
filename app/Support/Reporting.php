<?php
namespace App\Support;
final class Reporting {
 public const LIMIT=10000;
 public static function memberRow(object $r):array {return [(string)$r->name,(string)$r->district_name,(string)$r->village_name,(string)($r->position??''),$r->active?'Aktif':'Nonaktif'];}
 public static function writeXlsx(array $headers, iterable $rows, string $path):void {
  $book=new \PhpOffice\PhpSpreadsheet\Spreadsheet();
  try {
   $sheet=$book->getActiveSheet();$sheet->setTitle('Anggota Satlinmas');
   $n=0;foreach((function()use($headers,$rows){yield $headers;yield from $rows;})() as $row){
    if(++$n>self::LIMIT+1)throw new \LengthException('Batas ekspor terlampaui.');
    foreach(array_values($row) as $i=>$value){$sheet->setCellValueExplicit([$i+1,$n],(string)$value,\PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);}
   }
   $sheet->freezePane('A2');$sheet->getStyle('A1:E1')->getFont()->setBold(true);$sheet->setAutoFilter('A1:E'.$n);
   foreach(['A'=>36,'B'=>25,'C'=>28,'D'=>25,'E'=>16] as $col=>$width)$sheet->getColumnDimension($col)->setWidth($width);
   (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save($path);
  } finally {$book->disconnectWorksheets();}
 }
}
