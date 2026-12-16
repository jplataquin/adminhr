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
        Schema::table('deduction_types', function (Blueprint $table) {
            $table->text('employee_formula')->nullable()->after('priority');
            $table->text('employer_formula')->nullable()->after('employee_formula');
        });

        if (Schema::hasColumn('deduction_types', 'formula')) {
            DB::table('deduction_types')->update([
                'employee_formula' => DB::raw('formula'),
            ]);

            Schema::table('deduction_types', function (Blueprint $table) {
                $table->dropColumn('formula');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('deduction_types', function (Blueprint $table) {
            $table->text('formula')->nullable()->after('priority');
        });

        DB::table('deduction_types')->update([
            'formula' => DB::raw('employee_formula'),
        ]);

        Schema::table('deduction_types', function (Blueprint $table) {
            $table->dropColumn(['employee_formula', 'employer_formula']);
        });
    }
};
