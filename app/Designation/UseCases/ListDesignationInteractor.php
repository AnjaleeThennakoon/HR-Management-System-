<?php

namespace App\Designation\UseCases;

use App\Designation\Entities\Models\Designation;
use App\Designation\UseCases\Data\DesignationDTO;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListDesignationInteractor
{
    public function execute(?string $search = null, ?int $perPage = 10): LengthAwarePaginator
    {
        return Designation::query()
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->orderBy('level')
            ->orderBy('upper_level')
            ->orderBy('name')
            ->paginate($perPage)
            ->through(fn (Designation $designation): array => DesignationDTO::fromModel($designation)->toArray());
    }
}
