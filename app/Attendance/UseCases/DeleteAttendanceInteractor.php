<?php

namespace App\Attendance\UseCases;

use App\Attendance\Entities\Models\Attendance;

class DeleteAttendanceInteractor
{
    public function execute(string $id): void
    {
        Attendance::findOrFail($id)->delete();
    }
}
