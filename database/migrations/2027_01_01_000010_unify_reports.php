<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Satu tabel laporan untuk kanal web, PWA, API, dan WhatsApp. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('silisda_posyandu', function (Blueprint $t) {
            $t->id();
            $t->foreignId('village_id')->constrained()->restrictOnDelete();
            $t->string('name', 150);
            $t->string('address', 250)->nullable();
            $t->decimal('lat', 10, 7)->nullable();
            $t->decimal('lon', 10, 7)->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
            $t->unique(['village_id', 'name']);
        });

        Schema::table('silisda_records', function (Blueprint $t) {
            $t->string('report_no', 40)->nullable()->unique();
            $t->string('source', 12)->default('web');
            $t->string('category', 40)->nullable();
            $t->foreignId('member_id')->nullable()->constrained('members')->restrictOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->dateTime('occurred_at')->nullable();
            $t->unsignedInteger('personnel')->nullable();
            $t->decimal('lat', 10, 7)->nullable();
            $t->decimal('lon', 10, 7)->nullable();
            $t->string('loc_source', 30)->nullable();
            $t->dateTime('loc_received_at')->nullable();
            $t->string('loc_flag', 20)->nullable();
            $t->string('priority', 10)->nullable();
            $t->string('handling_status', 20)->nullable();
            $t->string('verify_status', 15)->default('menunggu');
            $t->foreignId('verified_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->dateTime('verified_at')->nullable();
            $t->string('verify_note', 500)->nullable();
            $t->uuid('client_uuid')->nullable()->unique();
            $t->foreignId('post_id')->nullable()->constrained('silisda_records')->restrictOnDelete();
            $t->foreignId('posyandu_id')->nullable()->constrained('silisda_posyandu')->restrictOnDelete();
            $t->text('reporter')->nullable();
            $t->index(['verify_status', 'record_date'], 'rec_verify_date');
            $t->index(['village_id', 'record_date'], 'rec_village_date');
        });

        Schema::create('silisda_record_links', function (Blueprint $t) {
            $t->id();
            $t->foreignId('record_id')->constrained('silisda_records')->cascadeOnDelete();
            $t->string('module', 25);
            $t->unique(['record_id', 'module']);
            $t->index('module');
        });

        Schema::create('silisda_record_revisions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('record_id')->constrained('silisda_records')->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('member_id')->nullable()->constrained('members')->nullOnDelete();
            $t->string('action', 30);
            $t->json('changes')->nullable();
            $t->string('note', 500)->nullable();
            $t->dateTime('created_at');
        });

        Schema::create('silisda_followups', function (Blueprint $t) {
            $t->id();
            $t->foreignId('record_id')->constrained('silisda_records')->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('status', 20);
            $t->string('note', 1000);
            $t->string('agency', 150)->nullable();
            $t->dateTime('created_at');
        });

        Schema::create('silisda_sequences', function (Blueprint $t) {
            $t->string('name', 40)->primary();
            $t->unsignedBigInteger('value')->default(0);
        });

        $this->backfill();
    }

    /** Laporan lama tetap ada; aduan yang sudah diverifikasi mempertahankan statusnya. */
    private function backfill(): void
    {
        $max = [];
        DB::table('silisda_records')->orderBy('id')->chunkById(200, function ($rows) use (&$max) {
            foreach ($rows as $row) {
                $details = json_decode($row->details, true) ?? [];
                $year = substr((string) $row->record_date, 0, 4);
                $max[$year] = ($max[$year] ?? 0) + 1;
                DB::table('silisda_records')->where('id', $row->id)->update([
                    'report_no' => sprintf('SL-%s-%06d', $year, $max[$year]),
                    'verify_status' => $row->module === 'aduan' ? ($details['verifikasi'] ?? 'menunggu') : 'menunggu',
                    'handling_status' => match ($row->module) {
                        'kedaruratan' => $details['status'] ?? 'tercatat',
                        'aduan' => 'tercatat',
                        default => null,
                    },
                    'lat' => $details['lat'] ?? null,
                    'lon' => $details['lon'] ?? null,
                    'loc_source' => isset($details['lat']) ? 'data_lama' : null,
                    'personnel' => $details['peserta'] ?? null,
                ]);
            }
        });
        foreach ($max as $year => $value) {
            DB::table('silisda_sequences')->insert(['name' => 'report:'.$year, 'value' => $value]);
        }
    }

    public function down(): void
    {
        if (DB::table('silisda_records')->whereNotNull('member_id')->orWhere('source', '<>', 'web')->exists()) {
            throw new RuntimeException('Rollback ditolak: sudah ada laporan anggota. Pulihkan dari backup.');
        }
        Schema::dropIfExists('silisda_sequences');
        Schema::dropIfExists('silisda_followups');
        Schema::dropIfExists('silisda_record_revisions');
        Schema::dropIfExists('silisda_record_links');
        Schema::table('silisda_records', function (Blueprint $t) {
            foreach (['member_id', 'created_by', 'verified_by', 'post_id', 'posyandu_id'] as $c) {
                $t->dropForeign([$c]);
            }
            $t->dropIndex('rec_verify_date');
            $t->dropIndex('rec_village_date');
            $t->dropUnique(['report_no']);
            $t->dropUnique(['client_uuid']);
        });
        Schema::table('silisda_records', function (Blueprint $t) {
            $t->dropColumn(['report_no', 'source', 'category', 'member_id', 'created_by', 'occurred_at', 'personnel', 'lat', 'lon', 'loc_source', 'loc_received_at', 'loc_flag', 'priority', 'handling_status', 'verify_status', 'verified_by', 'verified_at', 'verify_note', 'client_uuid', 'post_id', 'posyandu_id', 'reporter']);
        });
        Schema::dropIfExists('silisda_posyandu');
    }
};
