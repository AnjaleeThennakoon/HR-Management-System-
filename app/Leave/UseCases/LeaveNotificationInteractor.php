<?php

namespace App\Leave\UseCases;

use App\Leave\Entities\Models\Leave;
use App\Notifications\UseCases\SystemNotification;
use App\User\Entities\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;

class LeaveNotificationInteractor
{
    public function execute(Leave $leaveRequest): void
    {
        $admins = $this->findAdminUsers();

        if ($admins->isEmpty()) {
            return;
        }

        $employeeName = $this->formatEmployeeName($leaveRequest);

        Notification::send(
            $admins,
            new SystemNotification(
                type: 'leave_requested',
                title: 'New Leave Request',
                message: "{$employeeName} submitted a leave request ({$leaveRequest->start_date} to {$leaveRequest->end_date}).",
                url: '/leaves',
                data: [
                    'leave_id' => $leaveRequest->id,
                    'employee_id' => $leaveRequest->employee_id,
                    'start_date' => $leaveRequest->start_date,
                    'end_date' => $leaveRequest->end_date,
                    'reason' => $leaveRequest->reason,
                    'status' => $leaveRequest->status,
                ],
            )
        );
    }

    /**
     * @return Collection<int, User>
     */
    private function findAdminUsers(): Collection
    {
        return User::query()
            ->where(function ($query) {
                if (method_exists(User::class, 'role')) {
                    $query->orWhereHas('roles', fn ($roleQuery) => $roleQuery->where('name', 'admin'));
                }

                if (Schema::hasColumn('users', 'role')) {
                    $query->orWhere('role', 'admin');
                }
            })
            ->get();
    }

    private function formatEmployeeName(Leave $leaveRequest): string
    {
        $employee = $leaveRequest->employee;

        if ($employee) {
            $fullName = trim("{$employee->first_name} {$employee->last_name}");
            if ($fullName !== '') {
                return $fullName;
            }
        }

        return "Employee #{$leaveRequest->employee_id}";
    }
}
