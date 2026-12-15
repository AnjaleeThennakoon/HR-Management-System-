<?php

namespace App\Report\UseCases;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use SebastianBergmann\CodeCoverage\Report\Xml\Report;

class ListReportInteractor
{
    public function execute(?string $search = null, int $perPage = 10): LengthAwarePaginator
    {
        return Report::query()
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('employee_name', 'like', "%{$search}%")
                        ->orWhere('month', 'like', "%{$search}%");
                });
            })
            ->paginate($perPage);
    }
}
