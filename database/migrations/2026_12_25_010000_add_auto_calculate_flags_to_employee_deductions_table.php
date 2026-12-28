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
        Schema::table('employee_deductions', function (Blueprint $table) {
            $table->boolean('auto_calculate_employee_share')->default(false)->after('amount_employee');
            $table->boolean('auto_calculate_employer_share')->default(false)->after('amount_employer');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employee_deductions', function (Blueprint $table) {
            $table->dropColumn(['auto_calculate_employee_share', 'auto_calculate_employer_share']);
        });
    }
};
