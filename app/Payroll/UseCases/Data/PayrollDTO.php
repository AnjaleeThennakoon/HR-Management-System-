<?php


namespace App\Payroll\UseCases\Data;

use App\Payroll\Entities\Models\Payroll;

readonly class PayrollDTO
{
    public function __construct(
        public ?int   $id,
        public int    $employeeId,
        public int    $month,
        public int    $year,
        public float  $basicSalary,
        public float  $allowances,
        public float  $deductions,
        public float  $netSalary,
        public float  $epf,
        public ?array $employee = null,
    )
    {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: isset($data['id']) ? (int)$data['id'] : null,
            employeeId: (int)$data['employee_id'],
            month: (int)$data['month'],
            year: (int)$data['year'],
            basicSalary: (float)$data['basic_salary'],
            allowances: (float)$data['allowances'],
            deductions: (float)$data['deductions'],
            netSalary: (float)$data['net_salary'],
            epf: (float)($data['EPF'] ?? $data['epf'] ?? 0),
        );
    }

    public static function fromModel(Payroll $payroll): self
    {
        $employeeData = null;
        if ($payroll->relationLoaded('employee') && $payroll->employee !== null) {
            $employeeData = [
                'id' => $payroll->employee->id,
                'employee_id' => $payroll->employee->employee_id,
                'first_name' => $payroll->employee->first_name,
                'last_name' => $payroll->employee->last_name,
//                'department' => $payroll->employee->relationLoaded('department') ? $payroll->employee->department : null,
//                'designation' => $payroll->employee->relationLoaded('designation') ? $payroll->employee->designation : null,
            ];
        }

        return new self(
            id: (int)$payroll->id,
            employeeId: (int)$payroll->employee_id,
            month: (int)$payroll->month,
            year: (int)$payroll->year,
            basicSalary: (float)$payroll->basic_salary,
            allowances: (float)$payroll->allowances,
            deductions: (float)$payroll->deductions,
            netSalary: (float)$payroll->net_salary,
            epf: (float)$payroll->EPF,
            employee: $employeeData,
        );
    }

    public function toArray(): array
    {
        $data = [
            'employee_id' => $this->employeeId,
            'month' => $this->month,
            'year' => $this->year,
            'basic_salary' => $this->basicSalary,
            'allowances' => $this->allowances,
            'deductions' => $this->deductions,
            'net_salary' => $this->netSalary,
            'EPF' => $this->epf,
        ];

        if ($this->id !== null) {
            $data['id'] = $this->id;
        }

        if ($this->employee !== null) {
            $data['employee'] = $this->employee;
        }

        return $data;
    }
}
