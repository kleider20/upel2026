<?php

namespace App\Http\Requests;

use App\Enums\Permission;
use Illuminate\Foundation\Http\FormRequest;

class RejectDocumentRevisionRequest extends FormRequest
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
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
