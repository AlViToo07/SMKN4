<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('weekly_attendance_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_group_id')->constrained()->restrictOnDelete();
            $table->date('week_start');
            $table->date('week_end');
            $table->string('status', 30)->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->unique(['class_group_id', 'week_start']);
        });

        Schema::create('daily_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_group_id')->constrained()->restrictOnDelete();
            $table->foreignId('weekly_review_id')->nullable()->constrained('weekly_attendance_reviews')->nullOnDelete();
            $table->foreignId('responsible_teacher_id')->nullable()->constrained('teachers')->nullOnDelete();
            $table->date('date');
            $table->string('status', 30)->default('draft');
            $table->timestamp('signed_at')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->unique(['class_group_id', 'date']);
        });

        Schema::create('attendance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('daily_attendance_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->restrictOnDelete();
            $table->char('status', 1);
            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->unique(['daily_attendance_id', 'student_id']);
            $table->index(['student_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_records');
        Schema::dropIfExists('daily_attendances');
        Schema::dropIfExists('weekly_attendance_reviews');
    }
};
