<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
 public function up():void {
  Schema::table('silisda_documents',fn(Blueprint $t)=>$t->dropForeign(['village_id']));
  Schema::table('silisda_documents',function(Blueprint $t){
   $t->unsignedBigInteger('village_id')->nullable()->change();
   $t->foreign('village_id')->references('id')->on('villages')->restrictOnDelete();
   $t->foreignId('assignment_id')->nullable()->constrained('silisda_assignments')->restrictOnDelete();
   $t->foreignId('iks_review_id')->nullable()->constrained('silisda_iks_reviews')->restrictOnDelete();
   $t->foreignId('innovation_metric_id')->nullable()->constrained('silisda_innovation_metrics')->restrictOnDelete();
  });
 }
 public function down():void {
  if(DB::table('silisda_documents')->whereNull('village_id')->orWhereNotNull('assignment_id')->orWhereNotNull('iks_review_id')->orWhereNotNull('innovation_metric_id')->exists()) throw new RuntimeException('Rollback akan memutus hubungan bukti laporan. Cadangkan dan migrasikan dokumen dahulu.');
  Schema::table('silisda_documents',fn(Blueprint $t)=>$t->dropForeign(['village_id']));
  Schema::table('silisda_documents',function(Blueprint $t){$t->dropConstrainedForeignId('assignment_id');$t->dropConstrainedForeignId('iks_review_id');$t->dropConstrainedForeignId('innovation_metric_id');$t->unsignedBigInteger('village_id')->nullable(false)->change();$t->foreign('village_id')->references('id')->on('villages')->restrictOnDelete();});
 }
};
