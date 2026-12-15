<?php

namespace App\Employee\UseCases\Data;

use App\Employee\Entities\Models\Employee;
use App\Employee\UseCases\Request\EmployeeRequest;

readonly class EmployeeDTO
{
    public function __construct(
        public ?int                  $id,
        public ?string               $employeeId,
        public string                $firstName,
        public string                $lastName,
        public ?string               $phone = null,
        public ?string               $nic = null,
        public ?string               $address = null,
        public ?string               $dateOfBirth = null,
        public ?string               $gender = null,
        public ?string               $shiftIn = null,
        public ?string               $shiftOut = null,
        public int|float|string|null $salary = null,
        public ?int                  $departmentId = null,
        public ?int                  $designationId = null,
        public ?string               $departmentName = null,
        public ?string               $designationName = null,
    ) {}

    public static function fromRequest(EmployeeRequest $request, ?int $id = null): self
    {
        $validated = $request->validated();

        return new self(
            id: $id,
            employeeId: $validated['employee_id'] ?? null,
            firstName: (string) ($validated['first_name'] ?? ''),
            lastName: (string) ($validated['last_name'] ?? ''),
            phone: $validated['phone'] ?? null,
            nic: $validated['nic'] ?? null,
            address: $validated['address'] ?? null,
            dateOfBirth: $validated['date_of_birth'] ?? null,
            gender: $validated['gender'] ?? null,
            shiftIn: $validated['shift_in'] ?? null,
            shiftOut: $validated['shift_out'] ?? null,
            salary: $validated['salary'] ?? null,
            departmentId: isset($validated['department_id']) ? (int) $validated['department_id'] : null,
            designationId: isset($validated['designation_id']) ? (int) $validated['designation_id'] : null,
        );
    }

    public static function fromModel(Employee $employee): self
    {
        return new self(
            id: (int) $employee->id,
            employeeId: $employee->employee_id !== null ? (string) $employee->employee_id : null,
            firstName: (string) $employee->first_name,
            lastName: (string) $employee->last_name,
            phone: $employee->phone,
            nic: $employee->nic,
            address: $employee->address,
            dateOfBirth: $employee->date_of_birth,
            gender: $employee->gender,
            shiftIn: $employee->shift_in,
            shiftOut: $employee->shift_out,
            salary: $employee->salary,
            departmentId: $employee->department_id !== null ? (int) $employee->department_id : null,
            designationId: $employee->designation_id !== null ? (int) $employee->designation_id : null,
            departmentName: $employee->department?->name,
            designationName: $employee->designation?->name,
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'employee_id' => $this->employeeId,
            'first_name' => $this->firstName,
            'last_name' => $this->lastName,
            'phone' => $this->phone,
            'nic' => $this->nic,
            'address' => $this->address,
            'date_of_birth' => $this->dateOfBirth,
            'gender' => $this->gender,
            'shift_in' => $this->shiftIn,
            'shift_out' => $this->shiftOut,
            'salary' => $this->salary,
            'department_id' => $this->departmentId,
            'designation_id' => $this->designationId,
            'department' => $this->departmentName ? ['name' => $this->departmentName] : null,
            'designation' => $this->designationName ? ['name' => $this->designationName] : null,
        ];
    }
}
