<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('class_groups', function (Blueprint $table) {
            $table->foreignId('homeroom_teacher_id')
                ->nullable()
                ->after('academic_year_id')
                ->constrained('teachers')
                ->nullOnDelete();
            $table->index('homeroom_teacher_id', 'class_groups_homeroom_teacher_idx');
        });

        Schema::table('schedules', function (Blueprint $table) {
            $table->string('kind', 20)->default('pelajaran')->after('teacher_id');
            $table->unsignedTinyInteger('recurrence_weeks')->default(1)->after('kind');
            $table->date('anchor_date')->nullable()->after('recurrence_weeks');
            $table->foreignId('replaces_schedule_id')
                ->nullable()
                ->after('anchor_date')
                ->constrained('schedules')
                ->nullOnDelete();
            $table->index(['kind', 'active'], 'schedules_kind_active_idx');
        });

        Schema::table('teacher_journals', function (Blueprint $table) {
            $table->string('kind', 20)->default('pelajaran')->after('schedule_id');
            $table->index(['kind', 'date'], 'teacher_journals_kind_date_idx');
        });
    }

    public function down(): void
    {
        Schema::table('teacher_journals', function (Blueprint $table) {
            $table->dropIndex('teacher_journals_kind_date_idx');
            $table->dropColumn('kind');
        });

        Schema::table('schedules', function (Blueprint $table) {
            $table->dropIndex('schedules_kind_active_idx');
            $table->dropConstrainedForeignId('replaces_schedule_id');
            $table->dropColumn(['kind', 'recurrence_weeks', 'anchor_date']);
        });

        Schema::table('class_groups', function (Blueprint $table) {
            $table->dropIndex('class_groups_homeroom_teacher_idx');
            $table->dropConstrainedForeignId('homeroom_teacher_id');
        });
    }
};
