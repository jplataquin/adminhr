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
        Schema::table('divisions', function (Blueprint $table) {
            $table->foreignId('supervisor_employee_id')->nullable()->after('code')->constrained('employees')->nullOnDelete();
        });

        Schema::table('departments', function (Blueprint $table) {
            $table->foreignId('supervisor_employee_id')->nullable()->after('code')->constrained('employees')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->dropForeign(['supervisor_employee_id']);
            $table->dropColumn('supervisor_employee_id');
        });

        Schema::table('divisions', function (Blueprint $table) {
            $table->dropForeign(['supervisor_employee_id']);
            $table->dropColumn('supervisor_employee_id');
        });
    }
};
