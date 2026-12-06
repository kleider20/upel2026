<?php

namespace App\Http\Requests;

use App\Enums\Permission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MoveAdmissionCampusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(Permission::DocumentsDirectoryManage->value) === true
            && $this->user()?->can(Permission::AdmissionsMoveCampus->value) === true
            && $this->user()?->can(Permission::UsersMoveCampus->value) === true
            && $this->user()?->can(Permission::UsersManage->value) === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'campus_id' => ['required', 'integer', Rule::exists('campuses', 'id')],
        ];
    }
}
