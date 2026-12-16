<?php

namespace App\Http\Requests;

use App\Enums\Permission;
use App\Models\Campus;
use App\Models\Municipality;
use App\Models\Parish;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates campus create/update payloads.
 * Valida los datos de creación/actualización de sede.
 */
class CampusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(Permission::CampusesManage->value) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $nullable = fn (string $key): ?string => $this->filled($key)
            ? trim((string) $this->input($key))
            : null;

        $this->merge([
            'name' => preg_replace('/\s+/u', ' ', trim((string) $this->input('name'))),
            'full_name' => preg_replace('/\s+/u', ' ', trim((string) $this->input('full_name'))),
            'phone' => $nullable('phone'),
            'contact_email' => $nullable('contact_email'),
            'address' => $nullable('address'),
            'schedule' => $nullable('schedule'),
            'municipality_id' => $this->filled('municipality_id') ? $this->input('municipality_id') : null,
            'parish_id' => $this->filled('parish_id') ? $this->input('parish_id') : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $campusId = $this->route('campus') instanceof Campus ? $this->route('campus')->id : null;
        $stateId = $this->integer('state_id');

        return [
            'state_id' => ['required', 'integer', Rule::exists('states', 'id')],
            'municipality_id' => [
                'nullable',
                'integer',
                Rule::exists('municipalities', 'id')->where('state_id', $stateId),
            ],
            'parish_id' => [
                'nullable',
                'integer',
                Rule::exists('parishes', 'id'),
            ],
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('campuses', 'name')->ignore($campusId),
            ],
            'full_name' => ['required', 'string', 'max:200'],
            'phone' => ['nullable', 'string', 'max:30'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'schedule' => ['nullable', 'string', 'max:120'],
            'is_active' => ['sometimes', 'boolean'],
            'is_master' => ['sometimes', 'boolean'],
            'seal_image' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $stateId = $this->integer('state_id');
            $municipalityId = $this->filled('municipality_id') ? $this->integer('municipality_id') : null;
            $parishId = $this->filled('parish_id') ? $this->integer('parish_id') : null;

            if ($municipalityId !== null) {
                $municipality = Municipality::query()->find($municipalityId);

                if ($municipality !== null && $municipality->state_id !== $stateId) {
                    $validator->errors()->add('municipality_id', 'El municipio no pertenece al estado seleccionado.');
                }
            }

            if ($parishId !== null) {
                $parish = Parish::query()->with('municipality')->find($parishId);

                if ($parish !== null) {
                    if ($municipalityId !== null && $parish->municipality_id !== $municipalityId) {
                        $validator->errors()->add('parish_id', 'La parroquia no pertenece al municipio seleccionado.');
                    }

                    if ($parish->municipality !== null && $parish->municipality->state_id !== $stateId) {
                        $validator->errors()->add('parish_id', 'La parroquia no pertenece al estado seleccionado.');
                    }
                }
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.unique' => 'Ya existe una sede con ese nombre.',
            'municipality_id.exists' => 'El municipio no pertenece al estado seleccionado.',
            'parish_id.exists' => 'La parroquia no pertenece al estado seleccionado.',
        ];
    }
}
