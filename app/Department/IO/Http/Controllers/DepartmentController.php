<?php

namespace App\Department\IO\Http\Controllers;

use App\Department\UseCases\CreateDepartmentInteractor;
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
