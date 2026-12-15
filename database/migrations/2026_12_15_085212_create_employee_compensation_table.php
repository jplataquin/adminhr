<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('employee_compensations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('type'); // Daily, Monthly
            $table->decimal('basic', 10, 2);
            $table->text('basic_notes')->nullable();
            $table->decimal('allowance', 10, 2)->nullable();
            $table->text('allowance_notes')->nullable();
            $table->boolean('overtime')->default(true);
            $table->boolean('thirteenth_month')->default(true);
            $table->boolean('sss')->default(true);
            $table->boolean('philhealth')->default(true);
            $table->boolean('pagibig')->default(true);
            $table->text('package_notes')->nullable();
            $table->string('status', 10)->default('PEND');
            
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->foreignId('deleted_by')->nullable()->constrained('users');

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_compensations');
    }
};
