<?php

namespace App\Department\UseCases;

use App\Department\Entities\Models\Department;

class CreateDepartmentInteractor
{
    public function execute(array $data): Department
    {
        return Department::create($data);
    }
}
