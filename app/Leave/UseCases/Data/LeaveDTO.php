<?php

namespace App\Leave\UseCases\Data;

use App\Leave\Entities\Models\Leave;
use App\Leave\UseCases\Request\LeaveRequest;

readonly class LeaveDTO
{
    public function __construct(
        public ?int $id = null,
        public ?int $employeeId = null,
        public ?int $departmentId = null,
        public ?string $leaveType = null,
        public ?string $type = null,
        public ?string $date = null,
        public ?string $startDate = null,
        public ?string $endDate = null,
        public ?string $day = null,
        public ?string $reason = null,
        public ?string $status = null,
        public ?string $remarks = null,
        public ?int $userId = null,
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
            departmentId: isset($validated['department_id']) ? (int) $validated['department_id'] : null,
            leaveType: isset($validated['leave_type']) ? (string) $validated['leave_type'] : null,
            type: isset($validated['type']) ? (string) $validated['type'] : null,
            date: isset($validated['date']) ? (string) $validated['date'] : null,
            startDate: isset($validated['start_date']) ? (string) $validated['start_date'] : null,
            endDate: isset($validated['end_date']) ? (string) $validated['end_date'] : null,
            day: isset($validated['day']) ? (string) $validated['day'] : null,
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
            departmentId: $leave->department_id !== null ? (int) $leave->department_id : null,
            leaveType: $leave->leave_type !== null ? (string) $leave->leave_type : null,
            type: $leave->type !== null ? (string) $leave->type : null,
            date: $leave->date !== null ? (string) $leave->date : null,
            startDate: $leave->start_date !== null ? (string) $leave->start_date : null,
            endDate: $leave->end_date !== null ? (string) $leave->end_date : null,
            day: $leave->day !== null ? (string) $leave->day : null,
            reason: $leave->reason !== null ? (string) $leave->reason : null,
            status: $leave->status !== null ? (string) $leave->status : null,
            remarks: $leave->remarks !== null ? (string) $leave->remarks : null,
            userId: $leave->user_id !== null ? (int) $leave->user_id : null,
            approvedUser: $leave->approved_user !== null ? (string) $leave->approved_user : null,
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
            'department_id' => $this->departmentId,
            'leave_type' => $this->leaveType,
            'type' => $this->type,
            'date' => $this->date,
            'start_date' => $this->startDate,
            'end_date' => $this->endDate,
            'day' => $this->day,
            'reason' => $this->reason,
            'status' => $this->status,
            'remarks' => $this->remarks,
            'user_id' => $this->userId,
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
