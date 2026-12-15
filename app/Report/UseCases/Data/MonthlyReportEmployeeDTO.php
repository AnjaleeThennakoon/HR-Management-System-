<?php

namespace App\Report\UseCases\Data;

readonly class MonthlyReportEmployeeDTO
{
    public function __construct(
        public string $employeeId,
        public string $firstName,
        public string $lastName,
        public int $presentCount,
        public int $absentCount,
        public float $otHours,
        public int $otMinutes,
        public int $lateMinutes,
        public int $leaveDays,
        public string $status,
    ) {}

    public function toArray(): array
    {
        return [
            'employee_id' => $this->employeeId,
            'first_name' => $this->firstName,
            'last_name' => $this->lastName,
            'present_count' => $this->presentCount,
            'absent_count' => $this->absentCount,
            'ot_hours' => $this->otHours,
            'ot_minutes' => $this->otMinutes,
            'late_minutes' => $this->lateMinutes,
            'leave_days' => $this->leaveDays,
            'status' => $this->status,
        ];
    }
}
