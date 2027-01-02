<?php

namespace Database\Seeders;

use App\Models\SystemRegistry;
use Illuminate\Database\Seeder;

class SystemRegistrySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Remove replaced key if exists
        SystemRegistry::where('key', 'WORKING_DAYS_PER_MONTH')->delete();

        $defaults = [
            [
                'key' => 'LEAVES_PER_YEAR',
                'value' => '5',
                'type' => 'float',
                'description' => 'Default yearly leave credits allocated to employees.',
            ],
            [
                'key' => 'WORKING_DAYS_PER_YEAR',
                'value' => '313',
                'type' => 'integer',
                'description' => 'Standard number of working days in a year (e.g. 313 for 6-day work week, 261 for 5-day work week).',
            ],
            [
                'key' => 'NON_WORKING_DAYS',
                'value' => json_encode(['Sunday']),
                'type' => 'json',
                'description' => 'Default non-working days in a week (e.g. ["Sunday"]).',
            ],
            [
                'key' => 'DAILY_RATE_MONTH_FACTOR',
                'value' => '26.0',
                'type' => 'float',
                'description' => 'Standard monthly multiplier factor used to project daily basic rate to monthly salary credit.',
            ],
        ];

        foreach ($defaults as $item) {
            SystemRegistry::updateOrCreate(
                ['key' => SystemRegistry::formatKey($item['key'])],
                [
                    'value' => $item['value'],
                    'type' => $item['type'],
                    'description' => $item['description'],
                ]
            );
        }
    }
}
