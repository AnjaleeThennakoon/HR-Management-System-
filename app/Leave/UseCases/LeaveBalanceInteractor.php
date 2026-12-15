<?php

namespace App\Leave\UseCases;

use App\Leave\Entities\Models\LeaveSupport;
use App\Leave\UseCases\Data\LeaveBalanceQueryDTO;

class LeaveBalanceInteractor
{
    public function execute(LeaveBalanceQueryDTO $dto): array
    {
        if ($dto->leaveType !== null) {
            return [
                'success' => true,
                'balance' => LeaveSupport::getBalance($dto->employeeId, $dto->leaveType, null, $dto->excludeLeaveId),
            ];
        }

        return [
            'success' => true,
            'balances' => [
                'Annual' => LeaveSupport::getBalance($dto->employeeId, 'Annual', null, $dto->excludeLeaveId),
                'Medical' => LeaveSupport::getBalance($dto->employeeId, 'Medical', null, $dto->excludeLeaveId),
                'casual' => LeaveSupport::getBalance($dto->employeeId, 'casual', null, $dto->excludeLeaveId),
            ],
        ];
    }
}
