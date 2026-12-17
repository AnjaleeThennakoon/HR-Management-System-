<?php

namespace App\SalaryAdvanced\UseCases;

use App\Employee\Entities\Models\Employee;
use App\Notifications\UseCases\SalaryAdvancedRequestedNotification;
use App\SalaryAdvanced\Entities\Models\SalaryAdvanced;
use App\SalaryAdvanced\UseCases\Data\SalaryAdvancedDTO;
use App\User\Entities\Models\User;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class StoreSalaryAdvancedInteractor
{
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

        $salaryAdvanced = SalaryAdvanced::create([
            'employee_id' => $targetEmployeeId,
            'month' => $dto->month,
            'year' => $dto->year,
            'amount' => $dto->amount,
            'reason' => $dto->reason,
            'rejectReason' => $dto->rejectReason,
            'status' => $isAdmin ? ($dto->status ?? 'Pending') : 'Pending',
        ]);

        $admins = User::role('admin')->get();

        if ($admins->isNotEmpty()) {
            Notification::send($admins, new SalaryAdvancedRequestedNotification(
                salaryAdvancedId: $salaryAdvanced->id,
                employeeId: $salaryAdvanced->employee_id,
                reason: $salaryAdvanced->reason,
            ));
        }

        return SalaryAdvancedDTO::fromModel($salaryAdvanced);
    }
}
