<?php

namespace App\Holiday\UseCases\Data;

use App\Holiday\Entities\Models\Holiday;
use App\Holiday\UseCases\Request\HolidayRequest;

readonly class HolidayDTO
{
    public function __construct(
        public ?int $id,
        public string $name,
        public string $date,
        public string $type,
    ) {}

    public static function fromRequest(HolidayRequest $request, ?int $id = null): self
    {
        $validated = $request->validated();

        return new self(
            id: $id,
            name: (string) $validated['name'],
            date: (string) $validated['date'],
            type: (string) $validated['type'],
        );
    }

    public static function fromModel(Holiday $holiday): self
    {
        return new self(
            id: (int) $holiday->id,
            name: (string) $holiday->name,
            date: (string) $holiday->date,
            type: (string) $holiday->type,
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'date' => $this->date,
            'type' => $this->type,
        ];
    }
}
