<?php

namespace App\Employee\UseCases;

use App\Employee\Entities\Models\Employee;
use App\Employee\UseCases\Data\EmployeeDTO;

class StoreEmployeeInteractor
{
    public function execute(EmployeeDTO $dto): EmployeeDTO
    {
        $employee = Employee::create([
            'employee_id' => $dto->employeeId,
            'first_name' => $dto->firstName,
            'last_name' => $dto->lastName,
            'phone' => $dto->phone,
            'nic' => $dto->nic,
            'address' => $dto->address,
            'date_of_birth' => $dto->dateOfBirth,
            'gender' => $dto->gender,
            'shift_in' => $dto->shiftIn,
            'shift_out' => $dto->shiftOut,
            'salary' => $dto->salary,
            'department_id' => $dto->departmentId,
            'designation_id' => $dto->designationId,
        ]);

        $employee->loadMissing(['department', 'designation']);

        return EmployeeDTO::fromModel($employee);
    }
}
