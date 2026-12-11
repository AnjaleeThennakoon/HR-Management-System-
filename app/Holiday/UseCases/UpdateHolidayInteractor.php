<?php

namespace App\Holiday\UseCases;

use App\Holiday\Entities\Models\Holiday;
use App\Holiday\UseCases\Request\HolidayRequest;

class UpdateHolidayInteractor
{
    public function execute(HolidayRequest $holidayRequest, Holiday $holiday): Holiday
    {

        $holiday->update($holidayRequest->validated());

        return $holiday->refresh();
    }
}
