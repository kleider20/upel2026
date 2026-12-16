<?php

namespace App\Http\Requests;

use App\Enums\ProcedureRequestType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProcedureRequest extends FormRequest
{
    /**
     * Any authenticated student can request a procedure.
     * Cualquier estudiante autenticado puede solicitar un trámite.
     */
    public function authorize(): bool
    {
        return $this->user()?->isStudent() ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', 'string', Rule::in(ProcedureRequestType::values())],
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
            'attachment' => [
                'nullable',
                'file',
                'max:5120',
                'mimes:pdf,jpg,jpeg,png',
                'extensions:pdf,jpg,jpeg,png',
            ],
            'payment_receipt' => [
                'required',
                'file',
                'max:5120',
                'mimes:pdf,jpg,jpeg,png',
                'extensions:pdf,jpg,jpeg,png',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'Selecciona el tipo de trámite.',
            'type.in' => 'El tipo de trámite no es válido.',
            'reason.required' => 'Describe el motivo de tu solicitud.',
            'reason.min' => 'El motivo debe tener al menos 10 caracteres.',
            'reason.max' => 'El motivo no puede superar los 2000 caracteres.',
            'attachment.file' => 'El archivo adjunto no es válido.',
            'attachment.max' => 'El archivo supera el tamaño máximo permitido (5 MB).',
            'attachment.mimes' => 'El archivo debe ser PDF, JPG o PNG.',
            'attachment.extensions' => 'La extensión del archivo debe ser PDF, JPG o PNG.',
            'payment_receipt.required' => 'Debes adjuntar el comprobante de pago.',
            'payment_receipt.file' => 'El comprobante de pago no es válido.',
            'payment_receipt.max' => 'El comprobante de pago supera el tamaño máximo permitido (5 MB).',
            'payment_receipt.mimes' => 'El comprobante de pago debe ser PDF, JPG o PNG.',
            'payment_receipt.extensions' => 'La extensión del comprobante debe ser PDF, JPG o PNG.',
        ];
    }
}
