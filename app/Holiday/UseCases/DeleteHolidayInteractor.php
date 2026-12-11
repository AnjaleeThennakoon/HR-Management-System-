<?php

namespace App\Holiday\UseCases;

use App\Holiday\Entities\Models\Holiday;

class DeleteHolidayInteractor
{
    public function execute(string $id): bool
    {
        $holiday = Holiday::findOrFail($id);

        return $holiday->delete();
    }
}
