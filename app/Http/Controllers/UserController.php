<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\User;
use App\UseCases\User\DeleteUserInteractor;
use App\UseCases\User\ListUserInteractor;
use App\UseCases\User\Request\UserRequest;
use App\UseCases\User\StoreUserInteractor;
use App\UseCases\User\UpdateUserInteractor;
use Illuminate\Http\JsonResponse;
use Throwable;

class UserController extends Controller
{
    public function index(ListUserInteractor $listUserInteractor): JsonResponse
    {
        $users = $listUserInteractor->execute(
            request('search'),
            request('per_page')
        );

        $employees = Employee::orderBy('employee_id')->get();
        $assignedEmployeeIds = User::query()
            ->whereNotNull('employee_id')
            ->pluck('employee_id')
            ->all();

        return response()->json([
            'users' => $users,
            'employees' => $employees,
            'assignedEmployeeIds' => $assignedEmployeeIds,
        ]);
    }

    /**
     * @throws Throwable
     */
    public function store(UserRequest $userRequest, StoreUserInteractor $storeUserInteractor): JsonResponse
    {
        $user = $storeUserInteractor->execute($userRequest->validated());

        return response()->json([
            'message' => 'Employee account created successfully.',
            'data' => $user,
        ], 201);
    }

    public function update(string $user, UserRequest $userRequest, UpdateUserInteractor $updateUserInteractor): JsonResponse
    {
        $data = $userRequest->validated();
        $data['id'] = $user;

        $updatedUser = $updateUserInteractor->execute($data);

        return response()->json([
            'message' => 'Employee account updated successfully.',
            'data' => $updatedUser,
        ]);
    }

    /**
     * @throws Throwable
     */
    public function destroy(string $user, DeleteUserInteractor $deleteUserInteractor): JsonResponse
    {
        $deleteUserInteractor->execute($user);

        return response()->json([
            'message' => 'Employee account deleted successfully.',
        ]);
    }
}
