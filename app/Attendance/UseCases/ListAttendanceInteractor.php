<?php

namespace App\Attendance\UseCases;

use App\Attendance\Entities\Models\Attendance;
use App\Attendance\Entities\Models\AttendanceImport;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ListAttendanceInteractor
{
    public function execute(
        ?string $search = null,
        ?int $perPage = null,
        ?int $importId = null,
        ?int $userEmployeeId = null,
        ?string $date = null
    ): LengthAwarePaginator|Collection {
        $query = Attendance::with('employee');

        if ($userEmployeeId !== null) {
            $query->where('employee_id', $userEmployeeId);
        }

        if ($date) {
            $query->whereDate('date', $date);
        }

        if ($search) {
            $query->where(function ($query) use ($search) {
                $query->where('date', 'like', '%'.$search.'%')
                    ->orWhereHas('employee', function ($q) use ($search) {
                        $q->where('first_name', 'like', '%'.$search.'%')
                            ->orWhere('last_name', 'like', '%'.$search.'%');
                    });
            });
        }

        if ($importId) {
            $query->where('import_id', $importId);
        }

        $query->latest('date');

        return $perPage
            ? $query->paginate($perPage)
            : $query->get();
    }

    public function getImportStatus(?int $importId, ?int $userEmployeeId = null): ?AttendanceImport
    {
        if (! $importId || $importId <= 0) {
            return null;
        }

        return AttendanceImport::query()
            ->when($userEmployeeId !== null, fn ($q) => $q->where('employee_id', $userEmployeeId))
            ->findOrFail($importId);
    }
}
