<?php

namespace App\Leave\UseCases\Request;

use App\Leave\UseCases\Request\Validators\LeaveValidator;
use App\User\Entities\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LeaveRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('start_date') && ! $this->filled('end_date')) {
            $this->merge([
                'end_date' => $this->input('start_date'),
            ]);
        }

        $user = $this->user();
        if ($user instanceof User && ! $user->hasApplicationRole('admin')) {
            $employeeId = $user->employee?->id;
            abort_unless($employeeId !== null, 403, 'Employee profile is not linked to this account.');

            $this->merge(['employee_id' => $employeeId]);
        }
    }

    public function rules(): array
    {
        $user = $this->user();
        $isAdmin = $user instanceof User && $user->hasApplicationRole('admin');

        $rules = [
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'leave_type' => ['required', 'string', Rule::in(['Annual', 'Medical', 'casual'])],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string'],
            'status' => $isAdmin
                ? ['sometimes', 'required', 'string', Rule::in(['pending', 'approved', 'rejected'])]
                : ['prohibited'],
            'remarks' => ['nullable', 'string'],
        ];

        return $rules;
    }

    public function after(): array
    {
        return [
            new LeaveValidator($this),
        ];
    }

    public function messages(): array
    {
        return [
            'leave_type.in' => 'Leave type must be Annual, Medical, or Casual.',

            'end_date.after_or_equal' => 'End date must be on or after start date.',

            'reason.required' => 'Please provide a reason for your leave.',
        ];
    }
}
