<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('positions', function (Blueprint $table) {
            $table->unsignedBigInteger('division_id')->nullable()->after('id');
            $table->foreign('division_id')->references('id')->on('divisions')->cascadeOnDelete();
            $table->unsignedBigInteger('department_id')->nullable()->change();
        });

        // Backfill division_id for existing positions based on their department
        $departments = DB::table('departments')->pluck('division_id', 'id');
        foreach (DB::table('positions')->whereNotNull('department_id')->get() as $pos) {
            if (isset($departments[$pos->department_id])) {
                DB::table('positions')->where('id', $pos->id)->update([
                    'division_id' => $departments[$pos->department_id],
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('positions', function (Blueprint $table) {
            $table->dropForeign(['division_id']);
            $table->dropColumn('division_id');
            $table->unsignedBigInteger('department_id')->nullable(false)->change();
        });
    }
};
