<?php

namespace App\Leave\UseCases;

use App\Leave\Entities\Models\Leave;

class DeleteLeaveInteractor
{
    public function execute(string $id): bool
    {
        $leave = Leave::findOrFail($id);

        return $leave->delete();
    }
}
