<?php

namespace App\Report\UseCases;

use App\Attendance\Entities\Models\Attendance;
use App\Report\UseCases\Data\DateRangeDTO;
use App\Report\UseCases\Data\LateHourRecordDTO;
use Carbon\Carbon;

class ShowLateHoursReportInteractor
{
    /**
     * @return array{dateRange: array{start: string, end: string}, lateHours: array<int, array>}
     */
    public function execute(DateRangeDTO $dateRange): array
    {
        $start = $dateRange->startOfDay();
        $end = $dateRange->endOfDay();

        $lateEmployees = [];

        $attendances = Attendance::with('employee')
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->get();

        foreach ($attendances as $attendance) {
            if (! $attendance->employee || ! $attendance->in_time) {
                continue;
            }

            $scheduledIn = Carbon::parse($attendance->date.' '.$attendance->employee->shift_in);
            $actualIn = Carbon::parse($attendance->date.' '.$attendance->in_time);

            if ($actualIn->greaterThan($scheduledIn)) {
                $lateMinutes = (int) $scheduledIn->diffInMinutes($actualIn);

                $record = new LateHourRecordDTO(
                    employee: trim($attendance->employee->first_name.' '.$attendance->employee->last_name),
                    date: (string) $attendance->date,
                    scheduledIn: $scheduledIn->format('H:i'),
                    actualIn: $actualIn->format('H:i'),
                    lateMinutes: $lateMinutes,
                    employeeId: (int) $attendance->employee->id,
                );

                $lateEmployees[] = $record->toArray();

                $attendance->update(['late_minutes' => $lateMinutes]);
            }
        }

        return [
            'dateRange' => (new DateRangeDTO(
                start: $start->toDateString(),
                end: $end->toDateString(),
            ))->toArray(),
            'lateHours' => $lateEmployees,
        ];
    }
}
