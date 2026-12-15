<?php

namespace App\Department\UseCases;

use App\Department\Entities\Models\Department;
use App\Department\UseCases\Data\DepartmentDTO;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ListDepartmentInteractor
{
    public function execute(?string $search = null, ?int $perPage = null): LengthAwarePaginator|Collection
    {
        $query = Department::query();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%");
            });
        }

        if ($perPage) {
            return $query->paginate($perPage)->through(
                fn (Department $department): array => DepartmentDTO::fromModel($department)->toArray()
            );
        }

        return $query->get()
            ->map(fn (Department $department): array => DepartmentDTO::fromModel($department)->toArray())
            ->values();
    }
}
