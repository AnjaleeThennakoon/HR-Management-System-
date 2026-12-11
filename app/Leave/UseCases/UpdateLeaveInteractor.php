<?php

namespace App\Leave\UseCases;

use App\Leave\Entities\Models\Leave;
use App\Leave\UseCases\Request\LeaveRequest;

class UpdateLeaveInteractor
{
    public function execute(LeaveRequest $leaveRequest, Leave $leave): Leave
    {
        $data = $leaveRequest->validated();

        if (array_key_exists('status', $data)) {
            if (in_array($data['status'], ['approved', 'rejected'])) {
                $data['approved_at'] = $leave->approved_at ?? now();
                $data['user_id'] = $leave->user_id ?? (int) auth()->id();
            } elseif ($data['status'] === 'pending') {
                $data['approved_at'] = null;
                $data['user_id'] = null;
            }
        }

        $leave->update($data);

        return $leave->refresh();
    }
}
