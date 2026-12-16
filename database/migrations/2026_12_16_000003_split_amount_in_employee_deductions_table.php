<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('employee_deductions', function (Blueprint $table) {
            $table->decimal('amount_employee', 12, 2)->default(0.00)->after('status');
            $table->decimal('amount_employer', 12, 2)->default(0.00)->after('amount_employee');
        });

        if (Schema::hasColumn('employee_deductions', 'amount')) {
            DB::table('employee_deductions')->update([
                'amount_employee' => DB::raw('amount'),
            ]);

            Schema::table('employee_deductions', function (Blueprint $table) {
                $table->dropColumn('amount');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employee_deductions', function (Blueprint $table) {
            $table->decimal('amount', 12, 2)->default(0.00)->after('status');
        });

        DB::table('employee_deductions')->update([
            'amount' => DB::raw('amount_employee'),
        ]);

        Schema::table('employee_deductions', function (Blueprint $table) {
            $table->dropColumn(['amount_employee', 'amount_employer']);
        });
    }
};
