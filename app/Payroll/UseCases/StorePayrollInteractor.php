<?php

namespace App\Payroll\UseCases;

use App\Payroll\Entities\Models\Payroll;
use App\Payroll\UseCases\Data\PayrollDTO;
use App\Payroll\UseCases\Data\PayrollGenerateDTO;

class StorePayrollInteractor
{
    public function __construct(private GeneratePayrollInteractor $generatePayrollInteractor) {}

    public function execute(PayrollGenerateDTO $dto): PayrollDTO
    {
        $payrollDto = $this->generatePayrollInteractor->execute($dto);
        $payroll = Payroll::create($payrollDto->toArray());

        return PayrollDTO::fromModel($payroll);
    }
}
