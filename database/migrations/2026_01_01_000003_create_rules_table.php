<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rules', function (Blueprint $table) {
            $table->id();
            $table->string('rule_code', 32);
            $table->string('version', 32)->default('v1.0')->index();
            $table->enum('rule_type', ['gate', 'category', 'recommendation'])->index();
            $table->unsignedInteger('priority')->index();
            $table->json('condition_json');
            $table->string('conclusion_category');
            $table->string('conclusion_detail')->nullable();
            $table->boolean('is_active')->default(false)->index();
            $table->boolean('is_frozen')->default(false)->index();
            $table->timestamp('frozen_at')->nullable();
            $table->foreignId('approved_by_expert_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('expert_approval_notes')->nullable();
            $table->timestamp('expert_approved_at')->nullable();
            $table->timestamps();

            $table->unique(['version', 'rule_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rules');
    }
};
