<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('districts',function(Blueprint $t){$t->id();$t->string('code',30)->unique();$t->string('name',150);$t->timestamps();});
  Schema::create('villages',function(Blueprint $t){$t->id();$t->foreignId('district_id')->constrained()->restrictOnDelete();$t->string('code',30)->unique();$t->string('name',150);$t->string('type',15);$t->timestamps();});
  Schema::table('users',function(Blueprint $t){$t->string('role',25)->default('unassigned');$t->boolean('active')->default(false);$t->foreignId('district_id')->nullable()->constrained()->restrictOnDelete();$t->foreignId('village_id')->nullable()->constrained()->restrictOnDelete();});
  Schema::create('members',function(Blueprint $t){$t->id();$t->foreignId('village_id')->constrained()->restrictOnDelete();$t->string('name',150);$t->text('nik');$t->char('nik_hash',64)->unique();$t->string('gender',1);$t->date('birth_date')->nullable();$t->date('appointed_on')->nullable();$t->text('address')->nullable();$t->text('phone')->nullable();$t->string('position',100)->nullable();$t->string('sk_number',150)->nullable();$t->boolean('active')->default(true);$t->uuid('card_token')->unique();$t->timestamps();});
  Schema::create('silisda_records',function(Blueprint $t){$t->id();$t->foreignId('village_id')->constrained()->restrictOnDelete();$t->string('module',25);$t->string('title',200);$t->date('record_date');$t->json('details');$t->timestamp('archived_at')->nullable();$t->timestamps();$t->index(['module','village_id','archived_at']);});
  Schema::create('silisda_audit',function(Blueprint $t){$t->id();$t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();$t->string('action',60);$t->string('resource',50);$t->unsignedBigInteger('resource_id')->nullable();$t->timestamp('created_at');$t->index(['resource','resource_id']);});
 }
 public function down(): void {Schema::dropIfExists('silisda_audit');Schema::dropIfExists('silisda_records');Schema::dropIfExists('members');Schema::table('users',function(Blueprint $t){$t->dropConstrainedForeignId('village_id');$t->dropConstrainedForeignId('district_id');$t->dropColumn(['role','active']);});Schema::dropIfExists('villages');Schema::dropIfExists('districts');}
};
