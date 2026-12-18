<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cocurricular_activities', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('mode', 30)->default('luar_sekolah');
            $table->string('default_location', 200)->nullable();
            $table->text('description')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('cocurricular_sessions', function (Blueprint $table) {
            $table->foreignId('cocurricular_activity_id')
                ->nullable()
                ->after('semester_id')
                ->constrained('cocurricular_activities')
                ->nullOnDelete();
        });

        Schema::create('cocurricular_journal_class_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_id')->constrained('cocurricular_journals')->cascadeOnDelete();
            $table->foreignId('class_group_id')->constrained('class_groups')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['journal_id', 'class_group_id'], 'cocurricular_journal_cg_unique');
        });

        Schema::table('cocurricular_journals', function (Blueprint $table) {
            $table->dropForeign(['session_id']);
            $table->dropUnique('cocurricular_journals_session_id_unique');
        });

        Schema::table('cocurricular_journals', function (Blueprint $table) {
            $table->foreignId('session_id')->nullable()->change();
            $table->foreign('session_id')->references('id')->on('cocurricular_sessions')->nullOnDelete();
            $table->foreignId('cocurricular_activity_id')
                ->nullable()
                ->after('session_id')
                ->constrained('cocurricular_activities')
                ->nullOnDelete();
            $table->foreignId('semester_id')
                ->nullable()
                ->after('cocurricular_activity_id')
                ->constrained('semesters')
                ->nullOnDelete();
            $table->string('facilitator_role', 30)->default('pendamping')->after('teacher_id');

            $table->unique(['session_id', 'teacher_id'], 'cocurricular_journals_session_teacher_unique');
        });
    }

    public function down(): void
    {
        Schema::table('cocurricular_journals', function (Blueprint $table) {
            $table->dropUnique('cocurricular_journals_session_teacher_unique');
            $table->dropForeign(['session_id']);
            $table->dropConstrainedForeignId('cocurricular_activity_id');
            $table->dropConstrainedForeignId('semester_id');
            $table->dropColumn('facilitator_role');
        });

        Schema::table('cocurricular_journals', function (Blueprint $table) {
            $table->foreignId('session_id')->nullable(false)->change();
            $table->foreign('session_id')->references('id')->on('cocurricular_sessions')->restrictOnDelete();
            $table->unique('session_id', 'cocurricular_journals_session_id_unique');
        });

        Schema::dropIfExists('cocurricular_journal_class_groups');

        Schema::table('cocurricular_sessions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cocurricular_activity_id');
        });

        Schema::dropIfExists('cocurricular_activities');
    }
};
