<?php

namespace App\UseCases\Leave;

use App\Models\Leave;
use App\Models\User;
use App\Notifications\LeaveRequestedNotification;
use App\UseCases\Leave\Request\LeaveRequest;
use Illuminate\Support\Facades\Notification;

class StoreLeaveInteractor
{
    public function execute(LeaveRequest $leaveRequest): Leave
    {
        $data = $leaveRequest->validated();

        $leave = Leave::create([
            'employee_id' => $data['employee_id'],
            'leave_type' => $data['leave_type'],
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'] ?? $data['start_date'],
            'reason' => $data['reason'],
            'status' => $data['status'] ?? 'pending',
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
