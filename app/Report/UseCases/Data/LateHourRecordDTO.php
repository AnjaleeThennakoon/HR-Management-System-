<?php
namespace App\Report\UseCases\Data;
readonly class LateHourRecordDTO
{
    public function __construct(
        public string $employee,
        public string $date,
        public string $scheduledIn,
        public string $actualIn,
        public int    $lateMinutes,
        public int    $employeeId,
    )
    {
    }

    public function toArray(): array
    {
        return [
            'employee' => $this->employee,
            'date' => $this->date,
            'scheduled_in' => $this->scheduledIn,
            'actual_in' => $this->actualIn,
            'late_minutes' => $this->lateMinutes,
            'employee_id' => $this->employeeId,
        ];
    }
}
