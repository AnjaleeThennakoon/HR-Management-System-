<?php

namespace App\Designation\UseCases\Data;

use App\Designation\Entities\Models\Designation;
use App\Designation\UseCases\Request\DesignationRequest;

readonly class DesignationDTO
{
    public function __construct(
        public ?int $id,
        public string $name,
        public ?int $upperLevel = null,
        public ?int $level = null,
        public ?string $description = null,
    ) {}

    public static function fromRequest(DesignationRequest $request): self
    {
        $validated = $request->validated();

        return new self(
            id: null,
            name: (string) $validated['name'],
            upperLevel: isset($validated['upper_level']) && $validated['upper_level'] !== ''
                ? (int) $validated['upper_level']
                : null,
            level: isset($validated['level']) ? (int) $validated['level'] : null,
            description: isset($validated['description']) ? (string) $validated['description'] : null,
        );
    }

    public static function fromModel(Designation $designation): self
    {
        return new self(
            id: (int) $designation->id,
            name: (string) $designation->name,
            upperLevel: $designation->upper_level !== null ? (int) $designation->upper_level : null,
            level: $designation->level !== null ? (int) $designation->level : null,
            description: $designation->description,
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'upper_level' => $this->upperLevel,
            'level' => $this->level,
            'description' => $this->description,
        ];
    }
}
