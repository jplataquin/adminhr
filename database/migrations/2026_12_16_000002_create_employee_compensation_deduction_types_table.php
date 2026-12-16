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
        Schema::create('employee_compensation_deduction_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_compensation_id')
                ->constrained('employee_compensations', indexName: 'fk_ecdt_compensation_id')
                ->cascadeOnDelete();
            $table->foreignId('deduction_type_id')
                ->constrained('deduction_types', indexName: 'fk_ecdt_deduction_type_id')
                ->cascadeOnDelete();
            $table->timestamps();

            $table->unique(
                ['employee_compensation_id', 'deduction_type_id'],
                'emp_comp_ded_type_unique'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_compensation_deduction_types');
    }
};
