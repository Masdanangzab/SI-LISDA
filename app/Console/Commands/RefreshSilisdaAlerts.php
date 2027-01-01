<?php
namespace App\Console\Commands;
use App\Support\DataQuality;
use App\Support\ReleaseRules;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
class RefreshSilisdaAlerts extends Command {
 protected $signature='silisda:refresh-alerts';protected $description='Hitung snapshot peringatan administratif dari data faktual.';
 public function handle():int { $today=now('Asia/Makassar')->toDateString();$start=now('Asia/Makassar')->startOfMonth()->toDateString();$total=0;
 DB::transaction(function()use($today,$start,&$total){foreach(DB::table('villages')->orderBy('id')->cursor() as $v){$a=0;$p=0;$d=0;$m=0;foreach(DB::table('silisda_records')->where('village_id',$v->id)->whereNull('archived_at')->whereIn('module',['kegiatan','aduan','poskamling'])->cursor() as $r){$data=json_decode($r->details,true)??[];if($r->module==='kegiatan'&&$r->record_date>=$start&&$r->record_date<=$today)$a++;if($r->module==='aduan'&&($data['verifikasi']??null)==='menunggu')$p++;if($r->module==='poskamling'&&in_array($data['kondisi']??null,['rusak_ringan','rusak_berat'],true))$d++;}foreach(DB::table('members')->where('village_id',$v->id)->where('active',true)->cursor() as $member)if(DataQuality::memberFlags($member))$m++;$alerts=ReleaseRules::alerts($a,$p,$d,$m);DB::table('silisda_alerts')->where('village_id',$v->id)->where('snapshot_date',$today)->delete();foreach($alerts as $kind=>$quantity){DB::table('silisda_alerts')->insert(['village_id'=>$v->id,'snapshot_date'=>$today,'kind'=>$kind,'quantity'=>$quantity,'created_at'=>now(),'updated_at'=>now()]);$total++;}}});$this->info("Snapshot $today: $total peringatan administratif.");return self::SUCCESS; }
}
