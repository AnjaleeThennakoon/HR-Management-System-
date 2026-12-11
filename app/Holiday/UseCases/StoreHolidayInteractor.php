<?php

namespace App\Holiday\UseCases;

use App\Holiday\Entities\Models\Holiday;
use App\Holiday\UseCases\Request\HolidayRequest;

class StoreHolidayInteractor
{
    public function execute(HolidayRequest $holidayRequest)
    {
        $holiday = $holidayRequest->validated();

        return Holiday::create($holiday);
    }
}
