<?php


namespace App\SalaryAdvanced\UseCases;

use App\Employee\Entities\Models\Employee;
use App\SalaryAdvanced\Entities\Models\SalaryAdvanced;
use App\SalaryAdvanced\UseCases\Data\SalaryAdvancedDTO;
use App\User\Entities\Models\User;
use Illuminate\Validation\ValidationException;

class UpdateSalaryAdvancedInteractor
{
    public function execute(
        SalaryAdvancedDTO $dto,
        SalaryAdvanced    $salaryAdvanced,
        ?User             $user = null
    ): SalaryAdvancedDTO
    {
        $isAdmin = $user?->hasApplicationRole('admin') ?? false;
        $targetEmployeeId = $isAdmin && $dto->employeeId !== null
            ? $dto->employeeId
            : (int)$salaryAdvanced->employee_id;

        $amountToValidate = $dto->amount ?? $salaryAdvanced->amount;
        $employee = Employee::find($targetEmployeeId);

        if ($employee && $amountToValidate !== null) {
            $amount = (float)$amountToValidate;
            $basicSalary = (float)$employee->salary;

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

        $status = $isAdmin
            ? ($dto->status ?? $salaryAdvanced->status)
            : $salaryAdvanced->status;

        $updateData = [
            'employee_id' => $targetEmployeeId,
            'month' => $dto->month ?? $salaryAdvanced->month,
            'year' => $dto->year ?? $salaryAdvanced->year,
            'amount' => $amountToValidate,
            'reason' => $dto->reason ?? $salaryAdvanced->reason,
            'remarks' => $dto->remarks ?? $salaryAdvanced->remarks,
            'status' => $status,
        ];

        if ($isAdmin && in_array($status, ['Approved', 'Rejected'], true)) {
            $updateData['approved_user'] = $user?->id;
            $updateData['approved_at'] = now();
        }

        $salaryAdvanced->update($updateData);

        return SalaryAdvancedDTO::fromModel($salaryAdvanced->fresh());
    }
}
