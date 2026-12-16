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
        Schema::create('deduction_types', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->softDeletes();
            $table->timestamps();
        });

        $defaultTypes = [
            ['name' => 'SSS Loan', 'description' => 'Social Security System salary or calamity loan amortization'],
            ['name' => 'Pag-IBIG Loan', 'description' => 'Home Development Mutual Fund (HDMF) loan amortization'],
            ['name' => 'Cash Advance', 'description' => 'Salary cash advance deductions'],
            ['name' => 'PhilHealth', 'description' => 'PhilHealth premium adjustment or deduction'],
            ['name' => 'Withholding Tax', 'description' => 'Bureau of Internal Revenue (BIR) withholding tax'],
            ['name' => 'Uniform', 'description' => 'Company uniform or PPE installment deduction'],
            ['name' => 'Other', 'description' => 'Miscellaneous deductions'],
        ];

        foreach ($defaultTypes as $type) {
            if (!DB::table('deduction_types')->where('name', $type['name'])->exists()) {
                DB::table('deduction_types')->insert([
                    'name' => $type['name'],
                    'description' => $type['description'],
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('deduction_types');
    }
};
