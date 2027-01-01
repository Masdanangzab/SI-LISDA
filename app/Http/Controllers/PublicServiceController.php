<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
class PublicServiceController extends Controller {
 private function enabled():void{abort_unless(config('ultimate.public_intake'),404);}
 public function index(){ $this->enabled();$villages=DB::table('villages')->orderBy('name')->get(['id','name','code']);return view('ultimate.public',compact('villages')); }
 public function submit(Request $r){$this->enabled();
  $v=$r->validate(['village_id'=>'required|integer|exists:villages,id','category'=>'required|in:ketertiban,ketenteraman,linmas,lainnya','description'=>'required|string|min:10|max:1000','contact'=>'nullable|string|max:200','lat'=>'nullable|required_with:lon|numeric|between:-90,90','lon'=>'nullable|required_with:lat|numeric|between:-180,180','photo'=>'nullable|file|mimes:jpg,jpeg,png|max:5120','website'=>'prohibited']);
  $token=Str::random(48);$path=null;$photo=[];
  if($f=$r->file('photo')){if(!in_array(\App\Support\UploadGuard::extension($f->getRealPath()),['jpg','png'],true))throw \Illuminate\Validation\ValidationException::withMessages(['photo'=>'Foto tidak dapat dibaca.']);$path=$f->store('public-intake','local');$photo=['photo_path'=>$path,'photo_sha256'=>hash_file('sha256',$f->getRealPath()),'photo_bytes'=>$f->getSize()];}
  try{$ticket=DB::transaction(function()use($v,$token,$photo){$id=DB::table('silisda_public_reports')->insertGetId(['village_id'=>$v['village_id'],'category'=>$v['category'],'description'=>Crypt::encryptString($v['description']),'contact'=>isset($v['contact'])?Crypt::encryptString($v['contact']):null,'lat'=>$v['lat']??null,'lon'=>$v['lon']??null,'tracking_hash'=>hash('sha256',$token),'status'=>'pending','created_at'=>now(),'updated_at'=>now()]+$photo);$ticket=sprintf('ADU-%s-%06d',now()->format('Y'),$id);DB::table('silisda_public_reports')->where('id',$id)->update(['ticket'=>$ticket]);return $ticket;});}catch(\Throwable $e){if($path)\Illuminate\Support\Facades\Storage::disk('local')->delete($path);throw $e;}
  return view('ultimate.receipt',compact('token','ticket'));}
 public function track(Request $r){$this->enabled();$v=$r->validate(['token'=>'required|alpha_num|size:48']);$a=DB::table('silisda_public_reports')->leftJoin('silisda_records','silisda_records.id','=','record_id')->where('tracking_hash',hash('sha256',$v['token']))->first(['ticket','status','verify_status','handling_status']);return view('ultimate.receipt',['status'=>$a?->status,'a'=>$a]);}
 public function queue(){ $items=DB::table('silisda_public_reports')->join('villages','villages.id','=','village_id')->where('status','pending')->orderByDesc('silisda_public_reports.id')->paginate(30,['silisda_public_reports.*','villages.name as village_name']);foreach($items as $a)$a->description=Crypt::decryptString($a->description);return view('ultimate.queue',compact('items'));}
 public function review(Request $r,int $id,\App\Services\ReportService $service){$v=$r->validate(['decision'=>'required|in:accepted,rejected','summary'=>'required_if:decision,accepted|nullable|string|max:1000','priority'=>['nullable',\Illuminate\Validation\Rule::in(config('laporan.priorities'))]]);$disk=\Illuminate\Support\Facades\Storage::disk('local');
  $photo=DB::transaction(function()use($v,$id,$service,$disk){$a=DB::table('silisda_public_reports')->where('id',$id)->lockForUpdate()->first()??abort(404);abort_unless($a->status==='pending',409);$record=null;
   if($v['decision']==='accepted'){$files=$a->photo_path&&$disk->exists($a->photo_path)?[['path'=>$disk->path($a->photo_path),'name'=>'foto-aduan','meta'=>['source'=>'publik']]]:[];
    $record=$service->create('aduan',['village_id'=>$a->village_id,'title'=>'Aduan publik '.($a->ticket??'#'.$id),'record_date'=>substr($a->created_at,0,10),'occurred_at'=>$a->created_at,'lat'=>$a->lat,'lon'=>$a->lon,'loc_source'=>$a->lat!==null?'pelapor_publik':null,'priority'=>$v['priority']??'sedang','reporter'=>$a->contact,'source'=>'publik','category'=>'gangguan','details'=>['jenis'=>$a->category,'uraian'=>$v['summary']]],$files,false)['id'];}
   DB::table('silisda_public_reports')->where('id',$id)->update(['status'=>$v['decision'],'record_id'=>$record,'photo_path'=>null,'contact'=>null,'updated_at'=>now()]);DB::table('silisda_audit')->insert(['user_id'=>auth()->id(),'action'=>'moderated','resource'=>'public_report','resource_id'=>$id,'created_at'=>now()]);return $a->photo_path;});
  if($photo)$disk->delete($photo);return back()->with('ok','Aduan dimoderasi; diterima bukan berarti terverifikasi atau selesai.');}
}
