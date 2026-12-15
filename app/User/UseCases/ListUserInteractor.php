<?php

namespace App\User\UseCases;

use App\User\Entities\Models\User;
use App\User\UseCases\Data\UserDTO;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ListUserInteractor
{
    public function execute(?string $search = null, ?int $perPage = null): LengthAwarePaginator|Collection
    {
        $query = User::with(['roles', 'employee'])
            ->whereNotNull('employee_id')
            ->whereDoesntHave('roles', function ($roleQuery) {
                $roleQuery->where('name', 'admin');
            })
            ->where(function ($q) {
                $q->whereNull('role')
                    ->orWhere('role', '!=', 'admin');
            })
            ->latest();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('email', 'like', "%{$search}%")
                    ->orWhereHas('employee', function ($employeeQuery) use ($search) {
                        $employeeQuery->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%");
                    });
            });
        }

        $paginator = $perPage
            ? $query->paginate($perPage)
            : $query->paginate(10);

        return $paginator->through(
            fn (User $user): array => UserDTO::fromModel($user)->toArray()
        );
    }
}
