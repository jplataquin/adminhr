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
        Schema::table('deduction_types', function (Blueprint $table) {
            $table->boolean('enable_exceed_employee')->default(false)->after('disable_employer_share');
            $table->boolean('enable_exceed_employer')->default(false)->after('enable_exceed_employee');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('deduction_types', function (Blueprint $table) {
            $table->dropColumn(['enable_exceed_employee', 'enable_exceed_employer']);
        });
    }
};
