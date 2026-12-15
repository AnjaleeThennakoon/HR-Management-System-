<?php

namespace App\User\UseCases\Data;

use App\User\Entities\Models\User;
use App\User\UseCases\Request\UserRequest;

readonly class UserDTO
{
    public function __construct(
        public ?int $id,
        public string $email,
        public ?string $password = null,
        public ?string $employeeId = null,
        public ?int $departmentId = null,
        public ?string $role = null,
        public ?string $name = null,
    ) {}

    public static function fromRequest(UserRequest $request, ?int $id = null): self
    {
        $validated = $request->validated();

        return new self(
            id: $id,
            email: (string) $validated['email'],
            password: isset($validated['password']) && $validated['password'] !== ''
                ? (string) $validated['password']
                : null,
            employeeId: isset($validated['employee_id']) && $validated['employee_id'] !== ''
                ? (string) $validated['employee_id']
                : null,
            departmentId: isset($validated['department_id']) && $validated['department_id'] !== ''
                ? (int) $validated['department_id']
                : null,
            role: isset($validated['role']) ? (string) $validated['role'] : null,
            name: isset($validated['name']) ? (string) $validated['name'] : null,
        );
    }

    public static function fromModel(User $user): self
    {
        return new self(
            id: (int) $user->id,
            email: (string) $user->email,
            password: null,
            employeeId: $user->employee_id !== null ? (string) $user->employee_id : null,
            departmentId: $user->department_id !== null ? (int) $user->department_id : null,
            role: $user->role !== null ? (string) $user->role : null,
            name: $user->name,
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'email' => $this->email,
            'employee_id' => $this->employeeId,
            'department_id' => $this->departmentId,
            'role' => $this->role,
            'name' => $this->name,
        ];
    }
}
