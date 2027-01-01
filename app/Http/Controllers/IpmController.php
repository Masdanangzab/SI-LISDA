<?php
namespace App\Http\Controllers;

use App\Support\Ipm;
use App\Support\IpmEvidenceAudit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class IpmController extends Controller
{
    private function report(int $year,bool $lock=false): object {
        $q=DB::table('silisda_ipm_reports')->where('year',$year);
        if ($lock) $q->lockForUpdate();
        return $q->first() ?? abort(404, 'IPM tahun ini belum dibuka.');
    }
    private function instrument(object $r): array { return json_decode($r->instrument_snapshot,true,512,JSON_THROW_ON_ERROR); }
    private function disk() { return Storage::build(['driver'=>'local','root'=>storage_path('app/ipm-private'),'throw'=>true]); }
    private function actor(Request $r): string { return (string)$r->user()->getAuthIdentifier(); }
    private function editable(object $r): void { abort_unless(in_array($r->status,['draft','revision'],true),409,'Laporan terkunci.'); }
    private function code(object $r,string $code): void { abort_unless(isset(Ipm::indicators($this->instrument($r))[$code]),404); }
    private function audit(Request $req, object $r,string $action,array $details=[]): void {
        DB::table('silisda_ipm_audit')->insert(['report_id'=>$r->id,'actor'=>$this->actor($req),'action'=>$action,'details'=>json_encode($details,JSON_THROW_ON_ERROR),'created_at'=>now()]);
    }
    private function data(object $r): array {
        $answers=DB::table('silisda_ipm_answers')->where('report_id',$r->id)->get()->keyBy('indicator');
        $evidence=DB::table('silisda_ipm_evidence')->where('report_id',$r->id)->whereNull('superseded_at')->orderBy('id')->get()->groupBy('indicator');
        return [$answers,$evidence,$answers->pluck('answer','indicator')->all(),$evidence->map(fn($v)=>$v->count())->all()];
    }
    private function integrity(object $e): bool {
        $stream=null;
        try {
            $source=$e->source_document_id ? DB::table('silisda_documents')->where('id',$e->source_document_id)->where('status','accepted')->first(['sha256','bytes']) : null;
            $stream=$this->disk()->readStream($e->path);
            return in_array(IpmEvidenceAudit::classify($stream,(int)$e->bytes,$e->source_document_id!==null,$source,$e->sha256??null),['ipm_link_ok','ipm_hash_ok'],true);
        } catch (\Exception $ex) { return false; }
        finally { if(is_resource($stream)) fclose($stream); }
    }
    private function requireIntegrity(object $r): void {
        foreach(DB::table('silisda_ipm_evidence')->where('report_id',$r->id)->whereNull('superseded_at')->lazyById(100) as $e) {
            if(!$this->integrity($e)) throw ValidationException::withMessages(['submit'=>'Bukti IPM #'.$e->id.' belum terverifikasi atau rusak. Hubungi administrator.']);
        }
    }
    /** Tahun berjalan bila sudah dibuka, selain itu laporan terakhir. */
    public function home() {
        $year=Ipm::currentYear();
        return $year ? redirect()->route('silisda.ipm.index',$year) : view('ipm.empty');
    }
    /** Tahun baru menyalin instrumen dan skala tahun terakhir; jawaban dan bukti selalu mulai kosong. */
    public function open(Request $req) {
        $v=$req->validate(['year'=>'required|integer|between:2020,'.(now()->year+1)]);
        $year=(int)$v['year'];
        abort_if(DB::table('silisda_ipm_reports')->where('year',$year)->exists(),409,'IPM tahun '.$year.' sudah dibuka.');
        DB::transaction(function() use($req,$year) {
            $last=DB::table('silisda_ipm_reports')->orderByDesc('year')->first();
            $id=DB::table('silisda_ipm_reports')->insertGetId(['year'=>$year,'instrument_version'=>$last->instrument_version??config('ipm.versi'),'instrument_snapshot'=>$last->instrument_snapshot??json_encode(config('ipm'),JSON_THROW_ON_ERROR),'likert_max'=>$last->likert_max??null,'likert_source'=>$last->likert_source??null,'status'=>'draft','created_at'=>now(),'updated_at'=>now()]);
            $this->audit($req,(object)['id'=>$id],'year_opened',['year'=>$year,'copied_from'=>$last->year??null]);
        });
        return redirect()->route('silisda.ipm.index',$year)->with('ok','IPM tahun '.$year.' dibuka. Periksa bobot dan target sebelum mengisi.');
    }
    public function instrumentForm(int $year) {
        $report=$this->report($year); $this->editable($report);
        return view('ipm.instrument',['year'=>$year,'report'=>$report,'instrument'=>$this->instrument($report),'target'=>Ipm::target($this->instrument($report),$year)]);
    }
    /** Bobot, indikator, dan target dapat mengikuti petunjuk baru tanpa mengubah tahun lain. */
    public function instrumentSave(Request $req,int $year) {
        $v=$req->validate(['versi'=>'required|string|min:3|max:30','sumber'=>'required|string|min:5|max:250','target'=>'nullable|numeric|between:0,100',
            'g'=>'required|array|max:20','g.*.nama'=>'nullable|string|max:150','g.*.dimensi'=>'nullable|string|max:150','g.*.bobot'=>'nullable|numeric|between:0,1',
            'g.*.i'=>'nullable|array|max:60','g.*.i.*.t'=>'nullable|string|max:400','g.*.i.*.w'=>'nullable|numeric|between:0,1']);
        DB::transaction(function() use($req,$year,$v) {
            $r=$this->report($year,true); $this->editable($r);
            $old=$this->instrument($r);
            $new=Ipm::rebuild($old,$v['g']);
            $gone=array_diff(array_keys(Ipm::indicators($old)),array_keys(Ipm::indicators($new)));
            if($gone && (DB::table('silisda_ipm_answers')->where('report_id',$r->id)->whereIn('indicator',$gone)->exists() || DB::table('silisda_ipm_evidence')->where('report_id',$r->id)->whereIn('indicator',$gone)->exists())) throw ValidationException::withMessages(['g'=>'Indikator yang sudah memiliki jawaban atau bukti tidak dapat dihapus: '.implode(', ',$gone).'.']);
            $new['sumber']=$v['sumber']; $new['target_ikp']=$old['target_ikp']??[];
            unset($new['target_ikp'][$year]);
            if(isset($v['target'])) $new['target_ikp'][$year]=(float)$v['target'];
            DB::table('silisda_ipm_reports')->where('id',$r->id)->update(['instrument_version'=>$v['versi'],'instrument_snapshot'=>json_encode($new,JSON_THROW_ON_ERROR),'updated_at'=>now()]);
            $this->audit($req,$r,'instrument_saved',['before'=>$old,'after'=>$new]);
        });
        return redirect()->route('silisda.ipm.index',$year)->with('ok','Instrumen tahun '.$year.' tersimpan.');
    }
    public function index(int $year) {
        $report=$this->report($year); $instrument=$this->instrument($report);
        [$answers,$evidence,$values,$counts]=$this->data($report);
        $summary=Ipm::readiness($instrument,$values,$counts);
        $scores=$answers->pluck('likert','indicator')->filter(fn($v)=>$v!==null)->all();
        $estimate=Ipm::estimate($instrument,$scores,$report->likert_max);
        $audit=DB::table('silisda_ipm_audit')->where('report_id',$report->id)->orderByDesc('id')->limit(30)->get();
        $center=DB::table('silisda_documents')->where('year',$year)->where('status','accepted')->whereNotNull('indicator')->orderBy('title')->get(['id','title','indicator'])->groupBy('indicator');
        $history=DB::table('silisda_ipm_reports')->orderByDesc('year')->get()->map(function($x){
            $i=$this->instrument($x);
            $s=DB::table('silisda_ipm_answers')->where('report_id',$x->id)->whereNotNull('likert')->pluck('likert','indicator')->all();
            return (object)['year'=>$x->year,'status'=>$x->status,'target'=>Ipm::target($i,(int)$x->year),'estimate'=>Ipm::estimate($i,$s,$x->likert_max)];
        });
        return view('ipm.index',compact('history','year','report','instrument','answers','evidence','summary','audit','center','scores','estimate'));
    }
    public function save(Request $req,int $year,string $code) {
        $v=$req->validate(['answer'=>'required|in:ada,tidak_ada','frequency'=>'nullable|integer|min:0|max:1000000','notes'=>'nullable|string|max:2000','likert'=>'nullable|decimal:0,2|min:0']);
        DB::transaction(function() use($year,$req,$code,$v) {
            $r=$this->report($year,true); $this->editable($r); $this->code($r,$code);
            $likert=$v['likert']??null;
            if($likert!==null && (!$r->likert_max || (float)$likert>$r->likert_max)) throw ValidationException::withMessages(['likert'=>$r->likert_max?'Nilai skala paling tinggi '.$r->likert_max.'.':'Tetapkan skala Likert terlebih dahulu.']);
            $old=DB::table('silisda_ipm_answers')->where('report_id',$r->id)->where('indicator',$code)->first();
            $data=['answer'=>$v['answer'],'frequency'=>$v['answer']==='ada'?($v['frequency']??null):null,'notes'=>$v['notes']??null,'likert'=>$likert,'updated_at'=>now()];
            $keys=['report_id'=>$r->id,'indicator'=>$code];
            if ($old) DB::table('silisda_ipm_answers')->where($keys)->update($data);
            else DB::table('silisda_ipm_answers')->insert($keys+$data+['created_at'=>now()]);
            $this->audit($req,$r,'answer_saved',['indicator'=>$code,'before'=>$old?['answer'=>$old->answer,'frequency'=>$old->frequency,'likert'=>$old->likert]:null,'after'=>['answer'=>$data['answer'],'frequency'=>$data['frequency'],'likert'=>$data['likert']]]);
        });
        return redirect()->route('silisda.ipm.index',$year)->with('ok','Jawaban '.$code.' tersimpan.');
    }
    /** k tidak tercantum pada paparan, jadi petugas wajib menyebut dokumen yang menjadi dasarnya. */
    public function scale(Request $req,int $year) {
        $v=$req->validate(['likert_max'=>'required|integer|between:2,10','likert_source'=>'required|string|min:5|max:250']);
        DB::transaction(function() use($year,$req,$v) {
            $r=$this->report($year,true); $this->editable($r);
            if(DB::table('silisda_ipm_answers')->where('report_id',$r->id)->where('likert','>',$v['likert_max'])->exists()) throw ValidationException::withMessages(['likert_max'=>'Ada nilai indikator yang lebih tinggi daripada skala ini. Perbaiki nilainya dahulu.']);
            DB::table('silisda_ipm_reports')->where('id',$r->id)->update($v+['updated_at'=>now()]);
            $this->audit($req,$r,'scale_saved',['before'=>$r->likert_max,'after'=>(int)$v['likert_max'],'source'=>$v['likert_source']]);
        });
        return redirect()->route('silisda.ipm.index',$year)->with('ok','Skala Likert tersimpan.');
    }
    public function upload(Request $req,int $year,string $code, ?int $replaceId=null) {
        $req->validate(['evidence'=>'required|file|mimes:pdf,jpg,jpeg,png|max:10240','reason'=>$replaceId===null?'nullable|string|max:500':'required|string|min:10|max:500']);
        $file=$req->file('evidence'); $path=null; $disk=$this->disk();
        try {
            DB::transaction(function() use($year,$req,$code,$file,$disk,&$path,$replaceId) {
                $r=$this->report($year,true); $this->editable($r); $this->code($r,$code);
                $old=null;
                if($replaceId!==null) {
                    $old=DB::table('silisda_ipm_evidence')->where('report_id',$r->id)->where('indicator',$code)->where('id',$replaceId)->whereNull('superseded_at')->lockForUpdate()->first()??abort(404);
                    abort_if($this->integrity($old),409,'Bukti masih utuh; penggantian pemulihan tidak diperlukan.');
                }
                abort_unless(DB::table('silisda_ipm_answers')->where('report_id',$r->id)->where('indicator',$code)->where('answer','ada')->exists(),422,'Simpan jawaban Ada dahulu.');
                $mime=$file->getMimeType(); $ext=$file->isValid() ? \App\Support\UploadGuard::extension($file->getRealPath()) : null;
                abort_unless($ext!==null,422,'Jenis berkas tidak diizinkan.');
                $hash=hash_file('sha256',$file->getRealPath());
                abort_unless(is_string($hash),422,'Hash berkas gagal.');
                $name=(string)Str::uuid().'.'.$ext;
                $path=$disk->putFileAs($year.'/'.$code,$file,$name);
                if (!$path) throw new \RuntimeException('Penyimpanan gagal');
                $id=DB::table('silisda_ipm_evidence')->insertGetId(['report_id'=>$r->id,'indicator'=>$code,'path'=>$path,'original_name'=>Str::limit(basename(str_replace('\\','/',$file->getClientOriginalName())),180,''),'mime'=>$mime,'bytes'=>$file->getSize(),'sha256'=>$hash,'uploaded_by'=>$this->actor($req),'created_at'=>now(),'updated_at'=>now()]);
                $new=DB::table('silisda_ipm_evidence')->where('id',$id)->first();
                abort_unless($new && $this->integrity($new),422,'Bukti baru gagal pemeriksaan penyimpanan.');
                if($old) {
                    DB::table('silisda_ipm_evidence')->where('id',$old->id)->update(['superseded_at'=>now(),'replacement_id'=>$id,'updated_at'=>now()]);
                    $this->audit($req,$r,'evidence_replaced',['indicator'=>$code,'old_id'=>$old->id,'new_id'=>$id,'reason'=>$req->input('reason')]);
                } else $this->audit($req,$r,'evidence_uploaded',['indicator'=>$code,'evidence_id'=>$id]);
            });
        } catch (\Throwable $e) { if ($path) $disk->delete($path); throw $e; }
        return redirect()->route('silisda.ipm.index',$year)->with('ok','Bukti '.$code.' tersimpan.');
    }
    public function replace(Request $req,int $year,string $code,int $id) {
        return $this->upload($req,$year,$code,$id);
    }
    public function attachCenter(Request $req,int $year,string $code) {
        $v=$req->validate(['document_id'=>'required|integer']);$disk=$this->disk();$path=null;
        try {DB::transaction(function() use($year,$req,$code,$v,$disk,&$path){
            $r=$this->report($year,true);$this->editable($r);$this->code($r,$code);
            abort_unless(DB::table('silisda_ipm_answers')->where('report_id',$r->id)->where('indicator',$code)->where('answer','ada')->exists(),422,'Simpan jawaban Ada dahulu.');
            $d=DB::table('silisda_documents')->where('id',$v['document_id'])->where('year',$year)->where('status','accepted')->where('indicator',$code)->first()??abort(404);
            abort_if(DB::table('silisda_ipm_evidence')->where('report_id',$r->id)->where('source_document_id',$d->id)->exists(),409,'Dokumen sudah digunakan.');
            $source=Storage::disk('local');abort_unless($source->exists($d->path)&&$source->size($d->path)<=10485760,422,'Berkas tidak tersedia atau terlalu besar.');
            $bytes=$source->get($d->path);abort_unless(is_string($bytes)&&hash_equals($d->sha256,hash('sha256',$bytes)),422,'Integritas dokumen berubah.');
            $mime=(new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);$ext=['application/pdf'=>'pdf','image/jpeg'=>'jpg','image/png'=>'png'][$mime]??null;abort_unless($ext!==null,422);
            $path=$year.'/'.$code.'/'.Str::uuid().'.'.$ext;if(!$disk->put($path,$bytes))throw new \RuntimeException('Penyimpanan gagal');
            $id=DB::table('silisda_ipm_evidence')->insertGetId(['report_id'=>$r->id,'indicator'=>$code,'path'=>$path,'original_name'=>'Evidence Center #'.$d->id.'.'.$ext,'mime'=>$mime,'bytes'=>strlen($bytes),'sha256'=>hash('sha256',$bytes),'uploaded_by'=>$this->actor($req),'source_document_id'=>$d->id,'created_at'=>now(),'updated_at'=>now()]);
            $this->audit($req,$r,'evidence_center_linked',['indicator'=>$code,'evidence_id'=>$id,'source_document_id'=>$d->id]);
        });}catch(\Throwable $e){if($path)$disk->delete($path);throw $e;}
        return redirect()->route('silisda.ipm.index',$year)->with('ok','Salinan bukti terverifikasi ditautkan; relevansi tetap diperiksa pada verifikasi IPM.');
    }
    public function download(int $year,int $id) {
        $r=$this->report($year); $e=DB::table('silisda_ipm_evidence')->where('report_id',$r->id)->whereNull('superseded_at')->where('id',$id)->first();
        abort_unless($e && $this->disk()->exists($e->path),404);
        abort_unless($this->integrity($e),409,'Integritas bukti belum terverifikasi.');
        return $this->disk()->download($e->path,'evidence-'.$e->indicator.'-'.$e->id.'.'.pathinfo($e->path,PATHINFO_EXTENSION),['Content-Type'=>'application/octet-stream','X-Content-Type-Options'=>'nosniff','Cache-Control'=>'private, no-store']);
    }
    public function submit(Request $req,int $year) {
        DB::transaction(function() use($year,$req) {
            $r=$this->report($year,true); $this->editable($r); [,,$values,$counts]=$this->data($r);
            $missing=Ipm::missing($this->instrument($r),$values,$counts);
            if ($missing) throw ValidationException::withMessages(['submit'=>$missing]);
            $this->requireIntegrity($r);
            DB::table('silisda_ipm_reports')->where('id',$r->id)->update(['status'=>'submitted','submitted_by'=>$this->actor($req),'updated_at'=>now()]);
            $this->audit($req,$r,'submitted');
        });
        return redirect()->route('silisda.ipm.index',$year)->with('ok','Laporan diajukan untuk verifikasi internal.');
    }
    public function review(Request $req,int $year) {
        $v=$req->validate(['decision'=>'required|in:approved,revision','note'=>'required|string|max:2000']);
        DB::transaction(function() use($year,$req,$v) {
            $r=$this->report($year,true); abort_unless($r->status==='submitted',409);
            abort_if($r->submitted_by===$this->actor($req),403,'Pengaju tidak boleh memverifikasi pengajuannya sendiri.');
            if($v['decision']==='approved') $this->requireIntegrity($r);
            DB::table('silisda_ipm_reports')->where('id',$r->id)->update(['status'=>$v['decision'],'updated_at'=>now()]);
            $this->audit($req,$r,'reviewed',['decision'=>$v['decision'],'note'=>$v['note']]);
        });
        return redirect()->route('silisda.ipm.index',$year)->with('ok','Hasil verifikasi internal disimpan.');
    }
    public function export(int $year) {
        $r=$this->report($year); $instrument=$this->instrument($r); [$answers,$evidence]=$this->data($r);
        return response()->streamDownload(function() use($r,$instrument,$answers,$evidence) {
            $f=fopen('php://output','w'); fwrite($f,"\xEF\xBB\xBF");
            fputcsv($f,['Tahun','Status internal','Kode','Indikator','Bobot subdimensi','Bobot indikator','Jawaban internal','Frekuensi','Jumlah bukti','Nilai rerata Likert','Skala Likert (k)'],',','"','');
            foreach ($instrument['kelompok'] as $g) foreach ($g['indikator'] as $code=>$i) {
                $a=$answers->get($code); fputcsv($f,[$r->year,$r->status,$code,$i[1],$g['bobot']/1000,$i[0]/1000,$a->answer??'', $a->frequency??'', $evidence->get($code,collect())->count(),$a->likert??'',$r->likert_max??''],',','"','');
            }
            fclose($f);
        },'ipm-silisda-'.$year.'.csv',['Content-Type'=>'text/csv; charset=UTF-8','Cache-Control'=>'private, no-store']);
    }
}
