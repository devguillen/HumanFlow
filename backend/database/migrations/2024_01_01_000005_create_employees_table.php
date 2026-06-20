<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->default(\Illuminate\Support\Facades\DB::raw('gen_random_uuid()'));
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('position_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('manager_id')->nullable()->constrained('employees')->nullOnDelete();

            // Identification
            $table->string('registration', 30)->nullable();
            $table->string('full_name');
            $table->string('social_name')->nullable();
            $table->string('cpf', 14)->nullable();
            $table->string('rg', 20)->nullable();
            $table->string('rg_issuer', 10)->nullable();
            $table->string('rg_state', 2)->nullable();
            $table->date('birth_date')->nullable();
            $table->enum('gender', ['male', 'female', 'non_binary', 'not_informed'])->default('not_informed');
            $table->enum('marital_status', ['single', 'married', 'divorced', 'widowed', 'stable_union'])->nullable();
            $table->string('nationality', 50)->default('Brasileiro(a)');
            $table->string('pis_pasep', 14)->nullable();
            $table->string('ctps_number', 15)->nullable();
            $table->string('ctps_series', 10)->nullable();
            $table->string('ctps_state', 2)->nullable();

            // Contact
            $table->string('personal_email')->nullable();
            $table->string('corporate_email')->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('mobile', 20)->nullable();

            // Address
            $table->string('address_street')->nullable();
            $table->string('address_number', 20)->nullable();
            $table->string('address_complement')->nullable();
            $table->string('address_neighborhood')->nullable();
            $table->string('address_city')->nullable();
            $table->string('address_state', 2)->nullable();
            $table->string('address_zip', 10)->nullable();

            // Employment
            $table->date('hire_date');
            $table->date('termination_date')->nullable();
            $table->enum('contract_type', ['clt', 'pj', 'intern', 'temporary', 'trainee'])->default('clt');
            $table->enum('work_regime', ['on_site', 'remote', 'hybrid'])->default('on_site');
            $table->string('work_schedule', 50)->nullable();
            $table->decimal('salary', 12, 2)->default(0);
            $table->enum('salary_type', ['monthly', 'hourly', 'daily'])->default('monthly');
            $table->string('bank_name', 50)->nullable();
            $table->string('bank_agency', 10)->nullable();
            $table->string('bank_account', 20)->nullable();
            $table->enum('bank_account_type', ['checking', 'savings'])->nullable();

            // Status
            $table->enum('status', ['active', 'inactive', 'on_vacation', 'on_leave', 'terminated'])->default('active');
            $table->string('photo_url')->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['company_id', 'registration']);
            $table->unique(['company_id', 'cpf']);
            $table->index(['company_id', 'status']);
            $table->index(['company_id', 'department_id']);
            $table->index(['company_id', 'position_id']);
            $table->index('hire_date');
            $table->index('termination_date');
        });

        \Illuminate\Support\Facades\DB::statement(
            "CREATE INDEX employees_full_name_fts ON employees USING gin(to_tsvector('portuguese', full_name))"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
