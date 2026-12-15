<?php


namespace App\Leave\UseCases\Data;

readonly class LeaveBalanceQueryDTO
{
    public function __construct(
        public int     $employeeId,
        public ?string $leaveType = null,
        public ?int    $excludeLeaveId = null,
    )
    {
    }

    public static function fromArray(array $validated): self
    {
        return new self(
            employeeId: (int)$validated['employee_id'],
            leaveType: !empty($validated['leave_type']) ? (string)$validated['leave_type'] : null,
            excludeLeaveId: isset($validated['exclude_leave_id']) ? (int)$validated['exclude_leave_id'] : null,
        );
    }
}
