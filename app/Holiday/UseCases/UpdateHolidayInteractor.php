<?php

namespace App\Holiday\UseCases;

use App\Holiday\Entities\Models\Holiday;
use App\Holiday\UseCases\Data\HolidayDTO;

class UpdateHolidayInteractor
{
    public function execute(HolidayDTO $dto, Holiday $holiday): HolidayDTO
    {
        $holiday->update([
            'name' => $dto->name,
            'date' => $dto->date,
            'type' => $dto->type,
        ]);

        return HolidayDTO::fromModel($holiday->refresh());
    }
}
