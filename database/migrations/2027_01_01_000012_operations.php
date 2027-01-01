<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('silisda_documents', fn (Blueprint $t) => $t->dropForeign(['created_by']));
        Schema::table('silisda_documents', function (Blueprint $t) {
            $t->unsignedBigInteger('created_by')->nullable()->change();
            $t->foreign('created_by')->references('id')->on('users')->restrictOnDelete();
            $t->foreignId('member_id')->nullable()->constrained('members')->restrictOnDelete();
            $t->string('source', 12)->default('web');
            $t->dateTime('captured_at')->nullable();
            $t->decimal('lat', 10, 7)->nullable();
            $t->decimal('lon', 10, 7)->nullable();
            $t->dateTime('purged_at')->nullable();
            $t->string('purge_reason', 300)->nullable();
        });
        // Peserta kegiatan/pelatihan: satu tabel untuk riwayat kegiatan, absensi, dan sertifikat.
        Schema::create('silisda_participants', function (Blueprint $t) {
            $t->id();
            $t->foreignId('record_id')->constrained('silisda_records')->cascadeOnDelete();
            $t->foreignId('member_id')->constrained('members')->restrictOnDelete();
            $t->string('presence', 12)->default('hadir');
            $t->string('competency', 150)->nullable();
            $t->string('certificate_no', 60)->nullable()->unique();
            $t->date('valid_until')->nullable();
            $t->timestamps();
            $t->unique(['record_id', 'member_id']);
        });
        Schema::create('silisda_asset_moves', function (Blueprint $t) {
            $t->id();
            $t->foreignId('record_id')->constrained('silisda_records')->cascadeOnDelete();
            $t->string('kind', 20);
            $t->unsignedInteger('quantity');
            $t->date('moved_on');
            $t->foreignId('to_village_id')->nullable()->constrained('villages')->restrictOnDelete();
            $t->foreignId('member_id')->nullable()->constrained('members')->restrictOnDelete();
            $t->string('note', 500)->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('silisda_schedules', function (Blueprint $t) {
            $t->id();
            $t->foreignId('village_id')->constrained()->restrictOnDelete();
            $t->string('kind', 12);
            $t->foreignId('record_id')->nullable()->constrained('silisda_records')->cascadeOnDelete();
            $t->foreignId('posyandu_id')->nullable()->constrained('silisda_posyandu')->cascadeOnDelete();
            $t->string('title', 150);
            $t->unsignedTinyInteger('weekday')->nullable();
            $t->date('on_date')->nullable();
            $t->time('start_time');
            $t->time('end_time');
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('silisda_schedule_members', function (Blueprint $t) {
            $t->foreignId('schedule_id')->constrained('silisda_schedules')->cascadeOnDelete();
            $t->foreignId('member_id')->constrained('members')->restrictOnDelete();
            $t->primary(['schedule_id', 'member_id']);
        });
        Schema::create('silisda_positions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('village_id')->constrained()->restrictOnDelete();
            $t->foreignId('member_id')->nullable()->constrained('members')->restrictOnDelete();
            $t->string('holder_name', 150);
            $t->string('title', 40);
            $t->string('duty_area', 200)->nullable();
            $t->string('sk_number', 150)->nullable();
            $t->date('start_on');
            $t->date('end_on')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['village_id', 'end_on']);
        });
        Schema::table('silisda_assignments', function (Blueprint $t) {
            $t->string('spt_no', 100)->nullable();
            $t->string('kind', 12)->default('tugas');
            $t->time('start_time')->nullable();
            $t->time('end_time')->nullable();
            $t->decimal('lat', 10, 7)->nullable();
            $t->decimal('lon', 10, 7)->nullable();
            $t->string('instruction', 1000)->nullable();
            $t->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
        });
        Schema::table('silisda_attendance', function (Blueprint $t) {
            $t->dateTime('checkin_at')->nullable();
            $t->decimal('lat', 10, 7)->nullable();
            $t->decimal('lon', 10, 7)->nullable();
        });
        Schema::create('silisda_index_configs', function (Blueprint $t) {
            $t->id();
            $t->string('version', 30)->unique();
            $t->json('weights');
            $t->string('status', 12)->default('draft');
            $t->string('note', 500)->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->dateTime('approved_at')->nullable();
            $t->timestamps();
        });
        Schema::create('silisda_targets', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('year');
            $t->string('metric', 40);
            $t->unsignedInteger('target');
            $t->string('basis', 300);
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['year', 'metric']);
        });
        Schema::create('silisda_notifications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('record_id')->nullable()->constrained('silisda_records')->cascadeOnDelete();
            $t->string('level', 10)->default('info');
            $t->string('title', 200);
            $t->dateTime('read_at')->nullable();
            $t->dateTime('created_at');
            $t->index(['user_id', 'read_at']);
        });
        Schema::table('silisda_public_reports', function (Blueprint $t) {
            $t->string('ticket', 30)->nullable()->unique();
            $t->text('contact')->nullable();
            $t->decimal('lat', 10, 7)->nullable();
            $t->decimal('lon', 10, 7)->nullable();
            $t->string('photo_path')->nullable();
            $t->char('photo_sha256', 64)->nullable();
            $t->unsignedBigInteger('photo_bytes')->nullable();
        });
        Schema::table('villages', fn (Blueprint $t) => $t->boolean('active')->default(true));
    }

    public function down(): void
    {
        throw new RuntimeException('Rollback skema v3.0 dilakukan dengan memulihkan backup; lihat ROLLBACK_GUIDE.md.');
    }
};
