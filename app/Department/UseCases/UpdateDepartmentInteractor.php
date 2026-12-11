<?php

namespace App\Department\UseCases;

use App\Department\Entities\Models\Department;

class UpdateDepartmentInteractor
{
    public function execute(string $id, array $departmentData): Department
    {
        $department = Department::findOrFail($id);

        $department->update($departmentData);

        return $department->refresh();

    }
}
