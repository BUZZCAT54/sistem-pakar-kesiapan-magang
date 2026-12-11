<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evidences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('indicator_id')->constrained('indicators')->restrictOnDelete();
            $table->string('file_path')->nullable();
            $table->string('file_url', 2048)->nullable();
            $table->string('original_filename')->nullable();
            $table->string('mime_type', 127)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->text('student_notes')->nullable();
            $table->text('notes')->nullable();
            $table->enum('status', ['belum_tersedia', 'belum_diverifikasi', 'terverifikasi'])
                ->default('belum_tersedia')
                ->index();
            $table->unsignedTinyInteger('score')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'indicator_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evidences');
    }
};
