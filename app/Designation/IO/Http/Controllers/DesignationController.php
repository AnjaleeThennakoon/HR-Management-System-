<?php

namespace App\Designation\IO\Http\Controllers;

use App\Designation\Entities\Models\Designation;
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

        $allDesignations = Designation::select('id', 'name', 'level')
            ->orderBy('level')
            ->orderBy('name')
            ->get();

        return response()->json([
            'designations' => $designations,
            'allDesignations' => $allDesignations,
        ]);
    }

    public function store(DesignationRequest $designationRequest, StoreDesignationInteractor $storeDesignationInteractor): JsonResponse
    {
        $designation = $storeDesignationInteractor->execute($designationRequest);

        return response()->json([
            'message' => 'Designation created successfully.',
            'data' => $designation,
        ], 201);
    }

    public function update(DesignationRequest $designationRequest, string $designation, UpdateDesignationInteractor $updateDesignationInteractor): JsonResponse
    {
        $updated = $updateDesignationInteractor->execute($designationRequest);

        return response()->json([
            'message' => 'Designation updated successfully.',
            'data' => $updated,
        ]);
    }

    public function destroy(string $designation, DeleteDesignationInteractor $deleteDesignationInteractor): JsonResponse
    {
        $deleteDesignationInteractor->execute($designation);

        return response()->json([
            'message' => 'Designation deleted successfully.',
        ]);
    }
}
