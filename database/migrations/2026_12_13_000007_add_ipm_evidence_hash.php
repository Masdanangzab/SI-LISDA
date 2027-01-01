<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void { Schema::table('silisda_ipm_evidence',function(Blueprint $t){$t->char('sha256',64)->nullable();}); }
    public function down(): void { Schema::table('silisda_ipm_evidence',function(Blueprint $t){$t->dropColumn('sha256');}); }
};
