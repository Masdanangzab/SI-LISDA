<?php
namespace App\Http\Controllers;
use App\Models\User;
use App\Support\Scope;
use App\Support\ReportEvidence as E;
use App\Support\UltimateRules as R;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Gate;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
class SilisdaController extends Controller {
 private function villages(){return \App\Support\Access::villages();}
 private function villageIds(){return $this->villages()->select('villages.id');}
 private function village(int $id):object {return $this->villages()->where('villages.id',$id)->first()??abort(404);}
 private function members(){return DB::table('members')->whereIn('village_id',$this->villageIds());}
 private function records(string $module){$this->module($module);return DB::table('silisda_records')->where('module',$module)->whereIn('village_id',$this->villageIds());}
 private function module(string $m):array{return config('silisda.modules')[$m]??abort(404);}
 private function audit(string $action,string $resource,?int $id=null):void {DB::table('silisda_audit')->insert(['user_id'=>auth()->id(),'action'=>$action,'resource'=>$resource,'resource_id'=>$id,'created_at'=>now()]);}
 private function options(){return $this->villages()->orderBy('district_name')->orderBy('villages.name')->get();}
 public function quality(Request $r){
  $v=$r->validate(['month'=>'nullable|date_format:Y-m']);$month=$v['month']??now('Asia/Makassar')->format('Y-m');
  $start=\Illuminate\Support\Carbon::createFromFormat('!Y-m',$month,'Asia/Makassar');$from=$start->toDateString();$to=$start->copy()->endOfMonth()->toDateString();
  $rows=[];foreach($this->options() as $vv){$rows[$vv->id]=['name'=>$vv->name,'district'=>$vv->district_name,'members'=>0,'missing_sk'=>0,'missing_appointment'=>0,'missing_position'=>0,'activities'=>0,'pending_complaint'=>0,'damaged_post'=>0,'missing_coordinates'=>0];}
  foreach($this->members()->where('active',true)->select('village_id','sk_number','appointed_on','position')->cursor() as $m){$rows[$m->village_id]['members']++;foreach(\App\Support\DataQuality::memberFlags($m) as $f)$rows[$m->village_id][$f]++;}
  foreach($this->records('kegiatan')->whereNull('archived_at')->whereBetween('record_date',[$from,$to])->select('village_id',DB::raw('count(*) as total'))->groupBy('village_id')->get() as $r0)$rows[$r0->village_id]['activities']=(int)$r0->total;
  foreach(['aduan','poskamling'] as $module){foreach($this->records($module)->whereNull('archived_at')->select('village_id','details')->cursor() as $record){foreach(\App\Support\DataQuality::recordFlags($module,json_decode($record->details,true)??[]) as $f)$rows[$record->village_id][$f]++;}}
  $metrics=[];foreach(['members','missing_sk','missing_appointment','missing_position','activities','pending_complaint','damaged_post','missing_coordinates'] as $k)$metrics[$k]=array_sum(array_column($rows,$k));$metrics['no_activity_reports']=count(array_filter($rows,fn($row)=>$row['activities']===0));
  return view('silisda.quality',compact('rows','metrics','month'));
 }
 public function memberList(Request $r){
  $v=$r->validate(['q'=>'nullable|string|max:100','village'=>'nullable|integer','status'=>'nullable|in:aktif,nonaktif']);
  $items=$this->members()->join('villages','villages.id','=','members.village_id')->join('districts','districts.id','=','villages.district_id')
   ->select('members.id','members.name','members.reg_no','members.position','members.active','members.photo_path','villages.name as village_name','districts.name as district_name',DB::raw("(select count(*) from silisda_cards where silisda_cards.member_id=members.id and silisda_cards.status='aktif') as cards"))
   ->when($v['q']??null,fn($q,$t)=>$q->where(fn($q)=>$q->where('members.name','like','%'.addcslashes($t,'%_\\').'%')->orWhere('members.reg_no',$t)))
   ->when($v['village']??null,fn($q,$t)=>$q->where('members.village_id',$t))
   ->when($v['status']??null,fn($q,$t)=>$q->where('members.active',$t==='aktif'))
   ->orderBy('members.name')->orderBy('members.id')->paginate(30)->withQueryString();
  $villages=$this->options();return view('silisda.members',compact('items','villages')); }
 public function memberXlsx(){
  Gate::authorize('view-members');
  $rows=$this->members()->join('villages','villages.id','=','members.village_id')->join('districts','districts.id','=','villages.district_id')->select('members.name','members.position','members.active','villages.name as village_name','districts.name as district_name')->orderBy('members.id')->limit(\App\Support\Reporting::LIMIT+1)->get();
  abort_if($rows->count()>\App\Support\Reporting::LIMIT,422,'Data terlalu banyak untuk satu ekspor.');
  $path=\App\Support\ExportTemp::create(storage_path('app/silisda-exports'));
  try {\App\Support\Reporting::writeXlsx(['Nama','Kecamatan','Desa/Kelurahan','Jabatan','Status'],$rows->map(fn($r)=>\App\Support\Reporting::memberRow($r)),$path);$this->audit('export_xlsx','member');
   return response()->download($path,'anggota-satlinmas.xlsx',['Content-Type'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet','Cache-Control'=>'private, no-store'])->deleteFileAfterSend(true);
  } catch(\Throwable $e){@unlink($path);throw $e;}
 }
 public function activityPdf(int $id){
  Gate::authorize('use-silisda');
  $item=$this->records('kegiatan')->whereNull('archived_at')->where('id',$id)->first()??abort(404);
  $village=$this->village($item->village_id);$details=json_decode($item->details,true,512,JSON_THROW_ON_ERROR);
  $fields=$this->module('kegiatan')['fields'];
  $documents=E::query('record_id',$id)->where('village_id',$item->village_id)->orderBy('id')->pluck('id');
  $options=new \Dompdf\Options();$options->set('isRemoteEnabled',false);$options->set('isPhpEnabled',false);$options->set('isJavascriptEnabled',false);$options->set('defaultFont','DejaVu Sans');
  $pdf=new \Dompdf\Dompdf($options);$pdf->loadHtml(view('silisda.activity-pdf',compact('item','village','details','fields','documents'))->render(),'UTF-8');$pdf->setPaper('A4');$pdf->render();$this->audit('export_pdf','kegiatan',$id);
  return response($pdf->output(),200,['Content-Type'=>'application/pdf','Content-Disposition'=>'attachment; filename="laporan-kegiatan-'.$id.'.pdf"','Cache-Control'=>'private, no-store']);
 }
 public function memberForm(?int $id=null){  $item=$id?$this->members()->where('id',$id)->first():null;if($id&&!$item)abort(404);if($item){$this->audit('profile_viewed','member',$id);$item->nik='';$item->address=$item->address?Crypt::decryptString($item->address):null;$item->phone=$item->phone?Crypt::decryptString($item->phone):null;}$villages=$this->options();return view('silisda.member-form',compact('item','villages')); }
 public function memberSave(Request $r,?int $id=null){
  $old=$id?$this->members()->where('id',$id)->first():null;if($id&&!$old)abort(404);
  $v=$r->validate(['village_id'=>'required|integer','name'=>'required|string|max:150','nik'=>($id?'nullable':'required').'|digits:16','gender'=>'required|in:L,P','birth_place'=>'nullable|string|max:100','birth_date'=>'nullable|date|before_or_equal:today','education'=>['nullable',Rule::in(\App\Support\Members::EDUCATION)],'occupation'=>'nullable|string|max:100','appointed_on'=>'nullable|date|before_or_equal:today','address'=>'nullable|string|max:1000','phone'=>'nullable|string|max:40','position'=>'nullable|string|max:100','sk_number'=>'nullable|string|max:150','active'=>'required|boolean','photo'=>'nullable|file|mimes:jpg,jpeg,png|max:5120']);
  $this->village((int)$v['village_id']);
  if($id&&isset($v['nik'])&&!Gate::allows('manage-silisda'))throw ValidationException::withMessages(['nik'=>'Koreksi NIK hanya oleh administrator.']);
  unset($v['photo']);$key=\App\Support\Members::save($v,$old,$r->file('photo'));
  return redirect()->route('members.show',$key)->with('ok','Data anggota tersimpan.'); }
 public function card(int $id){$item=$this->members()->where('id',$id)->first()??abort(404);abort_unless($item->active,409,'Anggota tidak aktif.');$village=$this->village($item->village_id);$qr=(new \BaconQrCode\Writer(new \BaconQrCode\Renderer\ImageRenderer(new \BaconQrCode\Renderer\RendererStyle\RendererStyle(150),new \BaconQrCode\Renderer\Image\SvgImageBackEnd())))->writeString(route('card.verify',$item->card_token));$this->audit('printed','member',$id);return view('silisda.card',compact('item','village','qr')); }
 public function verify(string $token){$state=\App\Support\Cards::status($token);return response()->view('silisda.verify',['valid'=>$state==='aktif','state'=>$state])->header('Cache-Control','no-store')->header('X-Robots-Tag','noindex, nofollow');}
 public function recordList(Request $r,string $module){$meta=$this->module($module);
  $v=$r->validate(['q'=>'nullable|string|max:100','village'=>'nullable|integer','status'=>['nullable',Rule::in(array_keys(config('laporan.verify')))],'from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d']);
  // Laporan yang sama dapat tampil di beberapa menu melalui tautan, tanpa menyalin data.
  $items=DB::table('silisda_records')->whereIn('silisda_records.village_id',$this->villageIds())->whereNull('archived_at')
   ->where(fn($q)=>$q->where('module',$module)->orWhereIn('silisda_records.id',DB::table('silisda_record_links')->where('module',$module)->select('record_id')))
   ->join('villages','villages.id','=','silisda_records.village_id')->leftJoin('members','members.id','=','silisda_records.member_id')
   ->when($v['q']??null,fn($q,$t)=>$q->where(fn($q)=>$q->where('title','like','%'.addcslashes($t,'%_\\').'%')->orWhere('report_no',$t)))
   ->when($v['village']??null,fn($q,$t)=>$q->where('silisda_records.village_id',$t))->when($v['status']??null,fn($q,$t)=>$q->where('verify_status',$t))
   ->when($v['from']??null,fn($q,$t)=>$q->where('record_date','>=',$t))->when($v['to']??null,fn($q,$t)=>$q->where('record_date','<=',$t))
   ->select('silisda_records.*','villages.name as village_name','members.name as member_name')->orderByDesc('record_date')->orderByDesc('silisda_records.id')->paginate(30)->withQueryString();
  $attachments=DB::table('silisda_documents')->whereIn('record_id',$items->pluck('id'))->select('record_id',DB::raw('count(*) as n'))->groupBy('record_id')->pluck('n','record_id');$villages=$this->options();return view('silisda.records',compact('module','meta','items','attachments','villages'));}
 public function recordForm(string $module,?int $id=null){Gate::authorize('edit-module',$module);$meta=$this->module($module);$item=$id?$this->records($module)->whereNull('archived_at')->where('id',$id)->first():null;if($id&&!$item)abort(404);$details=$item?json_decode($item->details,true,512,JSON_THROW_ON_ERROR):[];$villages=$this->options();$posyandu=\App\Support\Access::scoped('silisda_posyandu')->where('active',true)->orderBy('name')->get();$posts=in_array($module,['kegiatan','lapangan'],true)?$this->records('poskamling')->whereNull('archived_at')->orderBy('title')->get(['id','title','village_id']):collect();$attachments=$item?E::query('record_id',$item->id)->whereIn('village_id',$this->villageIds())->orderBy('id')->get():collect();return view('silisda.record-form',compact('module','meta','item','details','villages','attachments','posyandu','posts'));}
 public function recordSave(Request $r,string $module,?int $id=null){
  Gate::authorize('edit-module',$module);$meta=$this->module($module);
  // Status verifikasi dan penanganan hanya berubah lewat halaman laporan, bukan formulir ini.
  if(is_array($r->input('details')))$r->merge(['details'=>\Illuminate\Support\Arr::except($r->input('details'),['verifikasi'])]);
  // Poskamling menyimpan koordinat pada rinciannya; formulir cukup mengisi satu pasang kolom.
  if($module==='poskamling'&&is_array($r->input('details'))&&$r->filled(['lat','lon']))$r->merge(['details'=>['lat'=>$r->input('lat'),'lon'=>$r->input('lon')]+$r->input('details')]);
  $rules=['village_id'=>'required|integer','title'=>'required|string|max:200','record_date'=>'required|date_format:Y-m-d|before_or_equal:'.now()->addDay()->toDateString(),'record_time'=>'nullable|date_format:H:i','lat'=>'nullable|numeric|between:-90,90','lon'=>'nullable|numeric|between:-180,180','priority'=>['nullable',Rule::in(config('laporan.priorities'))],'reporter'=>'nullable|string|max:300','posyandu_id'=>'nullable|integer','post_id'=>'nullable|integer','details'=>'required|array:'.implode(',',array_keys($meta['fields']))]+E::rules();
  foreach($meta['fields'] as $k=>$f)$rules['details.'.$k]=$f[1];
  $v=$r->validate($rules);unset($v['attachments']);$this->village((int)$v['village_id']);$d=$v['details'];
  if($id)$this->records($module)->whereNull('archived_at')->where('id',$id)->first()??abort(404);
  if($module==='anggaran'&&$d['realisasi']>$d['pagu'])throw ValidationException::withMessages(['details.realisasi'=>'Realisasi tidak boleh melebihi pagu dalam pencatatan ini.']);
  if($module==='kedaruratan'&&!$id&&$d['status']!=='tercatat')throw ValidationException::withMessages(['details.status'=>'Register baru dimulai dari status tercatat; perkembangan dicatat melalui tindak lanjut.']);
  if($v['posyandu_id']??null)abort_unless(DB::table('silisda_posyandu')->where('id',$v['posyandu_id'])->where('village_id',$v['village_id'])->exists(),404);
  if($v['post_id']??null)abort_unless(DB::table('silisda_records')->where('id',$v['post_id'])->where('module','poskamling')->where('village_id',$v['village_id'])->exists(),404);
  $v['occurred_at']=isset($v['record_time'])?$v['record_date'].' '.$v['record_time'].':00':null;unset($v['record_time']);
  if(array_key_exists('reporter',$v)){if($v['reporter']!==null)$v['reporter']=Crypt::encryptString($v['reporter']);elseif($id)unset($v['reporter']);}
  $files=array_map(fn($f)=>['path'=>$f->getRealPath(),'name'=>$f->getClientOriginalName()],$r->file('attachments',[]));
  $service=app(\App\Services\ReportService::class);
  if($id)$service->update($id,$v,$files);else $id=$service->create($module,$v,$files)['id'];
  return redirect()->route('reports.show',$id)->with('ok','Laporan tersimpan dan menunggu verifikasi.');
 }
 public function archive(string $module,int $id){Gate::authorize('edit-module',$module);DB::transaction(function()use($module,$id){
  $old=$this->records($module)->where('id',$id)->whereNull('archived_at')->lockForUpdate()->first()??abort(404);
  // Laporan yang sudah terverifikasi adalah data resmi; hanya kabupaten yang dapat mengarsipkannya.
  abort_if($old->verify_status==='terverifikasi'&&!in_array(auth()->user()->role,['admin','kabupaten'],true),403,'Laporan terverifikasi hanya dapat diarsipkan petugas kabupaten.');
  $this->records($module)->where('id',$id)->update(['archived_at'=>now(),'updated_at'=>now()]);DB::table('silisda_record_revisions')->insert(['record_id'=>$id,'user_id'=>auth()->id(),'action'=>'diarsipkan','created_at'=>now()]);$this->audit('archived',$module,$id);});return redirect()->route('records',$module)->with('ok','Data diarsipkan.');}
 public function gis(){ $points=$this->records('poskamling')->whereNull('archived_at')->get()->map(function($r){$d=json_decode($r->details,true);return isset($d['lat'],$d['lon'])?['name'=>$r->title,'lat'=>(float)$d['lat'],'lon'=>(float)$d['lon']]:null;})->filter()->values();$counts=$this->members()->where('members.active',true)->join('villages','villages.id','=','members.village_id')->join('districts','districts.id','=','villages.district_id')->select('districts.name',DB::raw('count(*) as total'))->groupBy('districts.id','districts.name')->orderBy('districts.name')->get();return view('silisda.gis',compact('points','counts'));}
 public function callCenter(){return view('silisda.call112');}
 public function mapLayer(Request $r,string $layer){
  $v=$r->validate(['from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d|after_or_equal:from']);$from=$v['from']??now('Asia/Makassar')->startOfYear()->toDateString();$to=$v['to']??now('Asia/Makassar')->toDateString();if($from>$to)throw ValidationException::withMessages(['to'=>'Rentang tanggal tidak valid.']);
  $villages=$this->options();$scope=$villages->keyBy('id');$module=['gangguan'=>'aduan','keaktifan'=>'kegiatan','poskamling'=>'poskamling'][$layer];$q=$this->records($module)->whereNull('archived_at');if($layer!=='poskamling')$q->whereBetween('record_date',[$from,$to]);
  $totals=[];$points=[];$unmapped=0;foreach($q->cursor() as $item){$d=json_decode($item->details,true);if($layer!=='poskamling'&&$item->verify_status!=='terverifikasi')continue;$village=$scope[$item->village_id]??null;if(!$village)continue;$code=$village->code;$totals[$code]=($totals[$code]??0)+1;if($layer==='poskamling'){if(isset($d['lat'],$d['lon'])&&is_numeric($d['lat'])&&is_numeric($d['lon'])&&abs((float)$d['lat'])<=90&&abs((float)$d['lon'])<=180)$points[]=['lat'=>(float)$d['lat'],'lng'=>(float)$d['lon'],'name'=>$item->title,'village'=>$village->name,'condition'=>$d['kondisi']??''];else $unmapped++;}}
  $features=[];$path=storage_path('app/private/wilayah-tanbu.geojson');$boundaryStatus='Batas resmi belum diunggah.';$allowed=$villages->keyBy('code');
  if(is_file($path)&&filesize($path)<=50000000){$geo=json_decode(file_get_contents($path),true);$lastCodeChange=DB::table('silisda_wilayah_corrections')->orderByDesc('id')->get()->first(fn($c)=>(json_decode($c->before,true)['code']??null)!==(json_decode($c->after,true)['code']??null));$boundaryOutdated=$lastCodeChange&&strtotime($lastCodeChange->created_at)>=strtotime($geo['imported_at']??'1970-01-01');$seen=[];foreach(($boundaryOutdated?[]:($geo['features']??[])) as $f){$code=$f['properties']['code']??'';if(!isset($allowed[$code])||isset($seen[$code])||!in_array($f['geometry']['type']??'',['Polygon','MultiPolygon'],true))continue;$seen[$code]=true;$vv=$allowed[$code];$features[]=['type'=>'Feature','geometry'=>$f['geometry'],'properties'=>['code'=>$code,'name'=>$vv->name,'district'=>$vv->district_name,'total'=>$totals[$code]??0]];}$boundaryStatus=($boundaryOutdated?'Kode wilayah dikoreksi; impor ulang batas GIS. ':'').count($features).'/'.count($villages).' batas desa/kelurahan tersedia dalam cakupan akun. Sumber: '.($geo['source']??'belum tercatat').'. Akurasi harus disahkan admin GIS.';}
  $table=$villages->map(fn($vv)=>['code'=>$vv->code,'name'=>$vv->name,'district'=>$vv->district_name,'total'=>$totals[$vv->code]??0]);$geojson=['type'=>'FeatureCollection','features'=>$features];$title=['gangguan'=>'Peta potensi gangguan Trantibumlinmas','keaktifan'=>'Peta keaktifan Satlinmas','poskamling'=>'Peta letak Poskamling'][$layer];return view('silisda.map-layer',compact('layer','title','from','to','table','geojson','points','boundaryStatus','unmapped'));
 }
 public function geojson(){ $features=$this->records('poskamling')->whereNull('archived_at')->get()->map(function($r){$d=json_decode($r->details,true);return isset($d['lat'],$d['lon'])?['type'=>'Feature','geometry'=>['type'=>'Point','coordinates'=>[(float)$d['lon'],(float)$d['lat']]],'properties'=>['name'=>$r->title,'condition'=>$d['kondisi']]]:null;})->filter()->values();$this->audit('export','geojson');return response()->json(['type'=>'FeatureCollection','features'=>$features])->header('Content-Disposition','attachment; filename="poskamling.geojson"')->header('Cache-Control','no-store');}
 private function csvCell($v):string{$s=(string)$v;return preg_match('/^[\s]*[=+@-]|^[\t\r\n]/u',$s)?"'".$s:$s;}
 public function export(string $module){$meta=$this->module($module);$this->audit('export',$module);return response()->streamDownload(function()use($module,$meta){$f=fopen('php://output','w');fwrite($f,"\xEF\xBB\xBF");fputcsv($f,['Judul','Tanggal','Desa ID',...array_column($meta['fields'],0),'Jumlah lampiran','ID lampiran'],',','"','');foreach($this->records($module)->whereNull('archived_at')->orderBy('id')->cursor() as $r){$d=json_decode($r->details,true);$row=[$r->title,$r->record_date,$r->village_id];foreach($meta['fields'] as $k=>$field)$row[]=$d[$k]??'';$docs=E::query('record_id',$r->id)->where('village_id',$r->village_id)->orderBy('id')->pluck('id');$row[]=$docs->count();$row[]=$docs->implode(';');fputcsv($f,array_map([$this,'csvCell'],$row),',','"','');}fclose($f);},$module.'.csv',['Content-Type'=>'text/csv; charset=UTF-8','Cache-Control'=>'no-store']);}
 public function admin(){ $districts=DB::table('districts')->orderBy('name')->get();$villages=DB::table('villages')->orderBy('name')->get();$users=User::select('id','name','email','role','active','totp_enabled_at','last_login_at')->orderBy('name')->paginate(30);return view('silisda.admin',compact('districts','villages','users'));}
 public function villageEdit(int $id){$village=DB::table('villages')->join('districts','districts.id','=','villages.district_id')->select('villages.*','districts.code as district_code','districts.name as district_name')->where('villages.id',$id)->first()??abort(404);$history=DB::table('silisda_wilayah_corrections')->where('village_id',$id)->orderByDesc('id')->limit(20)->get();return view('silisda.wilayah-edit',compact('village','history'));}
 public function villageUpdate(Request $r,int $id){Gate::authorize('manage-silisda');$v=$r->validate(['code'=>['required','string','max:13',Rule::unique('villages','code')->ignore($id)],'name'=>'required|string|max:150','type'=>'required|in:desa,kelurahan','reason'=>'required|string|min:5|max:500','previous_code'=>'required|string','previous_name'=>'required|string','previous_type'=>'required|string']);DB::transaction(function()use($id,$v){$old=DB::table('villages')->where('id',$id)->lockForUpdate()->first()??abort(404);$dc=DB::table('districts')->where('id',$old->district_id)->value('code');if($old->code!==$v['previous_code']||$old->name!==$v['previous_name']||$old->type!==$v['previous_type'])throw ValidationException::withMessages(['code'=>'Data sudah berubah; buka ulang formulir.']);$new=['code'=>trim($v['code']),'name'=>trim($v['name']),'type'=>$v['type']];$prefix=$new['type']==='desa'?'2':'1';if(!preg_match('/^'.preg_quote($dc,'/').'\.'.$prefix.'[0-9]{3}$/D',$new['code'])||$new['name']==='')throw ValidationException::withMessages(['code'=>'Kode harus sesuai kecamatan induk dan jenis wilayah.']);if(DB::table('villages')->where('district_id',$old->district_id)->where('name',$new['name'])->where('id','!=',$id)->exists())throw ValidationException::withMessages(['name'=>'Nama sudah ada di kecamatan ini.']);$before=['code'=>$old->code,'name'=>$old->name,'type'=>$old->type];if($before===$new)return;DB::table('villages')->where('id',$id)->update($new+['updated_at'=>now()]);DB::table('silisda_wilayah_corrections')->insert(['village_id'=>$id,'user_id'=>auth()->id(),'before'=>json_encode($before,JSON_THROW_ON_ERROR),'after'=>json_encode($new,JSON_THROW_ON_ERROR),'reason'=>$v['reason'],'created_at'=>now()]);$this->audit('corrected','village',$id);});return redirect()->route('admin')->with('ok','Koreksi disimpan. ID dan relasi data tetap. Jika kode berubah, impor ulang batas GIS sebelum dipakai.');}
 public function district(Request $r){$v=$r->validate(['code'=>'required|string|max:30|unique:districts,code','name'=>'required|string|max:150']);DB::transaction(function()use($v){$id=DB::table('districts')->insertGetId($v+['created_at'=>now(),'updated_at'=>now()]);$this->audit('created','district',$id);});return back()->with('ok','Kecamatan tersimpan.');}
 public function villageSave(Request $r){$v=$r->validate(['district_id'=>'required|exists:districts,id','code'=>'required|string|max:30|unique:villages,code','name'=>'required|string|max:150','type'=>'required|in:desa,kelurahan']);DB::transaction(function()use($v){$id=DB::table('villages')->insertGetId($v+['created_at'=>now(),'updated_at'=>now()]);$this->audit('created','village',$id);});return back()->with('ok','Desa/kelurahan tersimpan.');}
 public function account(Request $r){$r->merge(['email'=>strtolower((string)$r->input('email'))]);$v=$r->validate(['name'=>'required|string|max:150','email'=>'required|email|max:191|unique:users,email','password'=>'required|string|min:14|max:72|confirmed','role'=>['required',Rule::in(['kabupaten','verifikator','kecamatan','desa','kepala_pelaksana','pimpinan','auditor'])],'district_id'=>'nullable|integer|exists:districts,id','village_id'=>'nullable|integer|exists:villages,id']);$district=isset($v['district_id'])?(int)$v['district_id']:null;$village=isset($v['village_id'])?(int)$v['village_id']:null;if(!Scope::valid($v['role'],$district,$village))throw ValidationException::withMessages(['role'=>'Cakupan wilayah tidak sesuai peran.']);DB::transaction(function()use($v,$district,$village){$user=User::create(['name'=>$v['name'],'email'=>strtolower($v['email']),'password'=>$v['password'],'role'=>$v['role'],'district_id'=>$district,'village_id'=>$village,'active'=>true]);$user->forceFill(['must_change_password'=>true])->save();$this->audit('created','user',$user->id);});return back()->with('ok','Akun dibuat.');}
 public function toggle(int $id){abort_if($id===auth()->id(),422,'Tidak dapat mengubah akun sendiri.');DB::transaction(function()use($id){$u=User::whereKey($id)->lockForUpdate()->firstOrFail();abort_if($u->role==='admin',403,'Akun admin dikelola melalui prosedur khusus.');$u->active=!$u->active;$u->save();if(!$u->active){DB::table('sessions')->where('user_id',$id)->delete();$u->tokens()->delete();}$this->audit('status_changed','user',$id);});return back()->with('ok','Status akun diperbarui.');}
 /** Kata sandi sementara dan/atau pengaturan ulang verifikasi dua langkah; pemilik wajib mengganti kata sandinya. */
 public function resetAccess(Request $r,int $id){abort_if($id===auth()->id(),422,'Gunakan halaman Akun saya.');$v=$r->validate(['password'=>'required|string|min:14|max:72']);DB::transaction(function()use($id,$v){$u=User::whereKey($id)->lockForUpdate()->firstOrFail();abort_if($u->role==='admin',403,'Akun admin dikelola melalui prosedur khusus.');$u->forceFill(['password'=>$v['password'],'must_change_password'=>true,'totp_secret'=>null,'totp_enabled_at'=>null,'totp_last_step'=>null])->save();DB::table('sessions')->where('user_id',$id)->delete();$u->tokens()->delete();$this->audit('access_reset','user',$id);});return back()->with('ok','Akses diatur ulang. Sampaikan kata sandi sementara melalui jalur aman.');}
}
