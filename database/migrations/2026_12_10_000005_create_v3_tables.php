<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
 Schema::table('silisda_ipm_evidence',function(Blueprint $t){$t->foreignId('source_document_id')->nullable()->constrained('silisda_documents')->restrictOnDelete();$t->unique(['report_id','source_document_id'],'ipm_source_unique');});
 Schema::create('silisda_iks_reviews',function(Blueprint $t){$t->id();$t->foreignId('village_id')->constrained()->restrictOnDelete();$t->date('period');$t->string('rubric',30);$t->json('measures');$t->string('status',20)->default('submitted');$t->foreignId('created_by')->constrained('users')->restrictOnDelete();$t->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();$t->string('review_note',500)->nullable();$t->timestamps();$t->unique(['village_id','period','rubric']);});
 Schema::create('silisda_alerts',function(Blueprint $t){$t->id();$t->foreignId('village_id')->constrained()->restrictOnDelete();$t->date('snapshot_date');$t->string('kind',40);$t->unsignedInteger('quantity');$t->timestamps();$t->unique(['village_id','snapshot_date','kind']);});
 Schema::create('silisda_teams',function(Blueprint $t){$t->id();$t->foreignId('village_id')->constrained()->restrictOnDelete();$t->string('kind',40);$t->string('label',100);$t->timestamps();$t->unique(['village_id','kind']);});
 Schema::create('silisda_team_members',function(Blueprint $t){$t->id();$t->foreignId('team_id')->constrained('silisda_teams')->restrictOnDelete();$t->foreignId('member_id')->constrained('members')->restrictOnDelete()->unique();$t->string('position',20);$t->timestamps();});
 }
 public function down():void{Schema::table('silisda_ipm_evidence',function(Blueprint $t){$t->dropUnique('ipm_source_unique');$t->dropConstrainedForeignId('source_document_id');});foreach(['silisda_team_members','silisda_teams','silisda_alerts','silisda_iks_reviews'] as $table)Schema::dropIfExists($table);}
};
