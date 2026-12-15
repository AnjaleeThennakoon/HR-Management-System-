<?php

namespace App\Employee\IO\Http\Controllers;

use App\Department\Entities\Models\Department;
use App\Designation\Entities\Models\Designation;
use App\Employee\Entities\Models\Employee;
use App\Employee\UseCases\Data\EmployeeDTO;
use App\Employee\UseCases\DeleteEmployeeInteractor;
use App\Employee\UseCases\ListEmployeeInteractor;
use App\Employee\UseCases\Request\EmployeeRequest;
use App\Employee\UseCases\StoreEmployeeInteractor;
use App\Employee\UseCases\UpdateEmployeeInteractor;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class EmployeeController extends Controller
{
    public function index(ListEmployeeInteractor $listEmployeeInteractions): JsonResponse
    {
        $employees = $listEmployeeInteractions->execute(
            request('search'),
            request('per_page')
        );

        return response()->json([
            'employees' => $employees,
            'departments' => Department::select('id', 'name')->get(),
            'designations' => Designation::select('id', 'name')->get(),
        ]);
    }

    public function store(EmployeeRequest $employeeRequest, StoreEmployeeInteractor $storeEmployeeInteractor): JsonResponse
    {
        abort_unless(auth()->user()?->hasApplicationRole('admin'), 403);

        $dto = EmployeeDTO::fromRequest($employeeRequest);
        $createdDto = $storeEmployeeInteractor->execute($dto);

        return response()->json([
            'message' => 'Employee has been successfully created.',
            'data' => $createdDto-> toArray(),
        ], 201);
    }

    public function update(string $id, EmployeeRequest $employeeRequest, UpdateEmployeeInteractor $updateEmployeeInteractor): JsonResponse
    {
        $user = auth()->user();
        $isAdmin = $user?->hasApplicationRole('admin') ?? false;
        $employeeQuery = Employee::query();

        if (! $isAdmin) {
            $employeeQuery->whereKey($user?->employee?->id ?? 0);
        }

        $employee = $employeeQuery->findOrFail($id);

        $dto = EmployeeDTO::fromRequest($employeeRequest,(int)$employee->id);
        $updatedDto = $updateEmployeeInteractor->execute($dto,$employee,$isAdmin);

        return response()->json([
            'message' => 'Employee has been successfully updated.',
            'data' => $updatedDto-> toArray(),
        ]);
    }

    public function destroy(string $id, DeleteEmployeeInteractor $deleteEmployeeInteractor): JsonResponse
    {
        abort_unless(auth()->user()?->hasApplicationRole('admin'), 403);

        $deleteEmployeeInteractor->execute($id);

        return response()->json([
            'message' => 'Employee has been successfully deleted.',
        ]);
    }
}
