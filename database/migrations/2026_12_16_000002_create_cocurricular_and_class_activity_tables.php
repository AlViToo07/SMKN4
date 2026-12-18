<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cocurricular_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('semester_id')->constrained()->restrictOnDelete();
            $table->string('series_key', 64)->nullable();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->string('mode', 30)->default('dalam_sekolah');
            $table->string('location', 200)->nullable();
            $table->date('date');
            $table->date('original_date')->nullable();
            $table->time('starts_at');
            $table->time('ends_at');
            $table->string('status', 30)->default('planned');
            $table->text('cancel_reason')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['date', 'status'], 'cocurricular_sessions_date_status_idx');
            $table->index('series_key', 'cocurricular_sessions_series_idx');
        });

        Schema::create('cocurricular_session_class_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')->constrained('cocurricular_sessions')->cascadeOnDelete();
            $table->foreignId('class_group_id')->constrained('class_groups')->restrictOnDelete();
            $table->unsignedInteger('participant_count')->nullable();
            $table->timestamps();

            $table->unique(['session_id', 'class_group_id'], 'cocurricular_sess_cg_unique');
        });

        Schema::create('cocurricular_session_facilitators', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')->constrained('cocurricular_sessions')->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained('teachers')->restrictOnDelete();
            $table->string('role', 20)->default('pendamping');
            $table->timestamps();

            $table->unique(['session_id', 'teacher_id'], 'cocurricular_sess_teacher_unique');
        });

        Schema::create('cocurricular_journals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')->unique()->constrained('cocurricular_sessions')->restrictOnDelete();
            $table->foreignId('teacher_id')->constrained('teachers')->restrictOnDelete();
            $table->string('title', 200);
            $table->date('date');
            $table->time('starts_at');
            $table->time('ends_at');
            $table->string('mode', 30);
            $table->string('location', 200)->nullable();
            $table->json('class_group_names');
            $table->json('facilitator_names');
            $table->text('activity')->nullable();
            $table->text('outcome')->nullable();
            $table->text('obstacles')->nullable();
            $table->unsignedInteger('participant_count_actual')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 30)->default('draft');
            $table->timestamp('signed_at')->nullable();
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('validated_at')->nullable();
            $table->text('validation_note')->nullable();
            $table->timestamps();

            $table->index(['date', 'status'], 'cocurricular_journals_date_status_idx');
        });

        Schema::table('teacher_journals', function (Blueprint $table) {
            $table->foreignId('cocurricular_session_id')
                ->nullable()
                ->after('session_status')
                ->constrained('cocurricular_sessions')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('teacher_journals', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cocurricular_session_id');
        });

        Schema::dropIfExists('cocurricular_journals');
        Schema::dropIfExists('cocurricular_session_facilitators');
        Schema::dropIfExists('cocurricular_session_class_groups');
        Schema::dropIfExists('cocurricular_sessions');
    }
};
