<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
class PublicServiceController extends Controller {
 private function enabled():void{abort_unless(config('ultimate.public_intake'),404);}
 public function index(){ $this->enabled();$villages=DB::table('villages')->orderBy('name')->get(['id','name','code']);return view('ultimate.public',compact('villages')); }
 public function submit(Request $r){$this->enabled();$v=$r->validate(['village_id'=>'required|exists:villages,id','category'=>'required|in:ketertiban,ketenteraman,linmas,lainnya','description'=>'required|string|min:10|max:1000']);$token=Str::random(48);DB::table('silisda_public_reports')->insert(['village_id'=>$v['village_id'],'category'=>$v['category'],'description'=>Crypt::encryptString($v['description']),'tracking_hash'=>hash('sha256',$token),'status'=>'pending','created_at'=>now(),'updated_at'=>now()]);return view('ultimate.receipt',compact('token'));}
 public function track(Request $r){$this->enabled();$v=$r->validate(['token'=>'required|alpha_num|size:48']);$status=DB::table('silisda_public_reports')->where('tracking_hash',hash('sha256',$v['token']))->value('status');return view('ultimate.receipt',compact('status'));}
 public function queue(){ $items=DB::table('silisda_public_reports')->where('status','pending')->orderByDesc('id')->paginate(30);foreach($items as $a)$a->description=Crypt::decryptString($a->description);return view('ultimate.queue',compact('items'));}
 public function review(Request $r,int $id){$v=$r->validate(['decision'=>'required|in:accepted,rejected','summary'=>'required_if:decision,accepted|nullable|string|max:1000']);DB::transaction(function()use($v,$id){$a=DB::table('silisda_public_reports')->where('id',$id)->lockForUpdate()->first()??abort(404);abort_unless($a->status==='pending',409);$record=null;if($v['decision']==='accepted')$record=DB::table('silisda_records')->insertGetId(['village_id'=>$a->village_id,'module'=>'aduan','title'=>'Aduan publik #'.$id,'record_date'=>substr($a->created_at,0,10),'details'=>json_encode(['jenis'=>$a->category,'uraian'=>$v['summary'],'verifikasi'=>'menunggu'],JSON_THROW_ON_ERROR),'created_at'=>now(),'updated_at'=>now()]);DB::table('silisda_public_reports')->where('id',$id)->update(['status'=>$v['decision'],'record_id'=>$record,'updated_at'=>now()]);DB::table('silisda_audit')->insert(['user_id'=>auth()->id(),'action'=>'moderated','resource'=>'public_report','resource_id'=>$id,'created_at'=>now()]);});return back()->with('ok','Aduan dimoderasi; diterima bukan berarti terverifikasi atau selesai.');}
}
