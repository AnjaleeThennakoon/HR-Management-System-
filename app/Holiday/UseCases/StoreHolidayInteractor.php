<?php

namespace App\Holiday\UseCases;

use App\Holiday\Entities\Models\Holiday;
use App\Holiday\UseCases\Data\HolidayDTO;
use App\Holiday\UseCases\Request\HolidayRequest;

class StoreHolidayInteractor
{
    public function execute(HolidayDTO $dto): HolidayDTO
    {
        $holiday = Holiday::create([
            'name' => $dto->name,
            'date' => $dto->date,
            'type' => $dto->type,
        ]);

        return HolidayDTO::fromModel($holiday);    }
}
