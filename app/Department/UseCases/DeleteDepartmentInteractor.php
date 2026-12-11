<?php

namespace App\Department\UseCases;

use App\Department\Entities\Models\Department;

class DeleteDepartmentInteractor
{
    public function execute(string $id): bool
    {
        $department = Department::findOrFail($id);

        return $department->delete();
    }
}
