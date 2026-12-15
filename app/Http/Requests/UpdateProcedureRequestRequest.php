<?php

namespace App\Http\Requests;

use App\Enums\Permission;
use App\Enums\ProcedureRequestStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProcedureRequestRequest extends FormRequest
{
    /**
     * Only Control de Estudios can resolve a procedure.
     * Solo Control de Estudios puede resolver un trámite.
     */
    public function authorize(): bool
    {
        return $this->user()?->can(Permission::AdmissionsManage->value) ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $statuses = array_map(
            static fn (array $option): string => $option['value'],
            ProcedureRequestStatus::resolutionOptions(),
        );

        return [
            'status' => ['required', 'string', Rule::in($statuses)],
            'admin_notes' => [
                'nullable',
                'string',
                'max:2000',
                Rule::requiredIf($this->input('status') === ProcedureRequestStatus::Rechazado->value),
            ],
            'document' => [
                'nullable',
                'file',
                'max:5120',
                'mimes:pdf',
                'extensions:pdf',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Selecciona el nuevo estado del trámite.',
            'status.in' => 'El estado seleccionado no es válido.',
            'admin_notes.required' => 'Debes explicar el motivo del rechazo.',
            'admin_notes.max' => 'Las observaciones no pueden superar los 2000 caracteres.',
            'document.file' => 'El documento oficial no es válido.',
            'document.max' => 'El documento oficial supera el tamaño máximo permitido (5 MB).',
            'document.mimes' => 'El documento oficial debe ser un archivo PDF.',
            'document.extensions' => 'La extensión del documento oficial debe ser PDF.',
        ];
    }
}
