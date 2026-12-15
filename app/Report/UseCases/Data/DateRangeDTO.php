<?php


namespace App\Report\UseCases\Data;

use Carbon\Carbon;

readonly class DateRangeDTO
{
    public function __construct(
        public string $start,
        public string $end,
    )
    {
    }

    public static function fromArray(array $data): self
    {
        $start = isset($data['start']) && $data['start'] !== ''
            ? (string)$data['start']
            : now()->subDays(30)->toDateString();

        $end = isset($data['end']) && $data['end'] !== ''
            ? (string)$data['end']
            : now()->toDateString();

        return new self(
            start: $start,
            end: $end,
        );
    }

    public function startOfDay(): Carbon
    {
        return Carbon::parse($this->start)->startOfDay();
    }

    public function endOfDay(): Carbon
    {
        return Carbon::parse($this->end)->endOfDay();
    }

    public function toArray(): array
    {
        return [
            'start' => $this->start,
            'end' => $this->end,
        ];
    }
}
