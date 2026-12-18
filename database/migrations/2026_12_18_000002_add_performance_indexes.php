<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teacher_journals', function (Blueprint $table): void {
            $table->index(['kind', 'date', 'teacher_id'], 'tj_kind_date_teacher_idx');
            $table->index(['status', 'date'], 'tj_status_date_idx');
        });

        Schema::table('cocurricular_journals', function (Blueprint $table): void {
            $table->index(['status', 'date'], 'cj_status_date_idx');
        });

        Schema::table('signoff_logs', function (Blueprint $table): void {
            $table->index(['created_at', 'id'], 'signoff_created_id_idx');
        });
    }

    public function down(): void
    {
        Schema::table('signoff_logs', function (Blueprint $table): void {
            $table->dropIndex('signoff_created_id_idx');
        });

        Schema::table('cocurricular_journals', function (Blueprint $table): void {
            $table->dropIndex('cj_status_date_idx');
        });

        Schema::table('teacher_journals', function (Blueprint $table): void {
            $table->dropIndex('tj_status_date_idx');
            $table->dropIndex('tj_kind_date_teacher_idx');
        });
    }
};
