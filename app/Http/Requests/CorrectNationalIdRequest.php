<?php

namespace App\Http\Requests;

use App\Enums\Permission;
use Illuminate\Foundation\Http\FormRequest;

class CorrectNationalIdRequest extends FormRequest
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
            'id_number' => ['required', 'string', 'max:30'],
            'reason' => ['required', 'string', 'max:500'],
        ];
    }
}
