<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use App\Support\ExportCleanup;
class CleanupSilisdaExports extends Command {
    protected $signature='silisda:cleanup-exports {--apply : Hapus berkas kedaluwarsa} {--workers-stopped : Konfirmasi semua proses ekspor dihentikan}';
    protected $description='Periksa sisa ekspor privat berumur minimal 24 jam.';
    public function handle(): int {
        if ($this->option('apply') && (!$this->option('workers-stopped') || !app()->isDownForMaintenance())) { $this->error('Wajib mode pemeliharaan dan hentikan seluruh worker serta request ekspor aktif.'); return self::FAILURE; }
        try { $r=ExportCleanup::run(storage_path('app/silisda-exports'),time(),(bool)$this->option('apply')); }
        catch (\RuntimeException $e) { $this->error($e->getMessage()); return self::FAILURE; }
        $this->info(json_encode($r,JSON_THROW_ON_ERROR)); return $r['failed'] ? self::FAILURE : self::SUCCESS;
    }
}
