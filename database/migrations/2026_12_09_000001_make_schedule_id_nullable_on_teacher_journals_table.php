<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teacher_journals', function (Blueprint $table) {
            $table->dropForeign(['schedule_id']);
        });

        Schema::table('teacher_journals', function (Blueprint $table) {
            $table->unsignedBigInteger('schedule_id')->nullable()->change();
            $table->foreign('schedule_id')->references('id')->on('schedules')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('teacher_journals', function (Blueprint $table) {
            $table->dropForeign(['schedule_id']);
        });

        Schema::table('teacher_journals', function (Blueprint $table) {
            $table->unsignedBigInteger('schedule_id')->nullable(false)->change();
            $table->foreign('schedule_id')->references('id')->on('schedules')->restrictOnDelete();
        });
    }
};
