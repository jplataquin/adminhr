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
        if (!Schema::hasTable('employee_compensation_deduction_types')) {
            Schema::create('employee_compensation_deduction_types', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employee_compensation_id')
                    ->constrained('employee_compensations', indexName: 'f_ecdt_compensation_id')
                    ->cascadeOnDelete();
                $table->foreignId('deduction_type_id')
                    ->constrained('deduction_types', indexName: 'f_ecdt_deduction_type_id')
                    ->cascadeOnDelete();
                $table->timestamps();

                $table->unique(
                    ['employee_compensation_id', 'deduction_type_id'],
                    'emp_comp_ded_type_unique'
                );
            });
        } else {
            // Table was created in MySQL before the foreign key failed in previous attempt.
            // Ensure foreign keys and unique constraint are added with short index names.
            Schema::table('employee_compensation_deduction_types', function (Blueprint $table) {
                try {
                    $table->foreign('employee_compensation_id', 'f_ecdt_compensation_id')
                        ->references('id')
                        ->on('employee_compensations')
                        ->cascadeOnDelete();
                } catch (\Throwable $e) {}

                try {
                    $table->foreign('deduction_type_id', 'f_ecdt_deduction_type_id')
                        ->references('id')
                        ->on('deduction_types')
                        ->cascadeOnDelete();
                } catch (\Throwable $e) {}

                try {
                    $table->unique(
                        ['employee_compensation_id', 'deduction_type_id'],
                        'emp_comp_ded_type_unique'
                    );
                } catch (\Throwable $e) {}
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_compensation_deduction_types');
    }
};
