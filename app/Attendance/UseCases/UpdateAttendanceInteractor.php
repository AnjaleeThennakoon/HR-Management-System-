<?php

namespace App\Attendance\UseCases;

use App\Attendance\Entities\Models\Attendance;
use App\Attendance\UseCases\Request\AttendanceRequest;

class UpdateAttendanceInteractor
{
    public function execute(AttendanceRequest $attendanceRequest, Attendance $attendance): Attendance
    {
        $attendance = Attendance::findOrFail($attendance->id);

        $attendance->update($attendanceRequest->validated());

        return $attendance->refresh();
    }
}
