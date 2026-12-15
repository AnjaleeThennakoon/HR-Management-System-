<?php

namespace App\Attendance\UseCases;

use App\Attendance\Entities\Models\Attendance;
use App\Attendance\UseCases\Data\AttendanceDTO;

class UpdateAttendanceInteractor
{
    public function execute(AttendanceDTO $dto, Attendance $attendance): AttendanceDTO
    {
        $attendance = Attendance::findOrFail($attendance->id);
        $attendance->update($dto->toUpdateArray());

        return AttendanceDTO::fromModel($attendance->refresh());
    }
}
