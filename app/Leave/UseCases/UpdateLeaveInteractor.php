<?php

namespace App\Leave\UseCases;

use App\Leave\Entities\Models\Leave;
use App\Leave\UseCases\Data\LeaveDTO;

class UpdateLeaveInteractor
{
    public function execute(LeaveDTO $dto, Leave $leave): LeaveDTO
    {
        $data = array_filter([
            'employee_id' => $dto->employeeId,
            'department_id' => $dto->departmentId,
            'leave_type' => $dto->leaveType,
            'type' => $dto->type,
            'date' => $dto->date,
            'start_date' => $dto->startDate,
            'end_date' => $dto->endDate,
            'day' => $dto->day,
            'reason' => $dto->reason,
            'status' => $dto->status,
            'remarks' => $dto->remarks,
        ], fn ($value): bool => $value !== null);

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

        return LeaveDTO::fromModel($leave->refresh());
    }
}
