<?php

namespace App\Employee\UseCases;

use App\Employee\Entities\Models\Employee;
use App\Employee\UseCases\Data\EmployeeDTO;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ListEmployeeInteractor
{
    public function execute(?string $search = null, ?int $perPage = null): LengthAwarePaginator|Collection
    {
        $query = Employee::with(['department', 'designation']);

        $user = request()->user();
        if ($user && ! $user->hasApplicationRole('admin')) {
            $query->whereKey($user->employee?->id ?? 0);
        }

        if ($search) {
            $query->where(function ($query) use ($search) {
                $query->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('nic', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%")
                    ->orWhere('date_of_birth', 'like', "%{$search}%")
                    ->orWhere('salary', 'like', "%{$search}%")
                    ->orWhereHas('department', function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('designation', function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($perPage) {
            return $query->paginate($perPage)->through(
                fn (Employee $employee): array => EmployeeDTO::fromModel($employee)->toArray()
            );
        }

        return $query->get()
            ->map(fn (Employee $employee): array => EmployeeDTO::fromModel($employee)->toArray())
            ->values();
    }
}
