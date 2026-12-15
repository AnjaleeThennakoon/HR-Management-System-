<?php

namespace App\Employee\UseCases;

use App\Employee\Entities\Models\Employee;
use App\Employee\UseCases\Data\EmployeeDTO;

class UpdateEmployeeInteractor
{
    public function execute(EmployeeDTO $dto, Employee $employee, bool $isAdmin = true): EmployeeDTO
    {
        $payload = $isAdmin
            ? array_filter([
                'first_name' => $dto->firstName,
                'last_name' => $dto->lastName,
                'phone' => $dto->phone,
                'address' => $dto->address,
                'date_of_birth' => $dto->dateOfBirth,
                'gender' => $dto->gender,
                'salary' => $dto->salary,
                'department_id' => $dto->departmentId,
                'designation_id' => $dto->designationId,
            ], fn ($value) => $value !== null)
            : array_filter([
                'first_name' => $dto->firstName,
                'last_name' => $dto->lastName,
                'date_of_birth' => $dto->dateOfBirth,
                'gender' => $dto->gender,
                'phone' => $dto->phone,
                'address' => $dto->address,
            ], fn ($value) => $value !== null);

        $employee->update($payload);

        $freshEmployee = $employee->fresh(['department', 'designation']);

        return EmployeeDTO::fromModel($freshEmployee);
    }
}
