<?php

namespace App\Designation\IO\Http\Controllers;

use App\Designation\Entities\Models\Designation;
use App\Designation\UseCases\Data\DesignationDTO;
use App\Designation\UseCases\DeleteDesignationInteractor;
use App\Designation\UseCases\ListDesignationInteractor;
use App\Designation\UseCases\Request\DesignationRequest;
use App\Designation\UseCases\StoreDesignationInteractor;
use App\Designation\UseCases\UpdateDesignationInteractor;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class DesignationController extends Controller
{
    public function index(ListDesignationInteractor $listDesignationInteractor): JsonResponse
    {
        $designations = $listDesignationInteractor->execute(
            request('search'),
            request('per_page')
        );

        $allDesignations = Designation::query()
            ->select(['id', 'name', 'level'])
            ->orderBy('level')
            ->orderBy('name')
            ->get()
            ->map(fn (Designation $designation): array => [
                'id' => (int) $designation->id,
                'name' => (string) $designation->name,
                'level' => $designation->level !== null ? (int) $designation->level : null,
            ])
            ->values();

        return response()->json([
            'designations' => $designations,
            'allDesignations' => $allDesignations,
        ]);
    }

    public function store(
        DesignationRequest $designationRequest,
        StoreDesignationInteractor $storeDesignationInteractor
    ): JsonResponse {
        $dto = DesignationDTO::fromRequest($designationRequest);
        $createdDto = $storeDesignationInteractor->execute($dto);

        return response()->json([
            'message' => 'Designation created successfully.',
            'data' => $createdDto->toArray(),
        ], 201);
    }

    public function update(
        DesignationRequest $designationRequest,
        string $designation,
        UpdateDesignationInteractor $updateDesignationInteractor
    ): JsonResponse {
        $dto = DesignationDTO::fromRequest($designationRequest);
        $updatedDto = $updateDesignationInteractor->execute($designation, $dto);

        return response()->json([
            'message' => 'Designation updated successfully.',
            'data' => $updatedDto->toArray(),
        ]);
    }

    public function destroy(
        string $designation,
        DeleteDesignationInteractor $deleteDesignationInteractor
    ): JsonResponse {
        $deleteDesignationInteractor->execute($designation);

        return response()->json([
            'message' => 'Designation deleted successfully.',
        ]);
    }
}
