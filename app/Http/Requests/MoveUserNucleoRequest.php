<?php

namespace App\Http\Requests;

use App\Enums\Permission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MoveUserNucleoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(Permission::UsersManage->value) === true
            && $this->user()?->can(Permission::UsersMoveNucleo->value) === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nucleo_id' => ['required', 'integer', Rule::exists('nucleos', 'id')],
        ];
    }
}
