<?php

namespace App\Report\UseCases;

use App\Attendance\Entities\Models\Attendance;
use App\Employee\Entities\Models\Employee;
use App\Leave\Entities\Models\Leave;
use App\Report\UseCases\Data\MonthlyReportEmployeeDTO;
use App\Report\UseCases\Data\MonthlyReportTotalsDTO;
use Carbon\Carbon;

class ShowMonthlyReportInteractor
{
    public function execute(string $month): array
    {
        $monthStart = Carbon::parse($month)->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();

        $attendances = Attendance::query()
            ->whereBetween('date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->get()
            ->groupBy('employee_id');

        $leavesByEmployee = Leave::query()
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $monthEnd->toDateString())
            ->whereDate('end_date', '>=', $monthStart->toDateString())
            ->get(['employee_id', 'start_date', 'end_date'])
            ->groupBy('employee_id');

        $workingDays = collect(range(1, $monthStart->daysInMonth))
            ->filter(fn (int $day) => ! $monthStart->copy()->day($day)->isWeekend())
            ->count();

        $employees = Employee::query()
            ->orderBy('employee_id')
            ->get()
            ->map(function (Employee $employee) use ($attendances, $leavesByEmployee, $monthStart, $monthEnd, $workingDays): array {
                $records = $attendances->get($employee->id, collect());

                $presentCount = $records->filter(
                    fn (Attendance $a) => $a->in_time && $a->out_time
                )->count();

                $overtimeMinutes = (int) $records->sum('ot_minutes');
                $lateMinutes = (int) $records->sum('late_minutes');

                $leaveDays = (int) $leavesByEmployee->get($employee->id, collect())
                    ->sum(function (Leave $leave) use ($monthStart, $monthEnd): int {
                        $leaveStart = Carbon::parse($leave->start_date);
                        $leaveEnd = Carbon::parse($leave->end_date);
                        $overlapStart = $leaveStart->greaterThan($monthStart) ? $leaveStart : $monthStart;
                        $overlapEnd = $leaveEnd->lessThan($monthEnd) ? $leaveEnd : $monthEnd;

                        return $overlapStart->diffInDays($overlapEnd) + 1;
                    });

                $absentCount = max(0, $workingDays - $presentCount);

                return (new MonthlyReportEmployeeDTO(
                    employeeId: (string) $employee->employee_id,
                    firstName: (string) $employee->first_name,
                    lastName: (string) $employee->last_name,
                    presentCount: $presentCount,
                    absentCount: $absentCount,
                    otHours: round($overtimeMinutes / 60, 2),
                    otMinutes: $overtimeMinutes,
                    lateMinutes: $lateMinutes,
                    leaveDays: $leaveDays,
                    status: $presentCount > 0 ? 'Present' : 'Absent',
                ))->toArray();
            });

        $totalsDto = new MonthlyReportTotalsDTO(
            presentDays: (int) $employees->sum('present_count'),
            absentDays: (int) $employees->sum('absent_count'),
            lateMinutes: (int) $attendances->flatten()->sum('late_minutes'),
            otMinutes: (int) $attendances->flatten()->sum('ot_minutes'),
            leaveDays: (int) $employees->sum('leave_days'),
            workHours: (int) $attendances->flatten()->sum(function (Attendance $a): int {
                if (! $a->in_time || ! $a->out_time) {
                    return 0;
                }

                return (int) Carbon::parse($a->in_time)->diffInHours(Carbon::parse($a->out_time));
            }),
        );

        return [
            'employees' => $employees->all(),
            'totals' => $totalsDto->toArray(),
        ];
    }
}
