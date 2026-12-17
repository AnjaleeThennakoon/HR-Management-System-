<?php

namespace App\SalaryAdvanced\UseCases;

use App\Employee\Entities\Models\Employee;
use App\SalaryAdvanced\Entities\Models\SalaryAdvanced;
use App\SalaryAdvanced\UseCases\Data\SalaryAdvancedDTO;
use App\User\Entities\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

readonly class StoreSalaryAdvancedInteractor
{
    public function __construct(
        private SalaryAdvanceNotificationInteractor $notificationInteractor,
    ) {}

    public function execute(SalaryAdvancedDTO $dto, ?User $user): SalaryAdvancedDTO
    {
        $isAdmin = $user?->hasApplicationRole('admin') ?? false;
        $employeeId = $user?->employee?->id;
        $targetEmployeeId = $isAdmin && $dto->employeeId !== null
            ? $dto->employeeId
            : $employeeId;

        abort_unless($isAdmin || $employeeId !== null, 403, 'Employee profile is not linked to this account.');
        abort_unless($targetEmployeeId !== null, 422, 'Employee is required.');

        $employee = Employee::find($targetEmployeeId);

        if ($employee && $dto->amount !== null) {
            $amount = (float) $dto->amount;
            $basicSalary = (float) $employee->salary;

            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'amount' => ['The advance amount must be greater than 0.'],
                ]);
            }

            if ($amount > $basicSalary) {
                throw ValidationException::withMessages([
                    'amount' => ["The advance amount cannot exceed the basic salary ({$basicSalary})."],
                ]);
            }
        }

        $salaryAdvanced = DB::transaction(function () use ($dto, $targetEmployeeId, $isAdmin): SalaryAdvanced {
            $record = SalaryAdvanced::create([
                'employee_id' => $targetEmployeeId,
                'month' => $dto->month,
                'year' => $dto->year,
                'amount' => $dto->amount,
                'reason' => $dto->reason,
                'rejectReason' => $dto->rejectReason,
                'status' => $isAdmin ? ($dto->status ?? 'Pending') : 'Pending',
            ]);

            $record->loadMissing('employee');
            $this->notificationInteractor->notifyAdminsOnRequest($record);

            return $record;
        });

        return SalaryAdvancedDTO::fromModel($salaryAdvanced);
    }
}
