<?php

namespace App\Leave\UseCases;

use App\Leave\Entities\Models\Leave;

class LeaveAuthorizedInteractor
{
    public function execute(array $validated, ?int $userId): void
    {
        $leave = Leave::query()->findOrFail($validated['leave_id']);
        $approvedAt = in_array($validated['status'], ['approved', 'rejected']) ? now() : null;

        $leave->update([
            'status' => $validated['status'],
            'remarks' => $validated['remarks'] ?? null,
            'approved_at' => $approvedAt,
            'user_id' => $approvedAt === null ? null : $userId,
        ]);
    }
}
