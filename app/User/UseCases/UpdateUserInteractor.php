<?php

namespace App\User\UseCases;

use App\User\Entities\Models\User;
use App\User\UseCases\Data\UserDTO;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Throwable;

class UpdateUserInteractor
{
    /**
     * @throws Throwable
     */
    public function execute(string $id, UserDTO $dto): UserDTO
    {
        return DB::transaction(function () use ($id, $dto) {
            $user = User::findOrFail($id);

            $updateData = [
                'email' => $dto->email,
            ];

            if (! empty($dto->employeeId)) {
                $updateData['employee_id'] = $dto->employeeId;
            }

            if (! empty($dto->password)) {
                $updateData['password'] = Hash::make($dto->password);
            }

            $user->update($updateData);
            $user->load('employee');

            return UserDTO::fromModel($user->refresh());
        });
    }
}
