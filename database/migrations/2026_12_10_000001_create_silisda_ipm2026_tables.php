<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('silisda_ipm_reports', function (Blueprint $t) {
            $t->id(); $t->unsignedSmallInteger('year')->unique(); $t->string('instrument_version',30);
            $t->json('instrument_snapshot'); $t->string('status',20)->default('draft');
            $t->string('submitted_by',191)->nullable(); $t->timestamps();
        });
        Schema::create('silisda_ipm_answers', function (Blueprint $t) {
            $t->id(); $t->foreignId('report_id')->constrained('silisda_ipm_reports')->cascadeOnDelete();
            $t->string('indicator',4); $t->string('answer',12); $t->unsignedInteger('frequency')->nullable();
            $t->text('notes')->nullable(); $t->timestamps(); $t->unique(['report_id','indicator']);
        });
        Schema::create('silisda_ipm_evidence', function (Blueprint $t) {
            $t->id(); $t->foreignId('report_id')->constrained('silisda_ipm_reports')->cascadeOnDelete();
            $t->string('indicator',4); $t->string('path')->unique(); $t->string('original_name');
            $t->string('mime',120); $t->unsignedBigInteger('bytes'); $t->string('uploaded_by',191); $t->timestamps();
            $t->index(['report_id','indicator']);
        });
        Schema::create('silisda_ipm_audit', function (Blueprint $t) {
            $t->id(); $t->foreignId('report_id')->constrained('silisda_ipm_reports')->cascadeOnDelete();
            $t->string('actor',191); $t->string('action',32); $t->json('details'); $t->timestamp('created_at');
        });
    }
    public function down(): void {
        Schema::dropIfExists('silisda_ipm_audit'); Schema::dropIfExists('silisda_ipm_evidence');
        Schema::dropIfExists('silisda_ipm_answers'); Schema::dropIfExists('silisda_ipm_reports');
    }
};
