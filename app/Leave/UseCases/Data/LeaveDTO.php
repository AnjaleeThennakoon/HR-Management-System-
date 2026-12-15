<?php

namespace App\Leave\UseCases\Data;

use App\Leave\Entities\Models\Leave;
use App\Leave\UseCases\Request\LeaveRequest;

readonly class LeaveDTO
{
    public function __construct(
        public ?int $id = null,
        public ?int $employeeId = null,
        public ?string $leaveType = null,
        public ?string $startDate = null,
        public ?string $endDate = null,
        public ?string $reason = null,
        public ?string $status = null,
        public ?string $remarks = null,
        public ?string $approvedUser = null,
        public ?string $approvedAt = null,
        public ?array $employee = null,
        public ?array $user = null,
    ) {}

    public static function fromRequest(LeaveRequest $request, ?int $id = null): self
    {
        $validated = $request->validated();

        return new self(
            id: $id,
            employeeId: isset($validated['employee_id']) ? (int) $validated['employee_id'] : null,
            leaveType: isset($validated['leave_type']) ? (string) $validated['leave_type'] : null,
            startDate: isset($validated['start_date']) ? (string) $validated['start_date'] : null,
            endDate: isset($validated['end_date']) ? (string) $validated['end_date'] : null,
            reason: isset($validated['reason']) ? (string) $validated['reason'] : null,
            status: isset($validated['status']) ? (string) $validated['status'] : null,
            remarks: isset($validated['remarks']) ? (string) $validated['remarks'] : null,
        );
    }

    public static function fromModel(Leave $leave): self
    {
        $employeeData = $leave->relationLoaded('employee') && $leave->employee !== null
            ? [
                'id' => $leave->employee->id,
                'employee_id' => $leave->employee->employee_id,
                'first_name' => $leave->employee->first_name,
                'last_name' => $leave->employee->last_name,
            ]
            : null;

        $userData = $leave->relationLoaded('user') && $leave->user !== null
            ? [
                'id' => $leave->user->id,
                'name' => $leave->user->name,
                'email' => $leave->user->email,
            ]
            : null;

        return new self(
            id: (int) $leave->id,
            employeeId: $leave->employee_id !== null ? (int) $leave->employee_id : null,
            leaveType: $leave->leave_type !== null ? (string) $leave->leave_type : null,
            startDate: $leave->start_date !== null ? (string) $leave->start_date : null,
            endDate: $leave->end_date !== null ? (string) $leave->end_date : null,
            reason: $leave->reason !== null ? (string) $leave->reason : null,
            status: $leave->status !== null ? (string) $leave->status : null,
            remarks: $leave->remarks !== null ? (string) $leave->remarks : null,
            approvedUser: $leave->user?->name ?? $leave->approved_user,
            approvedAt: $leave->approved_at?->toDateTimeString(),
            employee: $employeeData,
            user: $userData,
        );
    }

    public function toArray(): array
    {
        $data = [
            'id' => $this->id,
            'employee_id' => $this->employeeId,
            'leave_type' => $this->leaveType,
            'start_date' => $this->startDate,
            'end_date' => $this->endDate,
            'reason' => $this->reason,
            'status' => $this->status,
            'remarks' => $this->remarks,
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
