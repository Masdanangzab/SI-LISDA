<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('silisda_ipm_evidence',function(Blueprint $t){
   $t->timestamp('superseded_at')->nullable();
   $t->unsignedBigInteger('replacement_id')->nullable()->unique();
   $t->index(['report_id','superseded_at']);
  });
 }
 public function down(): void {
  if (\Illuminate\Support\Facades\DB::table('silisda_ipm_evidence')->whereNotNull('superseded_at')->exists()) throw new \RuntimeException('Rollback ditolak: riwayat penggantian tersedia.');
  Schema::table('silisda_ipm_evidence',function(Blueprint $t){
   $t->dropUnique(['replacement_id']); $t->dropIndex(['report_id','superseded_at']); $t->dropColumn(['superseded_at','replacement_id']);
  });
 }
};
