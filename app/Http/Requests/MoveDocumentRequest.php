<?php

namespace App\Http\Requests;

use App\Enums\Permission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MoveDocumentRequest extends FormRequest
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
            'document_id' => ['required', 'integer', Rule::exists('admission_documents', 'id')],
            'target_id' => ['required', 'integer', Rule::exists('admissions', 'id')],
        ];
    }
}
