<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('silisda_cadres', function (Blueprint $t) {
            $t->id();
            $t->foreignId('village_id')->constrained('villages')->restrictOnDelete();
            $t->foreignId('posyandu_id')->nullable()->constrained('silisda_posyandu')->nullOnDelete();
            $t->string('name', 150);
            $t->string('gender', 1);
            $t->text('phone')->nullable(); // terenkripsi
            $t->string('sk_number', 150)->nullable();
            $t->date('since')->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
            $t->unique(['village_id', 'name']);
        });
        Schema::create('silisda_record_cadres', function (Blueprint $t) {
            $t->id();
            $t->foreignId('record_id')->constrained('silisda_records')->cascadeOnDelete();
            $t->foreignId('cadre_id')->constrained('silisda_cadres')->restrictOnDelete();
            $t->timestamp('created_at')->nullable();
            $t->unique(['record_id', 'cadre_id']);
        });
        Schema::create('silisda_profile_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $t->text('payload')->nullable(); // terenkripsi, dikosongkan setelah diperiksa
            $t->string('status', 12)->default('menunggu')->index();
            $t->string('note', 300)->nullable();
            $t->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $t->dateTime('decided_at')->nullable();
            $t->timestamps();
        });
        Schema::table('silisda_notifications', function (Blueprint $t) {
            $t->string('link', 200)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('silisda_notifications', fn (Blueprint $t) => $t->dropColumn('link'));
        Schema::dropIfExists('silisda_profile_requests');
        Schema::dropIfExists('silisda_record_cadres');
        Schema::dropIfExists('silisda_cadres');
    }
};
