<?php


namespace App\Attendance\UseCases\Data;

use App\Attendance\UseCases\Request\MonthlyReportRequest;

readonly class MonthlyReportInputDTO
{
    public function __construct(
        public ?int $employeeId = null,
        public ?int $month = null,
        public ?int $year = null,
        public int  $totalLateMinutes = 0,
        public int  $totalOtMinutes = 0,
        public int  $totalNoPayDays = 0,
    )
    {
    }

    public static function fromRequest(MonthlyReportRequest $request): self
    {
        $validated = $request->validated();

        return new self(
            employeeId: isset($validated['employee_id']) ? (int)$validated['employee_id'] : null,
            month: isset($validated['month']) ? (int)$validated['month'] : null,
            year: isset($validated['year']) ? (int)$validated['year'] : null,
            totalLateMinutes: isset($validated['total_late_minutes']) ? (int)$validated['total_late_minutes'] : 0,
            totalOtMinutes: isset($validated['total_ot_minutes']) ? (int)$validated['total_ot_minutes'] : 0,
            totalNoPayDays: isset($validated['total_no_pay_days']) ? (int)$validated['total_no_pay_days'] : 0,
        );
    }
}
