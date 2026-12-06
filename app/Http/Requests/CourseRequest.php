<?php

namespace App\Http\Requests;

use App\Enums\Permission;
use App\Models\Course;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CourseRequest extends FormRequest
{
    /**
     * EN: Only roles with course management permission can manage courses.
     * ES: Solo roles con permiso de gestión pueden administrar cursos.
     */
    public function authorize(): bool
    {
        return $this->user()?->can(Permission::CoursesManage->value) ?? false;
    }

    /**
     * EN: Normalize fields before validation.
     * ES: Normaliza los campos antes de validarlos.
     */
    protected function prepareForValidation(): void
    {
        $nullable = fn (string $key): ?string => $this->filled($key)
            ? trim((string) $this->input($key))
            : null;

        $this->merge([
            'name' => Str::of((string) $this->input('name'))->squish()->toString(),
            'category' => $nullable('category'),
            'vicerrectorado' => $nullable('vicerrectorado'),
            'description' => trim((string) $this->input('description')),
            'modality' => $nullable('modality'),
            'price' => $nullable('price'),
            'icon' => $nullable('icon'),
            'audience' => $nullable('audience'),
            'color' => $nullable('color'),
            'duration_weeks' => (int) $this->input('duration_weeks'),
            'workload_hours' => (int) $this->input('workload_hours'),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:160'],
            'category' => ['required', Rule::in(array_keys(Course::categories()))],
            'vicerrectorado' => ['required', Rule::in(array_keys(Course::vicerrectorados()))],
            'description' => ['required', 'string', 'max:600'],
            'modality' => ['required', Rule::in(array_keys(Course::modalities()))],
            'duration_weeks' => ['required', 'integer', 'min:1', 'max:104'],
            'workload_hours' => ['required', 'integer', 'min:1', 'max:2000'],
            'price' => ['required', 'string', 'max:60'],
            'icon' => ['required', Rule::in(array_keys(Course::icons()))],
            'audience' => ['required', Rule::in(array_keys(Course::audiences()))],
            'color' => ['required', Rule::in(array_keys(Course::colors()))],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_image' => ['nullable', 'boolean'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Indica el nombre del curso o taller.',
            'category.required' => 'Selecciona la categoría de la oferta.',
            'category.in' => 'La categoría seleccionada no es válida.',
            'vicerrectorado.required' => 'Selecciona el vicerrectorado responsable.',
            'vicerrectorado.in' => 'El vicerrectorado seleccionado no es válido.',
            'description.required' => 'Indica la descripción del curso o taller.',
            'modality.in' => 'La modalidad seleccionada no es válida.',
            'duration_weeks.min' => 'La duración debe ser de al menos 1 semana.',
            'workload_hours.min' => 'La carga debe ser de al menos 1 hora.',
            'price.required' => 'Indica la inversión o “Certificado”.',
            'icon.in' => 'El icono seleccionado no es válido.',
            'audience.in' => 'El público objetivo seleccionado no es válido.',
            'color.in' => 'El color seleccionado no es válido.',
            'image.image' => 'La imagen debe ser una imagen.',
            'image.mimes' => 'La imagen debe ser JPG, PNG o WEBP.',
            'image.max' => 'La imagen no puede superar los 2 MB.',
        ];
    }
}
