<?php

namespace App\Payroll\UseCases;

use App\Payroll\Entities\Models\Payroll;
use App\Payroll\UseCases\Request\PayrollRequest;

class StorePayrollInteractor
{
    public function __construct(private GeneratePayrollInteractor $generatePayrollInteractor) {}

    public function execute(PayrollRequest $payrollRequest): Payroll
    {
        $payrollData = $this->generatePayrollInteractor->execute($payrollRequest);

        return Payroll::create($payrollData);
    }
}
