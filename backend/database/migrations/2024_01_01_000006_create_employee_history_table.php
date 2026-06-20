<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('changed_by')->constrained('users')->cascadeOnDelete();
            $table->enum('event_type', [
                'hired', 'promoted', 'transferred', 'salary_change',
                'position_change', 'department_change', 'status_change',
                'terminated', 'rehired', 'manager_change',
            ]);
            $table->string('title');
            $table->text('description')->nullable();
            $table->json('previous_data')->nullable();
            $table->json('new_data')->nullable();
            $table->date('effective_date');
            $table->timestamps();

            $table->index(['employee_id', 'event_type']);
            $table->index(['employee_id', 'effective_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_history');
    }
};
