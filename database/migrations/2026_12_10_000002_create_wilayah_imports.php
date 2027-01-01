<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::create('silisda_wilayah_imports',function(Blueprint $t){$t->id();$t->string('source',500);$t->char('sha256',64);$t->timestamp('created_at');});}
 public function down():void {Schema::dropIfExists('silisda_wilayah_imports');}
};
