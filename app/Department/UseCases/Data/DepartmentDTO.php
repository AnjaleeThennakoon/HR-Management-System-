<?php

namespace App\Department\UseCases\Data;

use App\Department\Entities\Models\Department;
use App\Department\UseCases\Request\DepartmentRequest;

readonly class DepartmentDTO
{
    public function __construct(
        public ?int $id,
        public string $name,
    ) {}

    public static function fromRequest(DepartmentRequest $request, ?int $id = null): self
    {
        $validated = $request->validated();

        return new self(
            id: $id,
            name: (string) $validated['name'],
        );
    }

    public static function fromModel(Department $department): self
    {
        return new self(
            id: (int) $department->id,
            name: (string) $department->name,
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
        ];
    }
}
