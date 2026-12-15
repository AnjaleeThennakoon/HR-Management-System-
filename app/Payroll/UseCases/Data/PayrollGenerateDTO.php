<?php

namespace App\Payroll\UseCases\Data;

use App\Payroll\UseCases\Request\PayrollRequest;

readonly class PayrollGenerateDTO
{
    public function __construct(
        public int $employeeId,
        public int $month,
        public int $year,
    ) {}

    public static function fromRequest(PayrollRequest $request): self
    {
        $validated = $request->validated();

        return new self(
            employeeId: (int) $validated['employee_id'],
            month: (int) $validated['month'],
            year: (int) $validated['year'],
        );
    }
}
