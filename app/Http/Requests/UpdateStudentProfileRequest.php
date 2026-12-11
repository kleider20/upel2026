<?php

namespace App\Http\Requests;

use App\Enums\AdmissionDocumentStatus;
use App\Enums\AdmissionDocumentType;
use App\Enums\Permission;
use App\Models\AdmissionDocument;
use App\Models\StudentProfile;
use App\Support\AcademicOptions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateStudentProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can(Permission::StudentsManage->value);
    }

    /**
     * Normaliza los datos antes de validarlos.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        /** @var StudentProfile $student */
        $student = $this->route('student');

        return [
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($student->user_id),
            ],
            'student_code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('student_profiles', 'student_code')->ignore($student->id),
            ],
            'career_id' => ['nullable', 'integer', 'exists:careers,id'],
            'identity_document' => ['nullable', 'string', 'max:20'],
            'cohort' => ['nullable', 'string', 'max:10', 'regex:/^\d{4}(-[IVX]{1,4})?$/'],
            'current_period' => ['required', 'integer', 'min:1', 'max:255'],
            'status' => ['required', Rule::in(['is_active', 'preinscrito', 'suspendido', 'egresado'])],
            'phone' => ['nullable', 'string', 'max:30'],
            'personal_email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'birth_date' => ['nullable', 'date'],
            'birth_place' => ['nullable', 'string', 'max:255'],
            'emergency_contact' => ['nullable', 'string', 'max:255'],
            'shift' => ['nullable', Rule::in(array_keys(AcademicOptions::SHIFTS))],
            'advisor' => ['nullable', 'string', 'max:255'],
            'admission_year' => [
                'nullable',
                'integer',
                'min:1900',
                'max:'.max((int) now()->year, (int) config('admissions.period_year')),
            ],
            'graduation_year' => ['nullable', 'integer', 'min:1900', 'max:'.now()->addYears(15)->year],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ((string) $this->input('status') !== 'egresado') {
                return;
            }

            /** @var StudentProfile $student */
            $student = $this->route('student');
            $student->loadMissing('admission');

            $admission = $student->admission;
            $sniValidated = $admission !== null
                && AdmissionDocument::query()
                    ->where('admission_id', $admission->id)
                    ->where('type', AdmissionDocumentType::RegistroSni->value)
                    ->where('status', AdmissionDocumentStatus::Validado->value)
                    ->exists();

            if (! $sniValidated) {
                $validator->errors()->add(
                    'status',
                    'No se puede marcar como egresado: el Registro Único del SNI debe estar cargado y validado por Control de Estudios.',
                );
            }
        });
    }

    protected function prepareForValidation(): void
    {
        $cohort = strtoupper(trim((string) $this->input('cohort')));
        $cohort = preg_replace('/\s*-\s*/', '-', $cohort) ?? $cohort;

        $this->merge([
            'name' => Str::of((string) $this->input('name'))->squish()->toString(),
            'email' => Str::lower(trim((string) $this->input('email'))),
            'student_code' => Str::upper(trim((string) $this->input('student_code'))),
            'identity_document' => $this->filled('identity_document')
                ? Str::upper(trim((string) $this->input('identity_document')))
                : null,
            'cohort' => $cohort !== '' ? $cohort : null,
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => 'Este correo ya está asociado a otro usuario.',
            'student_code.unique' => 'Este código ya pertenece a otro estudiante.',
            'career_id.exists' => 'La carrera seleccionada no existe.',
            'cohort.regex' => 'La cohorte debe tener el formato 2025-II (año, guion y momento).',
        ];
    }
}
