<?php

namespace App\Leave\UseCases;

use App\Leave\Entities\Models\Leave;
use App\Leave\UseCases\Request\LeaveRequest;
use App\Notifications\UseCases\LeaveRequestedNotification;
use App\User\Entities\Models\User;
use Illuminate\Support\Facades\Notification;

class StoreLeaveInteractor
{
    public function execute(LeaveRequest $leaveRequest): Leave
    {
        $data = $leaveRequest->validated();
        $user = $leaveRequest->user();
        $isAdmin = $user?->hasApplicationRole('admin') ?? false;
        $employeeId = $user?->employee?->id;

        abort_unless($isAdmin || $employeeId !== null, 403, 'Employee profile is not linked to this account.');

        $leave = Leave::create([
            'employee_id' => $isAdmin ? $data['employee_id'] : $employeeId,
            'leave_type' => $data['leave_type'],
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'] ?? $data['start_date'],
            'reason' => $data['reason'],
            'status' => $isAdmin ? ($data['status'] ?? 'pending') : 'pending',
        ]);

        $admins = User::role('admin')->get();

        if ($admins->isNotEmpty()) {
            Notification::send($admins, new LeaveRequestedNotification(
                leaveId: $leave->id,
                employeeId: $leave->employee_id,
                reason: $leave->reason,
            ));
        }

        return $leave;
    }
}
