<?php

namespace App\Designation\UseCases\Request;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DesignationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $routeParam = $this->route('id') ?? $this->route('designation');
        $designationId = is_object($routeParam) ? $routeParam->id : ($routeParam ?? $this->input('id'));

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('designations', 'name')->ignore($designationId),
            ],
            'upper_level' => [
                'nullable',
                'integer',
                'exists:designations,id',
                ...($designationId ? [Rule::notIn([$designationId])] : []),
            ],
        ];
    }
}
