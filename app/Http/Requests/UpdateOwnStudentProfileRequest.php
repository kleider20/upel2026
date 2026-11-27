<?php

namespace App\Http\Requests;

use App\Models\Admission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateOwnStudentProfileRequest extends FormRequest
{
    /**
     * Solo el estudiante autenticado puede actualizar su propio perfil.
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->isStudent();
    }

    /**
     * Normaliza los campos antes de validarlos.
     */
    protected function prepareForValidation(): void
    {
        $gender = trim((string) $this->input('gender'));

        $this->merge([
            'name' => $this->filled('name')
                ? Str::of((string) $this->input('name'))->squish()->toString()
                : null,
            'nationality' => $this->filled('nationality')
                ? Str::upper(trim((string) $this->input('nationality')))
                : null,
            'id_number' => $this->filled('id_number')
                ? trim((string) $this->input('id_number'))
                : null,
            'gender' => $gender !== '' ? $gender : null,
            'personal_email' => $this->filled('personal_email')
                ? Str::lower(trim((string) $this->input('personal_email')))
                : null,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        /** @var Admission|null $admission */
        $admission = Admission::query()
            ->where('converted_user_id', $this->user()?->id)
            ->latest()
            ->first();

        return [
            'name' => ['nullable', 'string', 'min:2', 'max:255'],
            'nationality' => ['nullable', Rule::in(['V', 'E'])],
            'id_number' => [
                'nullable',
                'string',
                'max:20',
                Rule::unique('admissions', 'id_number')
                    ->where(static fn ($query) => $query->where('period_year', $admission?->period_year))
                    ->ignore($admission?->id),
            ],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', Rule::in(['masculino', 'femenino', 'otro', 'prefiero_no_decir'])],
            'phone' => ['required', 'string', 'max:30'],
            'personal_email' => ['required', 'email', 'max:255'],
            'address' => ['required', 'string', 'max:500'],
            'birth_place' => ['nullable', 'string', 'max:255'],
            'emergency_contact' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.min' => 'El nombre debe tener al menos 2 caracteres.',
            'nationality.in' => 'La nacionalidad de la cédula debe ser V o E.',
            'id_number.unique' => 'Esa cédula ya está registrada en la convocatoria.',
            'birth_date.date' => 'La fecha de nacimiento no es válida.',
            'birth_date.before' => 'La fecha de nacimiento debe ser anterior a hoy.',
            'gender.in' => 'El género seleccionado no es válido.',
            'email' => 'Indica un correo personal válido.',
        ];
    }
}
