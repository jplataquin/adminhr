<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\Division;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Employee>
 */
class EmployeeFactory extends Factory
{
    protected $model = Employee::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $division = Division::first() ?? Division::create([
            'name' => 'Administrative & Human Resource',
            'code' => 'ADMNHR',
        ]);

        $department = Department::first() ?? Department::create([
            'division_id' => $division->id,
            'name' => 'Purchasing',
            'code' => 'PURCHA',
        ]);

        $position = Position::first() ?? Position::create([
            'department_id' => $department->id,
            'name' => 'Staff',
            'code' => 'STAFF',
        ]);

        $firstname = fake()->firstName();
        $lastname = fake()->lastName();

        return [
            'prefix' => 'Test',
            'firstname' => $firstname,
            'middlename' => fake()->lastName(),
            'lastname' => $lastname,
            'suffix' => null,
            'birthdate' => fake()->date('Y-m-d', '-22 years'),
            'religion' => 'Catholic',
            'gender' => fake()->randomElement(['M', 'F']),
            'marital_status' => fake()->randomElement(['SING', 'MARD']),
            'mobile_no' => '09' . fake()->numerify('#########'),
            'email' => 'test.' . strtolower($firstname) . '.' . strtolower($lastname) . '.' . fake()->unique()->numberBetween(100, 9999) . '@example.com',
            'current_address' => fake()->address(),
            'permanent_address' => fake()->address(),
            'educational_attainment' => 'BD',
            'school_university' => 'State University',
            'degree' => 'BS Business Administration',
            'employment_start_date' => fake()->dateTimeBetween('-5 years', '-1 month')->format('Y-m-d'),
            'employment_end_date' => null,
            'employment_status' => fake()->randomElement(['REGU', 'PROB', 'CONT']),
            'duty_status' => 'ONDU',
            'division_id' => $division->id,
            'department_id' => $department->id,
            'position_id' => $position->id,
            'portal_pin' => Hash::make('123456'),
            'yearly_leave_credits' => fake()->randomElement([0.0, 5.0, 10.0, 12.5, 15.0]),
            'sss' => fake()->numerify('##-#######-#'),
            'philhealth' => fake()->numerify('############'),
            'pagibig' => fake()->numerify('############'),
            'tin' => fake()->numerify('###-###-###-000'),
            'created_by' => User::first()?->id ?? User::factory(),
        ];
    }
}
