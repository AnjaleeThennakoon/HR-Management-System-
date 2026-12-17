<?php

namespace App\SalaryAdvanced\UseCases\Request;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SalaryAdvancedRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        if ($this->isMethod('get')) {
            return [];
        }

        return [
            'employee_id' => ['nullable', 'integer', 'exists:employees,id'],
            'month' => ['required', 'date_format:Y-m-d'],
            'year' => ['required', 'integer'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'reason' => ['required', 'string'],
            'status' => ['nullable', Rule::in(['Pending', 'Approved', 'Rejected'])],
            'rejectReason' => ['nullable', 'string'],
        ];
    }
}
