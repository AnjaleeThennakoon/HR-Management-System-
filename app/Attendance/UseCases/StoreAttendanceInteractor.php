<?php

namespace App\Attendance\UseCases;

use App\Attendance\Entities\Models\Attendance;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class StoreAttendanceInteractor
{
    public function execute(array $attendanceRequest): Attendance
    {
        $validated = $this->validate($attendanceRequest);

        return Attendance::create($validated);
    }

    private function validate(array $attendanceRequest): array
    {
        $validator = Validator::make($attendanceRequest, [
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
