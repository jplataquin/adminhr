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
            $table->string('type', 20)->default('Statutory')->after('name'); // Statutory, Internal
            $table->integer('priority')->default(0)->after('type');
        });

        // Seed default classifications and priorities
        DB::table('deduction_types')->whereIn('name', ['Withholding Tax'])->update(['type' => 'Statutory', 'priority' => 1]);
        DB::table('deduction_types')->whereIn('name', ['SSS Contribution', 'SSS Loan'])->update(['type' => 'Statutory', 'priority' => 2]);
        DB::table('deduction_types')->whereIn('name', ['PhilHealth', 'PhilHealth Share'])->update(['type' => 'Statutory', 'priority' => 3]);
        DB::table('deduction_types')->whereIn('name', ['Pag-IBIG Fund', 'Pag-IBIG Loan'])->update(['type' => 'Statutory', 'priority' => 4]);
        DB::table('deduction_types')->whereIn('name', ['Cash Advance', 'Uniform'])->update(['type' => 'Internal', 'priority' => 10]);
        DB::table('deduction_types')->where('name', 'Other')->delete();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('deduction_types', function (Blueprint $table) {
            $table->dropColumn(['type', 'priority']);
        });
    }
};
