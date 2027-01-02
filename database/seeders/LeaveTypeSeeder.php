<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\LeaveType;

class LeaveTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $types = [
            [
                'code' => 'VL',
                'name' => 'Vacation Leave',
                'is_paid' => true,
                'is_statutory' => false,
                'description' => 'Leave taken for rest, recreation, and personal travel or plans.',
            ],
            [
                'code' => 'SL',
                'name' => 'Sick Leave',
                'is_paid' => true,
                'is_statutory' => false,
                'description' => 'Leave taken due to illness, medical appointments, or recovery.',
            ],
            [
                'code' => 'EL',
                'name' => 'Emergency Leave',
                'is_paid' => true,
                'is_statutory' => false,
                'description' => 'Leave taken for unforeseen and urgent personal or family emergencies.',
            ],
            [
                'code' => 'BL',
                'name' => 'Bereavement Leave',
                'is_paid' => true,
                'is_statutory' => false,
                'description' => 'Leave taken following the death of an immediate family member.',
            ],
        ];

        foreach ($types as $type) {
            LeaveType::updateOrCreate(
                ['code' => $type['code']],
                $type
            );
        }
    }
}
