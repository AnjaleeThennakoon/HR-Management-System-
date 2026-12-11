<?php

namespace App\Department\UseCases;

use App\UseCases\Department\Department;

class CreateDepartmentInteractor
{
    public function execute(array $data): Department
    {
        return Department::create($data);
    }
}
