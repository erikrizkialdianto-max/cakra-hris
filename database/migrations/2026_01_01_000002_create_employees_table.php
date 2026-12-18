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
            $table->string('code', 20)->unique();
            $table->string('full_name', 140);
            $table->string('gender', 10)->default('L');
            $table->date('birth_date')->nullable();
            $table->string('birth_place', 80)->nullable();
            $table->string('identity_number', 30)->nullable();
            $table->string('email', 120)->nullable();
            $table->string('phone', 30)->nullable();
            $table->text('address')->nullable();
            $table->string('city', 80)->nullable();

            $table->date('join_date');
            $table->date('resign_date')->nullable();
            $table->string('status', 20)->default('permanent');

            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('position_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('supervisor_id')->nullable()->constrained('employees')->nullOnDelete();

            $table->decimal('basic_salary', 15, 2)->default(0);
            $table->decimal('fixed_allowance', 15, 2)->default(0);
            $table->boolean('overtime_eligible')->default(true);
            $table->string('tax_status', 10)->default('TK/0');
            $table->decimal('risk_ratio', 6, 4)->default(0.0024);
            $table->string('bank_name', 60)->nullable();
            $table->string('bank_account', 40)->nullable();
            $table->unsignedSmallInteger('leave_balance')->default(12);

            $table->timestamps();
            $table->index(['status', 'branch_id']);
        });

        Schema::create('contracts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20)->default('PKWT');
            $table->string('number', 60);
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->date('signed_date')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contracts');
        Schema::dropIfExists('employees');
    }
};
