<?php

namespace App\Http\Controllers;

use App\UseCases\Department\CreateDepartmentInteractor;
use App\UseCases\Department\DeleteDepartmentInteractor;
use App\UseCases\Department\ListDepartmentInteractor;
use App\UseCases\Department\Request\DepartmentRequest;
use App\UseCases\Department\UpdateDepartmentInteractor;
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
        $department = $createDepartmentInteractor->execute($departmentRequest->validated());

        return response()->json([
            'message' => 'Department has been successfully created.',
            'data' => $department,
        ], 201);
    }

    public function update(DepartmentRequest $request, string $id, UpdateDepartmentInteractor $updateDepartmentInteractor): JsonResponse
    {
        $department = $updateDepartmentInteractor->execute($id, $request->validated());

        return response()->json([
            'message' => 'Department has been successfully updated.',
            'data' => $department,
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
