<?php

namespace App\Report\UseCases\Data;

readonly class MonthlyReportTotalsDTO
{
    public function __construct(
        public int $presentDays,
        public int $absentDays,
        public int $lateMinutes,
        public int $otMinutes,
        public int $leaveDays,
        public int $workHours,
    ) {}

    public function toArray(): array
    {
        return [
            'present_days' => $this->presentDays,
            'absent_days' => $this->absentDays,
            'late_minutes' => $this->lateMinutes,
            'ot_minutes' => $this->otMinutes,
            'leave_days' => $this->leaveDays,
            'work_hours' => $this->workHours,
        ];
    }
}
