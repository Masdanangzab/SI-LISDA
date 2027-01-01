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
 /** Lembar rekap umum; angka disimpan sebagai angka dan teks selalu sebagai teks, sehingga rumus tidak pernah aktif. */
 public static function writeSheet(array $headers, array $rows, string $path, string $name, string $caption):void {self::writeBook([['name'=>$name,'caption'=>$caption,'head'=>$headers,'rows'=>$rows]],$path);}
 /** @param list<array{name:string,caption:string,head:array,rows:array}> $sheets */
 public static function writeBook(array $sheets, string $path):void {
  $book=new \PhpOffice\PhpSpreadsheet\Spreadsheet();
  try {
   foreach($sheets as $no=>['name'=>$name,'caption'=>$caption,'head'=>$headers,'rows'=>$rows]){
   $sheet=$no?$book->createSheet():$book->getActiveSheet();$sheet->setTitle($name);$sheet->setCellValueExplicit([1,1],$caption,\PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);$sheet->getStyle('A1')->getFont()->setBold(true);
   foreach(array_merge([$headers],$rows) as $n=>$row)foreach(array_values($row) as $i=>$value)$sheet->setCellValueExplicit([$i+1,$n+3],$value,is_int($value)||is_float($value)?\PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_NUMERIC:\PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
   $last=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($headers));$sheet->getStyle('A3:'.$last.'3')->getFont()->setBold(true);$sheet->freezePane('A4');$sheet->setAutoFilter('A3:'.$last.(count($rows)+3));
   for($i=1;$i<=count($headers);$i++)$sheet->getColumnDimensionByColumn($i)->setWidth($i<=3?26:16);
   }
   $book->setActiveSheetIndex(0);
   (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save($path);
  } finally {$book->disconnectWorksheets();}
 }
}
