<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::create('silisda_documents',function(Blueprint $t){$t->id();$t->foreignId('village_id')->constrained()->restrictOnDelete();$t->foreignId('record_id')->nullable()->constrained('silisda_records')->restrictOnDelete();$t->foreignId('created_by')->constrained('users')->restrictOnDelete();$t->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();$t->unsignedSmallInteger('year');$t->string('title',200);$t->string('category',30);$t->string('indicator',4)->nullable();$t->string('path')->unique();$t->char('sha256',64);$t->unsignedBigInteger('bytes');$t->string('status',20)->default('pending');$t->string('review_note',500)->nullable();$t->timestamps();$t->unique(['village_id','year','sha256']);});
  Schema::create('silisda_assignments',function(Blueprint $t){$t->id();$t->foreignId('village_id')->constrained()->restrictOnDelete();$t->foreignId('created_by')->constrained('users')->restrictOnDelete();$t->string('title',200);$t->date('duty_date');$t->string('location',250);$t->string('status',20)->default('draft');$t->timestamps();});
  Schema::create('silisda_attendance',function(Blueprint $t){$t->id();$t->foreignId('assignment_id')->constrained('silisda_assignments')->restrictOnDelete();$t->foreignId('member_id')->constrained('members')->restrictOnDelete();$t->foreignId('recorded_by')->constrained('users')->restrictOnDelete();$t->string('presence',12)->default('planned');$t->timestamps();$t->unique(['assignment_id','member_id']);});
  Schema::create('silisda_innovation_metrics',function(Blueprint $t){$t->id();$t->string('metric',40);$t->date('measured_on');$t->decimal('value',14,2);$t->string('source',250);$t->foreignId('created_by')->constrained('users')->restrictOnDelete();$t->timestamps();$t->unique(['metric','measured_on']);});
  Schema::create('silisda_public_reports',function(Blueprint $t){$t->id();$t->foreignId('village_id')->constrained()->restrictOnDelete();$t->char('tracking_hash',64)->unique();$t->string('category',30);$t->text('description');$t->string('status',20)->default('pending');$t->foreignId('record_id')->nullable()->constrained('silisda_records')->restrictOnDelete();$t->timestamps();$t->index(['village_id','status']);});
 }
 public function down():void{foreach(['silisda_public_reports','silisda_innovation_metrics','silisda_attendance','silisda_assignments','silisda_documents'] as $table)Schema::dropIfExists($table);}
};
