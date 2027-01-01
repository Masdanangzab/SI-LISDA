<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kotak masuk tahan-ulang: satu baris per wamid, dijamin oleh unique index.
        Schema::create('silisda_wa_messages', function (Blueprint $t) {
            $t->id();
            $t->char('message_hash', 64)->unique();
            $t->char('sender_hash', 64);
            $t->string('type', 20);
            $t->text('payload')->nullable();
            $t->unsignedBigInteger('sent_ts');
            $t->string('status', 12)->default('diterima');
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->string('error', 200)->nullable();
            $t->foreignId('record_id')->nullable()->constrained('silisda_records')->nullOnDelete();
            $t->dateTime('received_at');
            $t->dateTime('processed_at')->nullable();
            $t->index(['sender_hash', 'status', 'sent_ts'], 'wa_msg_queue');
            $t->index(['status', 'received_at']);
        });
        Schema::create('silisda_wa_sessions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('member_id')->unique()->constrained('members')->cascadeOnDelete();
            $t->string('state', 20);
            $t->text('draft');
            $t->uuid('draft_uuid');
            $t->dateTime('expires_at');
            $t->timestamps();
        });
        Schema::create('silisda_wa_media', function (Blueprint $t) {
            $t->id();
            $t->foreignId('member_id')->constrained('members')->restrictOnDelete();
            $t->uuid('draft_uuid');
            $t->foreignId('record_id')->nullable()->constrained('silisda_records')->nullOnDelete();
            $t->string('media_id', 191);
            $t->char('dedupe', 64)->unique();
            $t->string('status', 12)->default('menunggu');
            $t->string('path')->nullable();
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->string('error', 200)->nullable();
            $t->timestamps();
            $t->index('draft_uuid');
            $t->index('status');
        });
        Schema::create('silisda_wa_outbox', function (Blueprint $t) {
            $t->id();
            $t->char('dedupe', 64)->unique();
            $t->text('payload')->nullable();
            $t->string('status', 12)->default('antre');
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->string('error', 200)->nullable();
            $t->dateTime('created_at');
            $t->dateTime('sent_at')->nullable();
            $t->index('status');
        });
    }

    public function down(): void
    {
        foreach (['silisda_wa_outbox', 'silisda_wa_media', 'silisda_wa_sessions', 'silisda_wa_messages'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
