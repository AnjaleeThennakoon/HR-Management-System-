<?php

namespace App\SalaryAdvanced\UseCases;

use App\SalaryAdvanced\Entities\Models\SalaryAdvanced;

class DeleteSalaryAdvancedInteractor
{
    public function execute(string $id): void
    {
        $salaryAdvanced = SalaryAdvanced::query()->findOrFail($id);
        $salaryAdvanced->delete();
    }
}
