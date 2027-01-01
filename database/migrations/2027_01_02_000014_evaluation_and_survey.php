<?php

use App\Support\Phone;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('silisda_participants', function (Blueprint $t) {
            $t->unsignedTinyInteger('score_before')->nullable();
            $t->unsignedTinyInteger('score_after')->nullable();
            $t->string('evaluation_note', 300)->nullable();
        });
        Schema::create('silisda_surveys', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            // Triwulan pengisian, misalnya 2027-T1. Satu akun satu jawaban per triwulan.
            $t->char('period', 7);
            $t->string('role', 20);
            $t->unsignedTinyInteger('ease');
            $t->unsignedTinyInteger('speed');
            $t->unsignedTinyInteger('clarity');
            $t->unsignedTinyInteger('benefit');
            $t->string('comment', 500)->nullable();
            $t->timestamps();
            $t->unique(['user_id', 'period']);
            $t->index('period');
        });
        // Skala Likert IPM: k dan dasarnya diisi petugas dari petunjuk resmi, tidak ditebak aplikasi.
        Schema::table('silisda_ipm_reports', function (Blueprint $t) {
            $t->unsignedTinyInteger('likert_max')->nullable();
            $t->string('likert_source', 250)->nullable();
        });
        Schema::table('silisda_ipm_answers', fn (Blueprint $t) => $t->decimal('likert', 5, 2)->nullable());
        $this->indexPhones();
    }

    /**
     * Anggota dari RC22 menyimpan nomor telepon tanpa indeks sehingga pesan WhatsApp mereka tidak dikenali.
     * Nomor yang tidak sah atau dipakai dua anggota dibiarkan kosong agar diperbaiki lewat formulir anggota.
     */
    private function indexPhones(): void
    {
        DB::table('members')->whereNotNull('phone')->whereNull('phone_hash')->orderBy('id')->chunkById(200, function ($rows) {
            foreach ($rows as $m) {
                try {
                    $phone = Phone::normalize(Crypt::decryptString($m->phone));
                } catch (DecryptException) {
                    continue;
                }
                $hash = $phone ? Phone::digest($phone) : null;
                if ($hash && ! DB::table('members')->where('phone_hash', $hash)->exists()) {
                    DB::table('members')->where('id', $m->id)->update(['phone' => Crypt::encryptString($phone), 'phone_hash' => $hash, 'wa_registered_at' => now()]);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('silisda_ipm_answers', fn (Blueprint $t) => $t->dropColumn('likert'));
        Schema::table('silisda_ipm_reports', fn (Blueprint $t) => $t->dropColumn(['likert_max', 'likert_source']));
        Schema::dropIfExists('silisda_surveys');
        Schema::table('silisda_participants', fn (Blueprint $t) => $t->dropColumn(['score_before', 'score_after', 'evaluation_note']));
    }
};
