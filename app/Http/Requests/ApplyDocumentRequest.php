<?php

namespace App\Http\Requests;

use App\Enums\AdmissionDocumentType;
use App\Enums\Permission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ApplyDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(Permission::DocumentsDirectoryManage->value) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'path' => ['required', 'string', 'max:500'],
            'admission_id' => ['required', 'integer', Rule::exists('admissions', 'id')],
            'type' => ['required', Rule::in(array_column(AdmissionDocumentType::options(), 'value'))],
        ];
    }
}
