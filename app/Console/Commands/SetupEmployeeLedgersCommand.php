<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Employee;
use App\Models\Ledger;
use App\Models\LedgerAccount;
use App\Models\LedgerType;
use App\Models\User;
use Carbon\Carbon;

class SetupEmployeeLedgersCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:setup-employee-ledgers';

    /**
     * Alternative aliases for the command.
     *
     * @var array<int, string>
     */
    protected $aliases = [
        'ledger:setup-employee-contributions',
        'employees:setup-ledgers',
    ];

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Setup contribution ledger types and map them to employee ledger accounts with approved status';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Starting employee contribution ledgers setup...');

        $now = Carbon::now();
        $systemUserId = User::value('id') ?? 1;

        // 1. Generate or ensure required ledger types exist with 'Accounts Payable' prototype
        $typesToGenerate = [
            'SSS Contributions' => LedgerType::PROTOTYPE_ACCOUNTS_PAYABLE,
            'PhilHealth Contributions' => LedgerType::PROTOTYPE_ACCOUNTS_PAYABLE,
            'Pag-IBIG Contributions' => LedgerType::PROTOTYPE_ACCOUNTS_PAYABLE,
        ];

        $ledgerTypes = [];
        foreach ($typesToGenerate as $text => $prototype) {
            $ledgerType = LedgerType::withTrashed()->where('text', $text)->first();

            if ($ledgerType) {
                if ($ledgerType->trashed()) {
                    $ledgerType->restore();
                    $this->line("Restored existing ledger type: <comment>{$text}</comment>");
                }
                if ($ledgerType->prototype !== $prototype) {
                    $ledgerType->prototype = $prototype;
                    $ledgerType->save();
                    $this->line("Updated prototype for ledger type: <comment>{$text}</comment> to {$prototype}");
                }
            } else {
                $ledgerType = LedgerType::create([
                    'text' => $text,
                    'prototype' => $prototype,
                ]);
                $this->info("Created ledger type: <comment>{$text}</comment> (Prototype: {$prototype})");
            }

            $ledgerTypes[$text] = $ledgerType;
        }

        // 2. Query all employees who are not deleted, with employment_status of 'REGU' or 'PROB'
        $employees = Employee::whereIn('employment_status', ['REGU', 'PROB'])->get();
        $this->info("Found {$employees->count()} eligible employee(s) (REGU / PROB).");

        $accountsCreated = 0;
        $ledgersCreated = 0;
        $ledgersUpdated = 0;

        foreach ($employees as $employee) {
            // Check if there is a ledger account mapped to this employee record
            $ledgerAccount = LedgerAccount::where('employee_id', $employee->id)->first();

            if (!$ledgerAccount) {
                // Check if there is a soft-deleted ledger account for this employee
                $trashedAccount = LedgerAccount::withTrashed()->where('employee_id', $employee->id)->first();
                if ($trashedAccount) {
                    $trashedAccount->restore();
                    $ledgerAccount = $trashedAccount;
                    $this->line("Restored soft-deleted ledger account for Employee ID {$employee->id}");
                }
            }

            if (!$ledgerAccount) {
                // Name format: "{prefix} {firstname} {lastname} {suffix}" with trimmed spaces
                $nameParts = array_filter([
                    trim($employee->prefix ?? ''),
                    trim($employee->firstname ?? ''),
                    trim($employee->lastname ?? ''),
                    trim($employee->suffix ?? ''),
                ]);
                $baseName = trim(implode(' ', $nameParts));
                if (empty($baseName)) {
                    $baseName = 'Employee ' . $employee->id;
                }

                $accountName = $baseName;
                if (LedgerAccount::withTrashed()->where('name', $accountName)->exists()) {
                    $accountName = $baseName . ' - ' . $employee->id;
                }

                $ledgerAccount = new LedgerAccount();
                $ledgerAccount->name = $accountName;
                $ledgerAccount->employee_id = $employee->id;
                $ledgerAccount->status = 'APRV';
                $ledgerAccount->approved_by = $systemUserId;
                $ledgerAccount->approved_at = $now;
                $ledgerAccount->created_by = $employee->created_by ?? $systemUserId;
                $ledgerAccount->save();

                $accountsCreated++;
                $this->line("Created approved Ledger Account for Employee ID {$employee->id}: <comment>{$accountName}</comment>");
            }

            // 3. Add the three ledger types under their account with approved status
            foreach ($ledgerTypes as $text => $typeModel) {
                $ledger = Ledger::withTrashed()
                    ->where('ledger_account_id', $ledgerAccount->id)
                    ->where(function ($query) use ($typeModel, $text) {
                        $query->where('ledger_type_id', $typeModel->id)
                              ->orWhere('name', $text);
                    })
                    ->first();

                if ($ledger) {
                    $needsSave = false;
                    if ($ledger->trashed()) {
                        $ledger->restore();
                        $needsSave = true;
                    }
                    if ($ledger->ledger_type_id !== $typeModel->id) {
                        $ledger->ledger_type_id = $typeModel->id;
                        $needsSave = true;
                    }
                    if ($ledger->status !== 'APRV') {
                        $ledger->status = 'APRV';
                        $ledger->approved_by = $ledger->approved_by ?? $systemUserId;
                        $ledger->approved_at = $ledger->approved_at ?? $now;
                        $needsSave = true;
                    }
                    if ($needsSave) {
                        $ledger->save();
                        $ledgersUpdated++;
                    }
                } else {
                    $ledger = new Ledger();
                    $ledger->ledger_account_id = $ledgerAccount->id;
                    $ledger->ledger_type_id = $typeModel->id;
                    $ledger->name = $text;
                    $ledger->status = 'APRV';
                    $ledger->approved_by = $systemUserId;
                    $ledger->approved_at = $now;
                    $ledger->created_by = $systemUserId;
                    $ledger->save();

                    $ledgersCreated++;
                }
            }
        }

        $this->info('Completed successfully!');
        $this->info("Summary: {$accountsCreated} ledger account(s) created, {$ledgersCreated} ledger(s) created, {$ledgersUpdated} ledger(s) updated to approved.");

        return Command::SUCCESS;
    }
}
