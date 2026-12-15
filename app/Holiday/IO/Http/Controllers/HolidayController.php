<?php

namespace App\Holiday\IO\Http\Controllers;

use App\Holiday\Entities\Models\Holiday;
use App\Holiday\UseCases\Data\HolidayDTO;
use App\Holiday\UseCases\DeleteHolidayInteractor;
use App\Holiday\UseCases\ListHolidayInteractor;
use App\Holiday\UseCases\Request\HolidayRequest;
use App\Holiday\UseCases\StoreHolidayInteractor;
use App\Holiday\UseCases\UpdateHolidayInteractor;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class HolidayController extends Controller
{
    public function index(ListHolidayInteractor $listHolidayInteractor): JsonResponse
    {
        $holidays = $listHolidayInteractor->execute(
            request('search'),
            request('per_page')
        );

        return response()->json([
            'holidays' => $holidays,
        ]);
    }

    public function store(
        HolidayRequest $holidayRequest,
        StoreHolidayInteractor $storeHolidayInteractor
    ): JsonResponse {
        $dto = HolidayDTO::fromRequest($holidayRequest);
        $createdDto = $storeHolidayInteractor->execute($dto);

        return response()->json([
            'message' => 'Holiday has been successfully created.',
            'data' => $createdDto->toArray(),
        ], 201);
    }

    public function update(
        string $holiday,
        HolidayRequest $holidayRequest,
        UpdateHolidayInteractor $updateHolidayInteractor
    ): JsonResponse {
        $holidayModel = Holiday::findOrFail($holiday);
        $dto = HolidayDTO::fromRequest($holidayRequest, (int) $holidayModel->id);
        $updatedDto = $updateHolidayInteractor->execute($dto, $holidayModel);

        return response()->json([
            'message' => 'Holiday has been successfully updated.',
            'data' => $updatedDto->toArray(),
        ]);
    }

    public function destroy(
        string $holiday,
        DeleteHolidayInteractor $deleteHolidayInteractor
    ): JsonResponse {
        $deleteHolidayInteractor->execute($holiday);

        return response()->json([
            'message' => 'Holiday has been successfully deleted.',
        ]);
    }
}
