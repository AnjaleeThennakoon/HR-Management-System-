<?php

namespace App\Department\IO\Http\Controllers;

use App\Department\UseCases\CreateDepartmentInteractor;
use App\Department\UseCases\Data\DepartmentDTO;
use App\Department\UseCases\DeleteDepartmentInteractor;
use App\Department\UseCases\ListDepartmentInteractor;
use App\Department\UseCases\Request\DepartmentRequest;
use App\Department\UseCases\UpdateDepartmentInteractor;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class DepartmentController extends Controller
{
    public function index(ListDepartmentInteractor $listDepartmentInteractor): JsonResponse
    {
        $departments = $listDepartmentInteractor->execute(
            request('search'),
            request('per_page')
        );

        return response()->json([
            'departments' => $departments,
        ]);
    }

    public function store(DepartmentRequest $departmentRequest, CreateDepartmentInteractor $createDepartmentInteractor): JsonResponse
    {
        $dto = DepartmentDTO::fromRequest($departmentRequest);
        $createdDto = $createDepartmentInteractor->execute($dto);

        return response()->json([
            'message' => 'Department has been successfully created.',
            'data' => $createdDto->toArray(),
        ], 201);
    }

    public function update(DepartmentRequest $request, string $id, UpdateDepartmentInteractor $updateDepartmentInteractor): JsonResponse
    {
        $dto = DepartmentDTO::fromRequest($request, (int) $id);
        $updatedDto = $updateDepartmentInteractor->execute($id, $dto);

        return response()->json([
            'message' => 'Department has been successfully updated.',
            'data' => $updatedDto->toArray(),
        ]);
    }

    public function destroy(string $id, DeleteDepartmentInteractor $deleteDepartmentInteractor): JsonResponse
    {
        $deleteDepartmentInteractor->execute($id);

        return response()->json([
            'message' => 'Department has been successfully deleted.',
        ]);
    }
}
