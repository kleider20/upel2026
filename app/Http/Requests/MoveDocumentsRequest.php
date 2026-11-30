<?php

namespace App\Http\Requests;

use App\Enums\Permission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MoveDocumentsRequest extends FormRequest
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
            'source_id' => ['required', 'integer', Rule::exists('admissions', 'id')],
            'target_id' => ['required', 'integer', 'different:source_id', Rule::exists('admissions', 'id')],
            'target_cedula' => ['required', 'string', 'max:30'],
        ];
    }
}
