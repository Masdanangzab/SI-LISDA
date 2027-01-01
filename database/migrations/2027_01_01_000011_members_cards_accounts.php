<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $t) {
            $t->string('reg_no', 40)->nullable()->unique();
            $t->string('birth_place', 100)->nullable();
            $t->string('education', 30)->nullable();
            $t->string('occupation', 100)->nullable();
            $t->string('photo_path')->nullable();
            $t->char('phone_hash', 64)->nullable()->unique();
            $t->dateTime('wa_registered_at')->nullable();
        });
        Schema::table('users', function (Blueprint $t) {
            $t->foreignId('member_id')->nullable()->unique()->constrained('members')->restrictOnDelete();
            $t->text('totp_secret')->nullable();
            $t->dateTime('totp_enabled_at')->nullable();
            $t->unsignedBigInteger('totp_last_step')->nullable();
            $t->boolean('must_change_password')->default(false);
            $t->dateTime('last_login_at')->nullable();
        });
        Schema::create('silisda_member_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('member_id')->constrained('members')->restrictOnDelete();
            $t->string('kind', 25);
            $t->string('title', 200);
            $t->date('event_date');
            $t->string('number', 150)->nullable();
            $t->string('note', 1000)->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['member_id', 'kind']);
        });
        Schema::create('silisda_cards', function (Blueprint $t) {
            $t->id();
            $t->foreignId('member_id')->constrained('members')->restrictOnDelete();
            $t->string('card_no', 40)->unique();
            $t->uuid('token')->unique();
            $t->date('issued_on');
            $t->date('valid_until');
            $t->string('status', 12)->default('aktif');
            $t->dateTime('revoked_at')->nullable();
            $t->string('revoked_reason', 300)->nullable();
            $t->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['member_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('silisda_cards');
        Schema::dropIfExists('silisda_member_events');
        Schema::table('users', fn (Blueprint $t) => $t->dropForeign(['member_id']));
        Schema::table('users', function (Blueprint $t) {
            $t->dropUnique(['member_id']);
            $t->dropColumn(['member_id', 'totp_secret', 'totp_enabled_at', 'totp_last_step', 'must_change_password', 'last_login_at']);
        });
        Schema::table('members', function (Blueprint $t) {
            $t->dropUnique(['reg_no']);
            $t->dropUnique(['phone_hash']);
            $t->dropColumn(['reg_no', 'birth_place', 'education', 'occupation', 'photo_path', 'phone_hash', 'wa_registered_at']);
        });
    }
};
