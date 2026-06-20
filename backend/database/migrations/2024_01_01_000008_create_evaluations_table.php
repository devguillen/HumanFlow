<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evaluation_cycles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('type', ['360', 'manager', 'self', 'peer'])->default('360');
            $table->date('start_date');
            $table->date('end_date');
            $table->date('deadline');
            $table->enum('status', ['draft', 'active', 'closed', 'archived'])->default('draft');
            $table->json('competencies')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'status']);
        });

        Schema::create('evaluations', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->default(\Illuminate\Support\Facades\DB::raw('gen_random_uuid()'));
            $table->foreignId('cycle_id')->constrained('evaluation_cycles')->cascadeOnDelete();
            $table->foreignId('evaluated_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('evaluator_id')->constrained('employees')->cascadeOnDelete();
            $table->enum('type', ['self', 'manager', 'peer', 'subordinate'])->default('manager');
            $table->json('scores')->nullable();
            $table->decimal('final_score', 5, 2)->nullable();
            $table->text('strengths')->nullable();
            $table->text('improvements')->nullable();
            $table->text('goals')->nullable();
            $table->text('comments')->nullable();
            $table->enum('status', ['pending', 'in_progress', 'submitted', 'acknowledged'])->default('pending');
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['cycle_id', 'evaluated_id', 'evaluator_id', 'type']);
            $table->index(['evaluated_id', 'status']);
            $table->index(['evaluator_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluations');
        Schema::dropIfExists('evaluation_cycles');
    }
};
