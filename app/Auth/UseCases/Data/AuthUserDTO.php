<?php

namespace App\Auth\UseCases\Data;

use App\User\Entities\Models\User;

readonly class AuthUserDTO
{
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public ?string $role,
//        public array $roles,
//        public ?int $employeeId,
    ) {}

    public static function fromModel(User $user): self
    {
        return new self(
            id: (int) $user->id,
            name: (string) $user->name,
            email: (string) $user->email,
            role: $user->role !== null ? (string) $user->role : null,
//            roles: $user->getRoleNames()->values()->all(),
//            employeeId: $user->employee_id !== null ? (int) $user->employee_id : null,
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
//            'roles' => $this->roles,
//            'employee_id' => $this->employeeId,
        ];
    }
}
