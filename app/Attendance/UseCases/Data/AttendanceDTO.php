<?php


namespace App\Attendance\UseCases\Data;

use App\Attendance\Entities\Models\Attendance;
use App\Attendance\UseCases\Request\AttendanceRequest;
use Carbon\Carbon;

readonly class AttendanceDTO
{
    public function __construct(
        public ?int    $id = null,
        public ?int    $employeeId = null,
        public ?string $date = null,
        public ?string $inTime = null,
        public ?string $outTime = null,
        public ?int    $lateMinutes = null,
        public ?int    $otMinutes = null,
        public ?array  $employee = null,
    )
    {
    }

    public static function fromArray(array $data, ?int $id = null): self
    {
        return new self(
            id: $id,
            employeeId: isset($data['employee_id']) ? (int)$data['employee_id'] : null,
            date: isset($data['date']) ? (string)$data['date'] : null,
            inTime: isset($data['in_time']) ? (string)$data['in_time'] : null,
            outTime: array_key_exists('out_time', $data) && $data['out_time'] !== null
                ? (string)$data['out_time']
                : null,
            lateMinutes: isset($data['late_minutes']) ? (int)$data['late_minutes'] : null,
            otMinutes: isset($data['ot_minutes']) ? (int)$data['ot_minutes'] : null,
        );
    }

    public static function fromRequest(AttendanceRequest $request, ?int $id = null): self
    {
        return self::fromArray($request->validated(), $id);
    }

    public static function fromModel(Attendance $attendance): self
    {
        $employeeData = null;
        if ($attendance->relationLoaded('employee') && $attendance->employee !== null) {
            $employeeData = [
                'id' => $attendance->employee->id,
                'employee_id' => $attendance->employee->employee_id,
                'first_name' => $attendance->employee->first_name,
                'last_name' => $attendance->employee->last_name,
            ];
        }

        return new self(
            id: (int)$attendance->id,
            employeeId: $attendance->employee_id !== null ? (int)$attendance->employee_id : null,
            date: $attendance->date !== null
                ? ($attendance->date instanceof Carbon
                    ? $attendance->date->toDateString()
                    : Carbon::parse($attendance->date)->toDateString())
                : null,
            inTime: $attendance->in_time !== null ? (string)$attendance->in_time : null,
            outTime: $attendance->out_time !== null ? (string)$attendance->out_time : null,
            lateMinutes: $attendance->late_minutes !== null ? (int)$attendance->late_minutes : 0,
            otMinutes: $attendance->ot_minutes !== null ? (int)$attendance->ot_minutes : 0,
            employee: $employeeData,
        );
    }

    public function toCreateArray(): array
    {
        return [
            'employee_id' => $this->employeeId,
            'date' => $this->date,
            'in_time' => $this->inTime,
            'out_time' => $this->outTime,
        ];
    }

    public function toUpdateArray(): array
    {
        return array_filter([
            'employee_id' => $this->employeeId,
            'date' => $this->date,
            'in_time' => $this->inTime,
            'out_time' => $this->outTime,
            'late_minutes' => $this->lateMinutes,
            'ot_minutes' => $this->otMinutes,
        ], fn(mixed $value): bool => $value !== null);
    }

    public function toArray(): array
    {
        $data = [
            'id' => $this->id,
            'employee_id' => $this->employeeId,
            'date' => $this->date,
            'in_time' => $this->inTime,
            'out_time' => $this->outTime,
            'late_minutes' => $this->lateMinutes,
            'ot_minutes' => $this->otMinutes,
        ];

        if ($this->employee !== null) {
            $data['employee'] = $this->employee;
        }

        return $data;
    }
}
