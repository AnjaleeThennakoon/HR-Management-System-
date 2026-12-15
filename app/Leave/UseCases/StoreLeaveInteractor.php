<?php

namespace App\Leave\UseCases;

use App\Leave\Entities\Models\Leave;
use App\Leave\UseCases\Data\LeaveDTO;
use App\Notifications\UseCases\LeaveRequestedNotification;
use App\User\Entities\Models\User;
use Illuminate\Support\Facades\Notification;

class StoreLeaveInteractor
{
    public function execute(LeaveDTO $dto, ?User $user): LeaveDTO
    {
        $isAdmin = $user?->hasApplicationRole('admin') ?? false;
        $employeeId = $user?->employee?->id;

        abort_unless($isAdmin || $employeeId !== null, 403, 'Employee profile is not linked to this account.');

        $leave = Leave::create([
            'employee_id' => $isAdmin ? $dto->employeeId : $employeeId,
            'leave_type' => $dto->leaveType,
            'start_date' => $dto->startDate,
            'end_date' => $dto->endDate ?? $dto->startDate,
            'reason' => $dto->reason,
            'status' => $isAdmin ? ($dto->status ?? 'pending') : 'pending',
        ]);

        $admins = User::role('admin')->get();

        if ($admins->isNotEmpty()) {
            Notification::send($admins, new LeaveRequestedNotification(
                leaveId: $leave->id,
                employeeId: $leave->employee_id,
                reason: $leave->reason,
            ));
        }

        return LeaveDTO::fromModel($leave);
    }
}
