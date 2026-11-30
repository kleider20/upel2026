<?php

namespace App\Http\Requests;

use App\Enums\Permission;
use App\Enums\SuspensionResolution;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStudentSuspensionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(Permission::StudentsSuspensionManage->value) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'resolution' => [
                'required',
                Rule::in([
                    SuspensionResolution::Indefinida->value,
                    SuspensionResolution::HastaFecha->value,
                    SuspensionResolution::Levantada->value,
                ]),
            ],
            'ends_at' => [
                'nullable',
                'required_if:resolution,'.SuspensionResolution::HastaFecha->value,
                'date',
                'after:today',
            ],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ends_at.required_if' => 'Indica la fecha en que termina la inactividad.',
            'ends_at.after' => 'La fecha de fin debe ser futura.',
        ];
    }
}
