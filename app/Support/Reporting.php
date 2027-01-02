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
 public static function writeSheet(array $headers, array $rows, string $path, string $name, string $caption, bool $kop=false):void {self::writeBook([['name'=>$name,'caption'=>$caption,'head'=>$headers,'rows'=>$rows]],$path,$kop);}
 /** @param list<array{name:string,caption:string,head:array,rows:array}> $sheets */
 public static function writeBook(array $sheets, string $path, bool $kop=false):void {
  $top=$kop?8:1;$first=$top+2;
  $book=new \PhpOffice\PhpSpreadsheet\Spreadsheet();
  try {
   foreach($sheets as $no=>['name'=>$name,'caption'=>$caption,'head'=>$headers,'rows'=>$rows]){
   $sheet=$no?$book->createSheet():$book->getActiveSheet();$sheet->setTitle($name);$sheet->setCellValueExplicit([1,$top],$caption,\PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);$sheet->getStyle('A'.$top)->getFont()->setBold(true);
   foreach(array_merge([$headers],$rows) as $n=>$row)foreach(array_values($row) as $i=>$value)$sheet->setCellValueExplicit([$i+1,$n+$first],$value,is_int($value)||is_float($value)?\PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_NUMERIC:\PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
   $last=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($headers));$sheet->getStyle('A'.$first.':'.$last.$first)->getFont()->setBold(true);$sheet->freezePane('A'.($first+1));$sheet->setAutoFilter('A'.$first.':'.$last.(count($rows)+$first));
   for($i=1;$i<=count($headers);$i++)$sheet->getColumnDimensionByColumn($i)->setWidth($i<=3?26:16);
   if($kop)self::kop($sheet,count($headers));
   }
   $book->setActiveSheetIndex(0);
   (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save($path);
  } finally {$book->disconnectWorksheets();}
 }
 /** Kop surat resmi (config silisda.kop) pada baris 1 sampai 6, garis di bawahnya, lalu judul pada baris 8. */
 private static function kop(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, int $columns):void {
  $kop=config('silisda.kop');
  $col=fn(int $n)=>\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($n);
  // Teks dipusatkan pada lima sampai enam kolom pertama agar tidak menjauh dari lambang pada tabel yang lebar.
  for($i=$columns+1;$i<=5;$i++)$sheet->getColumnDimensionByColumn($i)->setWidth(16);
  $end=$col(max(5,min(6,$columns)));
  $logo=new \PhpOffice\PhpSpreadsheet\Worksheet\Drawing();$logo->setName('Lambang Kabupaten Tanah Bumbu')->setPath(resource_path('brand/kop-lambang.png'))->setCoordinates('A1')->setOffsetX(6)->setOffsetY(2)->setResizeProportional(false)->setWidth(83)->setHeight(97);$logo->setWorksheet($sheet);
  $kontak=new \PhpOffice\PhpSpreadsheet\RichText\RichText();
  foreach([['Laman : ',false],[$kop['laman'],true],[' Email : ',false],[$kop['email'],true]] as [$text,$link]){$font=$kontak->createTextRun($text)->getFont();$font->setName('Arial')->setSize(10);if($link)$font->setUnderline(true)->getColor()->setRGB('2E74B5');}
  foreach([[$kop['pemkab'],14,false,18],[$kop['instansi'][0],18,true,23],[$kop['instansi'][1],18,true,23],[$kop['alamat'][0],10,false,13],[$kop['alamat'][1],10,false,13],[$kontak,10,false,16]] as $i=>[$text,$size,$bold,$height]){
   $row=$i+1;$sheet->setCellValue('A'.$row,$text);$sheet->mergeCells("A$row:$end$row");$sheet->getRowDimension($row)->setRowHeight($height);
   $style=$sheet->getStyle("A$row");$style->getFont()->setName('Arial')->setSize($size)->setBold($bold);$style->getAlignment()->setHorizontal('center')->setVertical('center');
  }
  $sheet->getStyle('A6:'.$col(max(5,$columns)).'6')->getBorders()->getBottom()->setBorderStyle('medium');$sheet->getRowDimension(7)->setRowHeight(8);
  $sheet->getPageSetup()->setOrientation('landscape')->setPaperSize(9)->setFitToWidth(1)->setFitToHeight(0);
 }
}
