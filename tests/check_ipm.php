<?php
require __DIR__.'/../app/Support/Ipm.php';
use App\Support\Ipm;
$i=require __DIR__.'/../config/ipm.php';
function check($cond,$msg){if(!$cond){fwrite(STDERR,"FAIL: $msg\n");exit(1);}echo "PASS: $msg\n";}
$all=Ipm::indicators($i); $codes=array_keys($all);
check(count($all)===28,'28 indikator unik');
check(count($i['kelompok'])===5,'5 subdimensi');
check(array_sum(array_column($i['kelompok'],'bobot'))===1000,'Bobot subdimensi 1,000');
check(array_map(fn($g)=>array_sum(array_column($g['indikator'],0)),$i['kelompok'])===['A'=>1001,'B'=>1000,'C'=>1000,'D'=>1001,'E'=>1000],'Bobot internal asli dipertahankan');
check(count(Ipm::missing($i,[],[]))===28,'Draf kosong ditolak');
$yes=array_fill_keys($codes,'ada');$no=array_fill_keys($codes,'tidak_ada');$files=array_fill_keys($codes,1);
check(count(Ipm::missing($i,$yes,[]))===28,'Ada tanpa evidence ditolak');
check(Ipm::missing($i,$yes,$files)===[],'Ada dengan evidence memenuhi kelengkapan');
check(Ipm::missing($i,$no,[])===[],'Tidak ada tidak mensyaratkan evidence');
check(Ipm::readiness($i,$yes,$files)['score']===100.0,'Simulasi maksimum 100%');
check(Ipm::readiness($i,$yes,[])['score']===0.0,'Tanpa evidence kesiapan 0%');
check(Ipm::readiness($i,$no,$files)['score']===0.0,'Bukti lama pada jawaban tidak ada tidak dihitung');
$onlyC=array_filter($yes,fn($code)=>str_starts_with($code,'C'),ARRAY_FILTER_USE_KEY);
check(Ipm::readiness($i,$onlyC,$files)['score']===60.8,'Kontribusi kelompok C 60,8%');
check($i['formula_tervalidasi']===false,'Nilai resmi tidak diaktifkan');
$full=array_fill_keys($codes,4);
check(Ipm::estimate($i,$full,null)===null,'Tanpa k tidak ada perkiraan');
check(Ipm::estimate($i,array_slice($full,1),5)===null,'Nilai belum lengkap tidak dihitung');
check(Ipm::estimate($i,$full,5)===80.02,'Semua 4 dari 5 menghasilkan 80,02 sesuai bobot sumber');
check(Ipm::estimate($i,array_fill_keys($codes,5),5)===100.0,'Nilai penuh dibatasi 100');
$c=array_replace(array_fill_keys($codes,0),['C2'=>5]);
check(Ipm::estimate($i,$c,5)===16.17,'C2 penuh = 0,608 x 0,266');
check(array_map([Ipm::class,'category'],[29.99,30.0,60.0,60.01,80.0,80.01])===['Buruk','Cukup Baik','Cukup Baik','Baik','Baik','Sangat Baik'],'Batas kategori sesuai sumber');
