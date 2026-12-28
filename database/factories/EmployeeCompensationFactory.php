<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\EmployeeCompensation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\EmployeeCompensation>
 */
class EmployeeCompensationFactory extends Factory
{
    protected $model = EmployeeCompensation::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'type' => EmployeeCompensation::TYPE_MONTHLY,
            'basic' => fake()->randomFloat(2, 20000, 60000),
            'basic_notes' => 'Base monthly salary',
            'allowance' => fake()->randomFloat(2, 1000, 5000),
            'allowance_notes' => 'Monthly allowance',
            'overtime' => true,
            'thirteenth_month' => true,
            'sss' => true,
            'philhealth' => true,
            'pagibig' => true,
            'package_notes' => fake()->sentence(),
            'status' => EmployeeCompensation::STATUS_PENDING,
            'created_by' => User::first()?->id ?? User::factory(),
        ];
    }

    /**
     * Active state.
     */
    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => EmployeeCompensation::STATUS_ACTIVE,
            'approved_by' => $attributes['created_by'] ?? User::first()?->id ?? User::factory(),
            'approved_at' => now(),
        ]);
    }

    /**
     * Pending state.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => EmployeeCompensation::STATUS_PENDING,
            'approved_by' => null,
            'approved_at' => null,
        ]);
    }
}
