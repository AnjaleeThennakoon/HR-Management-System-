<?php

namespace App\Report\UseCases\Data;

readonly class DailyReportRowDTO
{
    public function __construct(
        public string $employeeId,
        public ?int $attendanceId,
        public string $firstName,
        public string $lastName,
        public ?string $inTime,
        public ?string $outTime,
        public int $workHours,
        public int $otMinutes,
        public int $lateMinutes,
        public string $status,
        public string $attendanceDate,
    ) {}

    public function toArray(): array
    {
        return [
            'employee_id' => $this->employeeId,
            'attendance_id' => $this->attendanceId,
            'first_name' => $this->firstName,
            'last_name' => $this->lastName,
            'in_time' => $this->inTime,
            'out_time' => $this->outTime,
            'work_hours' => $this->workHours,
            'ot_minutes' => $this->otMinutes,
            'late_minutes' => $this->lateMinutes,
            'status' => $this->status,
            'attendance_date' => $this->attendanceDate,
        ];
    }
}
