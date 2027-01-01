<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('silisda_cases', function (Blueprint $t) {
            $t->id();
            $t->string('case_no', 30)->nullable()->unique();
            $t->foreignId('village_id')->constrained('villages');
            $t->foreignId('record_id')->nullable()->constrained('silisda_records')->nullOnDelete();
            $t->string('category', 40);
            $t->string('regulation', 250);
            $t->string('subject_type', 20);
            $t->text('subject')->nullable(); // terenkripsi
            $t->string('location', 250);
            $t->decimal('lat', 10, 7)->nullable();
            $t->decimal('lon', 10, 7)->nullable();
            $t->text('description');
            $t->date('found_on')->index();
            $t->string('stage', 20)->default('temuan')->index();
            $t->date('due_on')->nullable()->index();
            $t->string('outcome', 20)->nullable();
            $t->date('closed_on')->nullable();
            $t->unsignedInteger('served')->nullable();
            $t->foreignId('created_by')->constrained('users');
            $t->timestamps();
        });
        Schema::create('silisda_case_steps', function (Blueprint $t) {
            $t->id();
            $t->foreignId('case_id')->constrained('silisda_cases')->cascadeOnDelete();
            $t->string('stage', 20);
            $t->date('step_on');
            $t->date('due_on')->nullable();
            $t->string('letter_no', 120)->nullable();
            $t->string('note', 1000);
            $t->foreignId('user_id')->constrained('users');
            $t->timestamp('created_at');
        });
        Schema::create('silisda_articles', function (Blueprint $t) {
            $t->id();
            $t->string('slug', 120)->unique();
            $t->string('title', 150);
            $t->string('category', 40);
            $t->string('summary', 250);
            $t->text('body');
            $t->timestamp('published_at')->nullable()->index();
            $t->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
        Schema::table('silisda_documents', function (Blueprint $t) {
            $t->foreignId('case_id')->nullable()->constrained('silisda_cases')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('silisda_documents', fn (Blueprint $t) => $t->dropConstrainedForeignId('case_id'));
        Schema::dropIfExists('silisda_articles');
        Schema::dropIfExists('silisda_case_steps');
        Schema::dropIfExists('silisda_cases');
    }
};
