<?php

namespace App\Department\UseCases;

use App\Department\Entities\Models\Department;
use App\Department\UseCases\Data\DepartmentDTO;

class UpdateDepartmentInteractor
{
    public function execute(string $id, DepartmentDTO $dto): DepartmentDTO
    {
        $department = Department::findOrFail($id);

        $department->update([
            'name' => $dto->name,
        ]);

        return DepartmentDTO::fromModel($department->refresh());
    }
}
