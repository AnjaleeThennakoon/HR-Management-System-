<?php

namespace App\Holiday\UseCases;

use App\Holiday\Entities\Models\Holiday;
use App\Holiday\UseCases\Data\HolidayDTO;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ListHolidayInteractor
{
    public function execute(?string $search = null, ?int $perPage = 10): LengthAwarePaginator|Collection
    {
        $query = Holiday::query();

        if ($search) {
            $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('date', 'like', "%{$search}%");
            });
        }

        return $query->get()
            ->map(fn (Holiday $holiday): array => HolidayDTO::fromModel($holiday)->toArray())
            ->values();
    }
}
