<?php
namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Private report attachments, stored in the existing Evidence Center. */
final class ReportEvidence {
    public const MAX_FILES = 5;
    public const MAX_KB = 10240;
    public const MAX_UPLOAD_KB = 16384; // batas MP4; PDF dan gambar tetap 10 MB lewat UploadGuard
    public const TYPES = ['application/pdf'=>'pdf','image/jpeg'=>'jpg','image/png'=>'png'];
    public const LINKS = ['record_id','assignment_id','iks_review_id','innovation_metric_id','case_id'];

    public static function requiredFor(string $module, array $details): bool {
        return match ($module) {
            'aduan' => ($details['verifikasi'] ?? '') === 'terverifikasi',
            'kedaruratan' => ($details['status'] ?? '') === 'selesai',
            default => true,
        };
    }
    public static function rules(bool $required = false): array {
        return ['attachments'=>($required?'required|min:1':'nullable').'|array|max:'.self::MAX_FILES,
            'attachments.*'=>'required|file|mimes:pdf,jpg,jpeg,png,mp4|max:'.self::MAX_UPLOAD_KB];
    }
    public static function category(string $module): string {
        return match ($module) {'kegiatan','posyandu'=>'kegiatan','kapasitas','kapasitas_kader'=>'pelatihan','poskamling','sarpras'=>'sarpras','anggaran'=>'anggaran','kebijakan'=>'sop',default=>'lainnya'};
    }
    public static function query(string $link, int $id) {
        if (!in_array($link,self::LINKS,true)) throw new \InvalidArgumentException('Invalid evidence relation');
        return DB::table('silisda_documents')->where($link,$id);
    }
    public static function available(string $link,int $id): bool {
        $q=self::query($link,$id)->whereIn('status',['pending','accepted'])->whereNull('purged_at');
        if($link==='record_id'){ $r=DB::table('silisda_records')->where('id',$id)->first(['village_id','record_date']);if(!$r)return false;$q->where('village_id',$r->village_id)->where('year',(int)substr($r->record_date,0,4)); }
        foreach ($q->get(['path','sha256','bytes']) as $doc)
            if (EvidenceIntegrity::stored($doc)) return true;
        return false;
    }
    public static function requireAvailable(string $link,int $id): void {
        if (!self::available($link,$id)) throw ValidationException::withMessages(['attachments'=>'Lampirkan minimal satu foto atau dokumen pendukung yang tersedia dan tidak ditolak.']);
    }
    /** Caller owns database transaction; remove written files if transaction fails. */
    public static function add(Request $request,string $link,int $id,?int $village,int $year,string $title,string $category,array &$written,?string $indicator=null): void {
        if (!in_array($link,self::LINKS,true)) throw new \InvalidArgumentException('Invalid evidence relation');
        foreach ($request->file('attachments',[]) as $file) {
            if (!$file->isValid()) throw ValidationException::withMessages(['attachments'=>'Berkas tidak valid. Gunakan PDF/JPG/PNG/MP4.']);
            self::addFile($file->getRealPath(),$file->getClientOriginalName(),$link,$id,$village,$year,$title,$category,$written,$indicator);
        }
    }
    /** Jalur tunggal penyimpanan bukti untuk web, portal, API dan WhatsApp. */
    public static function addFile(string $real,string $name,string $link,int $id,?int $village,int $year,string $title,string $category,array &$written,?string $indicator=null,array $meta=[]): int {
        if (!in_array($link,self::LINKS,true)) throw new \InvalidArgumentException('Invalid evidence relation');
        $ext=UploadGuard::extension($real);
        if (!$ext) throw ValidationException::withMessages(['attachments'=>'Berkas tidak valid. Gunakan PDF/JPG/PNG (10 MB) atau MP4 (16 MB).']);
        $hash=hash_file('sha256',$real);
        if (!$hash) throw new \RuntimeException('Gagal memeriksa integritas lampiran');
        // Kebijakan dedup Evidence Center: per wilayah dan tahun; berkas kabupaten per laporan.
        $duplicates=DB::table('silisda_documents')->where('year',$year)->where('sha256',$hash);
        if ($village===null) $duplicates->whereNull('village_id')->where($link,$id); else $duplicates->where('village_id',$village);
        if ($duplicates->exists()) throw ValidationException::withMessages(['attachments'=>'Berkas identik telah tercatat. Gunakan bukti spesifik laporan; jangan unggah duplikat.']);
        $path='ultimate-evidence/'.Str::uuid().'.'.$ext;
        $written[]=$path;
        if (!Storage::disk('local')->putFileAs('ultimate-evidence',new \Illuminate\Http\File($real),basename($path))) throw new \RuntimeException('Penyimpanan lampiran gagal.');
        $doc=DB::table('silisda_documents')->insertGetId([$link=>$id,'village_id'=>$village,'year'=>$year,'title'=>Str::limit($title.' — '.basename(str_replace('\\','/',$name)),200,''),'category'=>$category,'indicator'=>$indicator,'created_by'=>auth()->id(),'path'=>$path,'sha256'=>$hash,'bytes'=>filesize($real),'status'=>'pending','created_at'=>now(),'updated_at'=>now()]+$meta);
        DB::table('silisda_audit')->insert(['user_id'=>auth()->id(),'action'=>'uploaded','resource'=>'evidence_center','resource_id'=>$doc,'created_at'=>now()]);
        return $doc;
    }
    public static function cleanup(array $written):void { foreach($written as $path) Storage::disk('local')->delete($path); }
}
