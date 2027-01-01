<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;

class LocalDevelopmentSeeder extends Seeder
{
    /**
     * Run the database seeds for local development.
     */
    public function run(): void
    {
        // Guard rail: Verify the system is strictly in local environment (or testing for automated tests)
        if (!app()->environment('local', 'testing')) {
            if ($this->command) {
                $this->command->error("ABORTED: LocalDevelopmentSeeder can ONLY be executed in 'local' environment! Current environment is '" . app()->environment() . "'.");
            }
            return;
        }

        if (app()->isProduction()) {
            if ($this->command) {
                $this->command->error('ABORTED: LocalDevelopmentSeeder cannot be executed in production environment!');
            }
            return;
        }

        if ($this->command) {
            $this->command->info('Setting up local development environment...');
        }

        // 1. Create or ensure Local Admin user exists
        $admin = User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Local Admin',
                'password' => Hash::make('password'),
                'is_admin' => true,
                'email_verified_at' => now(),
            ]
        );

        if ($this->command) {
            $this->command->info("Admin user ensured: {$admin->email} (password: password)");
        }

        // 2. Roles and Permissions (assigns Super Admin to is_admin users)
        $this->call(RolesAndPermissionsSeeder::class);

        // 3. System Document Reference Types
        $this->call(AlertDocumentTypeSeeder::class);

        // 3.1 System Registry Settings
        $this->call(SystemRegistrySeeder::class);

        // 4. Test Employees (all prefixed with 'Test')
        $this->call(EmployeeSeeder::class);

        // 5. Setup Employee Contribution Ledgers (SSS, PhilHealth, Pag-IBIG)
        if ($this->command) {
            $this->command->call('app:setup-employee-ledgers');
        } else {
            Artisan::call('app:setup-employee-ledgers');
        }

        // 6. Employee Compensation packages (active and pending)
        $this->call(EmployeeCompensationSeeder::class);

        // 7. Seed all deduction types to all employees (SSS auto-calculated, others fixed)
        $this->call(EmployeeDeductionSeeder::class);

        if ($this->command) {
            $this->command->info('Local development setup complete!');
        }
    }
}
