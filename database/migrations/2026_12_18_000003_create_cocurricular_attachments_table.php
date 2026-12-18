<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cocurricular_attachments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cocurricular_journal_id')
                ->constrained('cocurricular_journals')
                ->cascadeOnDelete();
            $table->foreignId('uploaded_by')
                ->constrained('users')
                ->restrictOnDelete();
            $table->string('disk', 32)->default('local');
            $table->string('path', 500);
            $table->string('original_name', 255);
            $table->string('mime_type', 100);
            $table->unsignedInteger('size_bytes');
            $table->timestamps();

            $table->index('cocurricular_journal_id', 'ca_journal_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cocurricular_attachments');
    }
};
