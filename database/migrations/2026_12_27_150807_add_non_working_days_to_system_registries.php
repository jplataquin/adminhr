<?php

use App\Models\SystemRegistry;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        SystemRegistry::updateOrCreate(
            ['key' => 'NON_WORKING_DAYS'],
            [
                'value' => json_encode(['Sunday']),
                'type' => 'json',
                'description' => 'Default non-working days in a week (e.g. ["Sunday"]).',
            ]
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        SystemRegistry::where('key', 'NON_WORKING_DAYS')->delete();
    }
};
