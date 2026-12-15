<?php

namespace App\Attendance\UseCases;

use App\Attendance\Entities\Models\Attendance;
use App\Attendance\UseCases\Data\AttendanceDTO;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class StoreAttendanceInteractor
{
    public function execute(AttendanceDTO $dto): AttendanceDTO
    {
        $validated = $this->validate($dto->toCreateArray());
        $validatedDto = AttendanceDTO::fromArray($validated);
        $attendance = Attendance::create($validatedDto->toCreateArray());

        return AttendanceDTO::fromModel($attendance);
    }

    private function validate(array $attendanceData): array
    {
        $validator = Validator::make($attendanceData, [
            'employee_id' => [
                'required',
                'integer',
                'exists:employees,id',
            ],
            'date' => [
                'required',
                'date_format:Y-m-d',
            ],
            'in_time' => [
                'required',
                'date_format:H:i',
            ],
            'out_time' => [
                'nullable',
                'date_format:H:i',
            ],
        ], [
            'employee_id.required' => 'Employee is required.',
            'employee_id.exists' => 'Selected employee does not exist.',
            'date.required' => 'Date is required.',
            'in_time.date_format' => 'In time must be in HH:MM format.',
            'out_time.date_format' => 'Out time must be in HH:MM format.',
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        return $validator->validated();
    }
}
