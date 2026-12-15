<?php

namespace App\Report\UseCases;

use App\Attendance\Entities\Models\Attendance;
use App\Employee\Entities\Models\Employee;
use App\Report\UseCases\Data\DailyReportRowDTO;
use Carbon\Carbon;

class ShowDailyReportInteractor
{
    public function execute(string $date): array
    {
        $attendances = Attendance::whereDate('date', $date)
            ->get()
            ->keyBy('employee_id');

        return Employee::orderBy('employee_id')
            ->get()
            ->map(function (Employee $employee) use ($attendances, $date): array {
                $attendance = $attendances->get($employee->id);

                $inTime = $attendance?->in_time;
                $outTime = $attendance?->out_time;

                $workingHours = ($inTime && $outTime)
                    ? (int) Carbon::parse($inTime)->diffInHours(Carbon::parse($outTime))
                    : 0;

                $status = match (true) {
                    $inTime && $outTime => 'Present',
                    $inTime || $outTime => 'Incomplete',
                    default => 'Absent',
                };

                return (new DailyReportRowDTO(
                    employeeId: (string) $employee->employee_id,
                    attendanceId: $attendance?->id !== null ? (int) $attendance->id : null,
                    firstName: (string) $employee->first_name,
                    lastName: (string) $employee->last_name,
                    inTime: $inTime,
                    outTime: $outTime,
                    workHours: $workingHours,
                    otMinutes: (int) ($attendance?->ot_minutes ?? 0),
                    lateMinutes: (int) ($attendance?->late_minutes ?? 0),
                    status: $status,
                    attendanceDate: (string) ($attendance?->date ?? $date),
                ))->toArray();
            })
            ->toArray();
    }
}
