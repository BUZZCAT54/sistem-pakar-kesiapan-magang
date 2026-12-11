<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expert_validations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluation_id')->constrained('evaluations')->cascadeOnDelete();
            $table->foreignId('expert_id')->constrained('users')->restrictOnDelete();
            $table->string('expert_category');
            $table->boolean('is_expert_locked')->default(true);
            $table->text('discrepancy_notes')->nullable();
            $table->enum('validation_status', ['pending_discrepancy_notes', 'completed'])
                ->default('completed')
                ->index();
            $table->timestamps();

            $table->unique(['evaluation_id', 'expert_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expert_validations');
    }
};
