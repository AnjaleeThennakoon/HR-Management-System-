<?php

namespace App\User\UseCases;

use App\User\Entities\Models\User;
use App\User\UseCases\Data\UserDTO;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Throwable;

class StoreUserInteractor
{
    /**
     * @throws Throwable
     */
    public function execute(UserDTO $dto): UserDTO
    {
        return DB::transaction(function () use ($dto) {
            $user = User::create([
                'email' => $dto->email,
                'password' => Hash::make((string) $dto->password),
                'employee_id' => $dto->employeeId,
            ]);

            $role = Role::firstOrCreate([
                'name' => 'employee',
                'guard_name' => 'web',
            ]);

            $user->assignRole($role);
            $user->loadMissing('employee');

            return UserDTO::fromModel($user);
        });
    }
}
