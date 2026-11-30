<?php

namespace App\Http\Requests;

use App\Enums\Permission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ManualEnrollmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(Permission::EnrollmentsManage->value) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'subject_ids' => ['required', 'array', 'min:1'],
            'subject_ids.*' => ['required', 'integer', 'distinct', Rule::exists('subjects', 'id')],
            'academic_period_id' => [
                'nullable',
                'integer',
                Rule::exists('academic_periods', 'id'),
            ],
            'reason' => ['required', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => 'Indica el motivo de la inscripción manual.',
        ];
    }
}
