<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vacation_entitlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->date('acquisition_start');
            $table->date('acquisition_end');
            $table->date('concession_deadline');
            $table->integer('days_entitled')->default(30);
            $table->integer('days_taken')->default(0);
            $table->integer('days_sold')->default(0);
            $table->integer('days_balance')->storedAs('days_entitled - days_taken - days_sold');
            $table->enum('status', ['acquiring', 'available', 'expired', 'partial', 'exhausted'])->default('acquiring');
            $table->timestamps();

            $table->unique(['employee_id', 'acquisition_start']);
            $table->index(['employee_id', 'status']);
        });

        Schema::create('vacations', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->default(\Illuminate\Support\Facades\DB::raw('gen_random_uuid()'));
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('entitlement_id')->constrained('vacation_entitlements')->cascadeOnDelete();
            $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->integer('working_days');
            $table->integer('days_sold')->default(0);
            $table->boolean('is_split')->default(false);
            $table->integer('split_part')->default(1);
            $table->text('notes')->nullable();
            $table->enum('status', ['pending', 'approved_manager', 'approved_hr', 'rejected', 'cancelled', 'completed'])->default('pending');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['employee_id', 'status']);
            $table->index(['start_date', 'end_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vacations');
        Schema::dropIfExists('vacation_entitlements');
    }
};
