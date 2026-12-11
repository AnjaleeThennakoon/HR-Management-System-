<?php

namespace App\Department\UseCases;

use App\UseCases\Department\Department;

class DeleteDepartmentInteractor
{
    public function execute(string $id): bool
    {
        $department = Department::findOrFail($id);

        return $department->delete();
    }
}
