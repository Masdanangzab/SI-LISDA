<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::create('silisda_wilayah_corrections',function(Blueprint $t){$t->id();$t->foreignId('village_id')->constrained()->restrictOnDelete();$t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();$t->json('before');$t->json('after');$t->string('reason',500);$t->timestamp('created_at');});}
 public function down():void {Schema::dropIfExists('silisda_wilayah_corrections');}
};
