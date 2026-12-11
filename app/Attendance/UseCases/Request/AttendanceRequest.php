<?php

namespace App\Attendance\UseCases\Request;

use App\Attendance\Entities\Models\Attendance;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'employee_id' => [
                'required',
                'integer',
                'exists:employees,id',
                Rule::unique('attendances', 'employee_id')
                    ->where('date', $this->input('date'))
                    ->ignore($this->route('attendance') ?? $this->route('id')),
            ],
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'in_time' => [
                'required',
                'date_format:H:i',
                ...($this->filled('out_time') ? ['before:out_time'] : []),
            ],
            'out_time' => ['nullable', 'date_format:H:i'],
        ];
    }

    public function messages(): array
    {
        return [
            'date.before_or_equal' => 'Attendance cannot be marked for a future date.',
            'in_time.before' => 'In time must be before out time.',
        ];
    }

    public function execute($date): array
    {
        $attendances = Attendance::with('employee')->whereDate('date', $date)->get();

        return $attendances->map(function ($attendance) {

            $inTime = $attendance->in_time;
            $outTime = $attendance->out_time;

            $workingHours = ($outTime && $inTime)
                ? Carbon::parse($inTime)->diffInHours(Carbon::parse($outTime))
                : 0;

            return [
                'employee_id' => $attendance->employee->id,
                'attendance_id' => $attendance->id,
                'first_name' => $attendance->employee->first_name,
                'last_name' => $attendance->employee->last_name,
                'in_time' => $inTime,
                'out_time' => $outTime,
                'work_hours' => $workingHours,
                'attendance_date' => $attendance->date,
                'sending_date' => $attendance->created_at,
            ];
        })->toArray();
    }
}
