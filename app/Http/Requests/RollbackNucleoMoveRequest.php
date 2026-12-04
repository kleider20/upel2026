<?php

namespace App\Http\Requests;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;

class RollbackNucleoMoveRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(Role::Admin->value) === true
            || $this->user()?->hasRole(Role::SuperAdmin->value) === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'force' => ['nullable', 'boolean'],
            'reviewed' => ['required_if:force,1', 'required_if:force,true', 'boolean'],
        ];
    }

    public function wantsForce(): bool
    {
        return $this->boolean('force');
    }
}
