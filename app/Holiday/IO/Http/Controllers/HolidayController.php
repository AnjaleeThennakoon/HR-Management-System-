<?php

namespace App\Holiday\IO\Http\Controllers;

use App\Holiday\Entities\Models\Holiday;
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

    public function store(HolidayRequest $holidayRequest, StoreHolidayInteractor $storeHolidayInteractor): JsonResponse
    {
        $holiday = $storeHolidayInteractor->execute($holidayRequest);

        return response()->json([
            'message' => 'Holiday has been successfully created.',
            'data' => $holiday,
        ], 201);
    }

    public function update(string $holiday, HolidayRequest $holidayRequest, UpdateHolidayInteractor $updateHolidayInteractor): JsonResponse
    {
        $holidayModel = Holiday::findOrFail($holiday);

        $updatedHoliday = $updateHolidayInteractor->execute($holidayRequest, $holidayModel);

        return response()->json([
            'message' => 'Holiday has been successfully updated.',
            'data' => $updatedHoliday,
        ]);
    }

    public function destroy(string $holiday, DeleteHolidayInteractor $deleteHolidayInteractor): JsonResponse
    {
        $deleteHolidayInteractor->execute($holiday);

        return response()->json([
            'message' => 'Holiday has been successfully deleted.',
        ]);
    }
}
