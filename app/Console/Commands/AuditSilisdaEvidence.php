<?php
namespace App\Console\Commands;
use App\Support\EvidenceIntegrity;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Read-only operational audit. Run only from trusted server shell. */
final class AuditSilisdaEvidence extends Command {
    protected $signature = 'silisda:audit-evidence';
    protected $description = 'Periksa integritas Evidence Center dan ketersediaan salinan IPM tanpa mengubah data';
    public function handle(): int {
        $counts = ['center_ok'=>0,'center_failed'=>0,'ipm_link_ok'=>0,'ipm_hash_ok'=>0,'ipm_failed'=>0,'ipm_legacy_unverified'=>0,'ipm_archived'=>0,'ipm_archived_problem'=>0];
        $ipm = Storage::build(['driver'=>'local','root'=>storage_path('app/ipm-private'),'throw'=>true]);
        foreach (DB::table('silisda_documents')->whereNull('purged_at')->select('id','path','sha256','bytes')->lazyById(200) as $doc) {
            $ok = EvidenceIntegrity::stored($doc);
            $counts[$ok?'center_ok':'center_failed']++;
            if (!$ok) $this->warn('Evidence Center ID '.$doc->id.': gagal pemeriksaan');
        }
        foreach (DB::table('silisda_ipm_evidence')->select('id','path','bytes','source_document_id','sha256','superseded_at')->lazyById(200) as $doc) {
            $stream = null;
            try {
                $source = $doc->source_document_id ? DB::table('silisda_documents')->where('id',$doc->source_document_id)->where('status','accepted')->first(['sha256','bytes']) : null;
                $stream = $ipm->readStream($doc->path);
                $state = \App\Support\IpmEvidenceAudit::classify($stream,(int)$doc->bytes,$doc->source_document_id !== null,$source,$doc->sha256);
            } catch (\Exception $e) { $state = 'ipm_failed'; }
            finally { if (is_resource($stream)) fclose($stream); }
            if ($doc->superseded_at !== null) {
                $counts['ipm_archived']++;
                if (!in_array($state,['ipm_link_ok','ipm_hash_ok'],true)) $counts['ipm_archived_problem']++;
                continue;
            }
            $counts[$state]++;
            if (!in_array($state,['ipm_link_ok','ipm_hash_ok'],true)) $this->warn('IPM ID '.$doc->id.': '.$state);
        }
        $this->line(json_encode($counts,JSON_THROW_ON_ERROR));
        return ($counts['center_failed'] || $counts['ipm_failed'] || $counts['ipm_legacy_unverified']) ? self::FAILURE : self::SUCCESS;
    }
}
