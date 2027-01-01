<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom TIMESTAMP dan detik Unix 32-bit pada MySQL/MariaDB berhenti di 19 Januari 2038.
 * Diubah menjadi DATETIME dan BIGINT agar aplikasi dapat dipakai seterusnya; nilai yang tersimpan tidak berubah.
 */
return new class extends Migration
{
    private const SECONDS = ['cache' => ['expiration'], 'cache_locks' => ['expiration'], 'sessions' => ['last_activity'], 'jobs' => ['reserved_at', 'available_at', 'created_at'], 'job_batches' => ['cancelled_at', 'created_at', 'finished_at']];

    public function up(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }
        $g = DB::getQueryGrammar();
        foreach (Schema::getTableListing(DB::getDatabaseName(), false) as $table) {
            $set = [];
            foreach (Schema::getColumns($table) as $c) {
                $null = $c['nullable'] ? ' NULL' : ' NOT NULL';
                if ($c['type_name'] === 'timestamp') {
                    $now = stripos((string) $c['default'], 'current_timestamp') !== false ? ' DEFAULT CURRENT_TIMESTAMP' : '';
                    $set[] = 'MODIFY '.$g->wrap($c['name']).' DATETIME'.$null.$now;
                } elseif (in_array($c['name'], self::SECONDS[$table] ?? [], true) && $c['type_name'] === 'int') {
                    $set[] = 'MODIFY '.$g->wrap($c['name']).' BIGINT'.$null;
                }
            }
            if ($set) {
                DB::statement('ALTER TABLE '.$g->wrapTable($table).' '.implode(', ', $set));
            }
        }
    }

    public function down(): void
    {
        // Tidak dikembalikan: tanggal setelah 2038 akan hilang.
    }
};
