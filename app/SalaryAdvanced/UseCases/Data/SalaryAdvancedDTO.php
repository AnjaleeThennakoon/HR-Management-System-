<?php

declare(strict_types=1);

namespace App\SalaryAdvanced\UseCases\Data;

use App\SalaryAdvanced\Entities\Models\SalaryAdvanced;
use App\SalaryAdvanced\UseCases\Request\SalaryAdvancedRequest;

readonly class SalaryAdvancedDTO
{
    public function __construct(
        public ?int $id = null,
        public ?int $employeeId = null,
        public ?string $month = null,
        public ?int $year = null,
        public int|float|null $amount = null,
        public ?string $reason = null,
        public ?string $status = null,
        public ?string $rejectReason = null,
        public ?string $approvedUser = null,
        public ?string $approvedAt = null,
        public ?array $employee = null,
        public ?array $user = null,
    ) {}

    public static function fromRequest(SalaryAdvancedRequest $request, ?int $id = null): self
    {
        $validated = $request->validated();

        return new self(
            id: $id,
            employeeId: isset($validated['employee_id']) ? (int) $validated['employee_id'] : null,
            month: isset($validated['month']) ? (string) $validated['month'] : null,
            year: isset($validated['year']) ? (int) $validated['year'] : null,
            amount: isset($validated['amount']) ? (float) $validated['amount'] : null,
            reason: isset($validated['reason']) ? (string) $validated['reason'] : null,
            status: isset($validated['status']) ? (string) $validated['status'] : null,
            rejectReason: isset($validated['rejectReason']) ? (string) $validated['rejectReason'] : null,
        );
    }

    public static function fromModel(SalaryAdvanced $salaryAdvanced): self
    {
        $employeeData = $salaryAdvanced->relationLoaded('employee') && $salaryAdvanced->employee !== null
            ? [
                'id' => $salaryAdvanced->employee->id,
                'employee_id' => $salaryAdvanced->employee->employee_id,
                'first_name' => $salaryAdvanced->employee->first_name,
                'last_name' => $salaryAdvanced->employee->last_name,
                'salary' => $salaryAdvanced->employee->salary,
            ]
            : null;

        $userData = $salaryAdvanced->relationLoaded('user') && $salaryAdvanced->user !== null
            ? [
                'id' => $salaryAdvanced->user->id,
                'name' => $salaryAdvanced->user->name,
                'email' => $salaryAdvanced->user->email,
            ]
            : null;

        return new self(
            id: (int) $salaryAdvanced->id,
            employeeId: $salaryAdvanced->employee_id !== null ? (int) $salaryAdvanced->employee_id : null,
            month: $salaryAdvanced->month !== null ? (string) $salaryAdvanced->month : null,
            year: $salaryAdvanced->year !== null ? (int) $salaryAdvanced->year : null,
            amount: $salaryAdvanced->amount !== null ? (float) $salaryAdvanced->amount : null,
            reason: $salaryAdvanced->reason !== null ? (string) $salaryAdvanced->reason : null,
            status: $salaryAdvanced->status !== null ? (string) $salaryAdvanced->status : null,
            rejectReason: $salaryAdvanced->rejectReason !== null ? (string) $salaryAdvanced->rejectReason : null,
            approvedUser: $salaryAdvanced->user?->name ?? ($salaryAdvanced->approved_user !== null ? (string) $salaryAdvanced->approved_user : null),
            approvedAt: $salaryAdvanced->approved_at?->toDateTimeString(),
            employee: $employeeData,
            user: $userData,
        );
    }

    public function toArray(): array
    {
        $data = [
            'id' => $this->id,
            'employee_id' => $this->employeeId,
            'month' => $this->month,
            'year' => $this->year,
            'amount' => $this->amount,
            'reason' => $this->reason,
            'status' => $this->status,
            'rejectReason' => $this->rejectReason,
            'approved_user' => $this->approvedUser,
            'approved_at' => $this->approvedAt,
        ];

        if ($this->employee !== null) {
            $data['employee'] = $this->employee;
        }

        if ($this->user !== null) {
            $data['user'] = $this->user;
        }

        return $data;
    }
}
