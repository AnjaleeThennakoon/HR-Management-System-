<?php

namespace App\User\IO\Http\controllers;

use App\Employee\Entities\Models\Employee;
use App\Http\Controllers\Controller;
use App\User\Entities\Models\User;
use App\User\UseCases\Data\UserDTO;
use App\User\UseCases\DeleteUserInteractor;
use App\User\UseCases\ListUserInteractor;
use App\User\UseCases\Request\UserRequest;
use App\User\UseCases\StoreUserInteractor;
use App\User\UseCases\UpdateUserInteractor;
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
        $dto = UserDTO::fromRequest($userRequest);
        $createdDto = $storeUserInteractor->execute($dto);

        return response()->json([
            'message' => 'Employee account created successfully.',
            'data' => $createdDto->toArray(),
        ], 201);
    }

    /**
     * @throws Throwable
     */
    public function update(string $user, UserRequest $userRequest, UpdateUserInteractor $updateUserInteractor): JsonResponse
    {
        $dto = UserDTO::fromRequest($userRequest, (int) $user);
        $updatedDto = $updateUserInteractor->execute($user, $dto);

        return response()->json([
            'message' => 'Employee account updated successfully.',
            'data' => $updatedDto->toArray(),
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
