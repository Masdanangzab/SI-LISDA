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
    }

    public function down(): void
    {
        Schema::dropIfExists('silisda_record_cadres');
        Schema::dropIfExists('silisda_cadres');
    }
};
