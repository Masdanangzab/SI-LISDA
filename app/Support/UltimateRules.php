<?php
namespace App\Support;
final class UltimateRules {
 // Kandidat saja, tidak otomatis memenuhi indikator IPM.
 public static function candidates(string $module,array $d):array {
  return match($module){
   'kegiatan'=>match($d['jenis']??''){'pemetaan'=>['A1'],'deteksi_dini'=>['A2'],'cegah_dini'=>['A3'],'patroli','ronda_malam','siskamling','pengamanan_masyarakat','pengamanan_fasum'=>['A4'],'pembinaan'=>['A5'],'kearifan_lokal'=>['A7'],'unggulan'=>['A8'],default=>[]},
   'kebijakan'=>match($d['jenis']??''){'sk_pembentukan'=>['B1'],'sk_pengukuhan'=>['B2'],'rpjmd'=>['B3','D3'],'pedoman'=>['B4'],'sosialisasi'=>['B5'],'instrumen_monitoring'=>['B6'],'monitoring'=>['B7'],'instrumen_evaluasi'=>['B8'],'evaluasi'=>['B9'],'pembahasan'=>['B10'],default=>[]},
   'kapasitas'=>match($d['jenis']??''){'pelatihan','bimtek','pembinaan_fisik','kesamaptaan','simulasi_bencana','pertolongan_pertama','kedisiplinan','pembinaan_linmas'=>['C1'],'penghargaan_prestasi'=>['C2'],'penghargaan_pengabdian'=>['C3'],'program_unggulan'=>['C4'],default=>[]},
   'sarpras'=>in_array($d['sumber']??'',['bantuan','hibah'],true)?['E1','E2']:['E1'],
   'anggaran'=>['D4'], default=>[]};
 }
 public static function validTransition(string $from,string $to):bool{return in_array($to,match($from){'draft'=>['issued','cancelled'],'issued'=>['closed','cancelled'],default=>[]},true);}
 public static function canReview(int $creator,int $reviewer,string $status):bool{return $creator!==$reviewer&&$status==='pending';}
 public static function ratio(int $n,int $d):?float{return $d>0?round($n/$d*100,2):null;}
 public static function reduction(float $baseline,float $after):?float{return $baseline>0?round(($baseline-$after)/$baseline*100,2):null;}
 public static function metrics():array{return ['minutes_rekap'=>['Waktu rekapitulasi','menit',0,1000000],'paper_sheets'=>['Pemakaian kertas','lembar',0,100000000],'satisfaction'=>['Kepuasan pengguna','persen',0,100]];}
}
