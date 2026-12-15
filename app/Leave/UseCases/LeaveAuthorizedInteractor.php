<?php

namespace App\Leave\UseCases;

use App\Leave\Entities\Models\Leave;
use App\Leave\UseCases\Data\LeaveAuthorizationDTO;

class LeaveAuthorizedInteractor
{
    public function execute(LeaveAuthorizationDTO $dto): void
    {
        $leave = Leave::query()->findOrFail($dto->leaveId);
        $approvedAt = in_array($dto->status, ['approved', 'rejected']) ? now() : null;

        $leave->update([
            'status' => $dto->status,
            'remarks' => $dto->remarks,
            'approved_at' => $approvedAt,
            'user_id' => $approvedAt === null ? null : $dto->approvedByUserId,
        ]);
    }
}
