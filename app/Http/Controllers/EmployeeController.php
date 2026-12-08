<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\UseCases\Employee\DeleteEmployeeInteractor;
use App\UseCases\Employee\ListEmployeeInteractor;
use App\UseCases\Employee\Request\EmployeeRequest;
use App\UseCases\Employee\StoreEmployeeInteractor;
use App\UseCases\Employee\UpdateEmployeeInteractor;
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

        $employee = $storeEmployeeInteractor->execute($employeeRequest->validated());

        return response()->json([
            'message' => 'Employee has been successfully created.',
            'data' => $employee,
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

        $updatedEmployee = $updateEmployeeInteractor->execute($employeeRequest, $employee, $isAdmin);

        return response()->json([
            'message' => 'Employee has been successfully updated.',
            'data' => $updatedEmployee,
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
