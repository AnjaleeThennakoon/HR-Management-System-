<?php

namespace App\Payroll\UseCases;

use App\Attendance\Entities\Models\MonthlyAttendanceFinalized;
use App\Employee\Entities\Models\Employee;
use App\Payroll\UseCases\Data\PayrollDTO;
use App\Payroll\UseCases\Data\PayrollGenerateDTO;
use Illuminate\Validation\ValidationException;

class GeneratePayrollInteractor
{
    public function execute(PayrollGenerateDTO $dto): PayrollDTO
    {
        if (
            $dto->year > now()->year ||
            (
                $dto->year == now()->year &&
                $dto->month > now()->month
            )
        ) {
            throw ValidationException::withMessages([
                'month' => 'Cannot process next month salary.',
            ]);
        }

        $employee = Employee::findOrFail($dto->employeeId);
        $basicSalary = (float) $employee->salary;
        $dailyRate = $basicSalary / 26;

        $finalizedMonth = MonthlyAttendanceFinalized::where('employee_id', $employee->id)
            ->where('month', $dto->month)
            ->where('year', $dto->year)
            ->first();

        if (! $finalizedMonth) {
            throw ValidationException::withMessages([
                'month' => 'This month is not finalized yet.',
            ]);
        }

        $totalLateMinutes = (int) $finalizedMonth->total_late_minutes;
        $totalOtMinutes = (int) $finalizedMonth->total_ot_minutes;
        $totalNoPayDays = (int) $finalizedMonth->total_no_pay_days;
        $hourlyRate = $dailyRate / 8;

        $epf = $basicSalary * 0.08;

        $allowances = ($totalOtMinutes / 60) * $hourlyRate;
        $lateDeduction = ($totalLateMinutes / 60) * $hourlyRate;
        $noPayDeduction = $totalNoPayDays * $dailyRate;
        $deductions = $lateDeduction + $noPayDeduction + $epf;
        $netSalary = ($basicSalary + $allowances) - $deductions;

        return new PayrollDTO(
            id: null,
            employeeId: (int) $employee->id,
            month: $dto->month,
            year: $dto->year,
            basicSalary: $basicSalary,
            allowances: $allowances,
            deductions: $deductions,
            netSalary: $netSalary,
            epf: $epf,
        );
    }
}
