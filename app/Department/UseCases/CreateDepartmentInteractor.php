<?php

namespace App\Department\UseCases;

use App\Department\Entities\Models\Department;
use App\Department\UseCases\Data\DepartmentDTO;

class CreateDepartmentInteractor
{
    public function execute(DepartmentDTO $dto): DepartmentDTO
    {
        $department = Department:: create([
            'name' => $dto->name,
        ]);
        return DepartmentDTO::fromModel($department);
    }
}
