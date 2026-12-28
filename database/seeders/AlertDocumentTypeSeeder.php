<?php

namespace Database\Seeders;

use App\Models\AlertDocumentType;
use Illuminate\Database\Seeder;

class AlertDocumentTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $types = [
            'Passport',
            "Driver's License",
            'National ID',
            'Medical Certificate',
            'NBI Clearance',
            'Employment Contract',
            'Professional License',
            'Vehicle Registration',
            'Insurance Policy',
        ];

        foreach ($types as $type) {
            AlertDocumentType::firstOrCreate(['name' => $type]);
        }
    }
}
