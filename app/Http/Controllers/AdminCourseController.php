<?php

namespace App\Http\Controllers;

use App\Enums\Permission;
use App\Http\Requests\CourseRequest;
use App\Models\Course;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class AdminCourseController extends Controller
{
    /**
     * EN: List continuing-education offerings shown on the landing page.
     * ES: Listado de cursos/talleres/diplomados publicados en la landing.
     */
    public function index(Request $request): Response
    {
        $this->authorizeView($request);

        $courses = $this->courses()
            ->map(static fn (Course $course): array => [
                'id' => $course->id,
                'name' => $course->name,
                'category' => $course->category,
                'category_label' => $course->categoryLabel(),
                'vicerrectorado' => $course->vicerrectorado,
                'vicerrectorado_label' => $course->vicerrectoradoLabel(),
                'description' => $course->description,
                'modality' => $course->modality,
                'modality_label' => $course->modalityLabel(),
                'duration_weeks' => $course->duration_weeks,
                'workload_hours' => $course->workload_hours,
                'price' => $course->price,
                'icon' => $course->icon,
                'audience' => $course->audience,
                'audience_label' => $course->audienceLabel(),
                'color' => $course->color,
                'image_url' => $course->imageUrl(),
                'is_active' => $course->is_active,
                'edit_url' => route('admin.courses.edit', $course),
                'delete_url' => route('admin.courses.destroy', $course),
            ])
            ->values()
            ->all();

        return Inertia::render('admin/courses/index', [
            'courses' => $courses,
            'stats' => [
                ['label' => 'Cursos y talleres', 'value' => (string) count($courses), 'tone' => 'blue'],
                ['label' => 'Activos', 'value' => (string) collect($courses)->where('is_active', true)->count(), 'tone' => 'green'],
                ['label' => 'Inactivos', 'value' => (string) collect($courses)->where('is_active', false)->count(), 'tone' => 'slate'],
                ['label' => 'Horas totales', 'value' => (string) collect($courses)->sum('workload_hours'), 'tone' => 'gold'],
            ],
            'can_manage' => $request->user()?->can(Permission::CoursesManage->value) ?? false,
        ]);
    }

    /**
     * EN: Show create form.
     * ES: Formulario de creación de un curso o taller.
     */
    public function create(Request $request): Response
    {
        $this->authorizeManage($request);

        return Inertia::render('admin/courses/form', [
            'course' => null,
            'categories' => $this->options(Course::categories()),
            'vicerrectorados' => $this->options(Course::vicerrectorados()),
            'modalities' => $this->options(Course::modalities()),
            'icons' => $this->options(Course::icons()),
            'audiences' => $this->options(Course::audiences()),
            'colors' => $this->options(Course::colors()),
        ]);
    }

    /**
     * EN: Store a new course.
     * ES: Registra un nuevo curso o taller.
     */
    public function store(CourseRequest $request): RedirectResponse
    {
        $data = $this->prepareData($request);
        $image = $request->file('image');

        if ($image !== null) {
            $data['image_path'] = $image->store('courses', 'public');
        }

        Course::query()->create($data);

        return redirect()
            ->route('admin.courses.index')
            ->with('success', 'El curso o taller fue creado correctamente y ya se muestra en la landing.');
    }

    /**
     * EN: Show edit form.
     * ES: Formulario de edición de un curso o taller.
     */
    public function edit(Request $request, Course $course): Response
    {
        $this->authorizeManage($request);

        return Inertia::render('admin/courses/form', [
            'course' => [
                'id' => $course->id,
                'name' => $course->name,
                'category' => $course->category,
                'vicerrectorado' => $course->vicerrectorado,
                'description' => $course->description,
                'modality' => $course->modality,
                'duration_weeks' => $course->duration_weeks,
                'workload_hours' => $course->workload_hours,
                'price' => $course->price,
                'icon' => $course->icon,
                'audience' => $course->audience,
                'color' => $course->color,
                'image_url' => $course->imageUrl(),
                'is_active' => $course->is_active,
            ],
            'categories' => $this->options(Course::categories()),
            'vicerrectorados' => $this->options(Course::vicerrectorados()),
            'modalities' => $this->options(Course::modalities()),
            'icons' => $this->options(Course::icons()),
            'audiences' => $this->options(Course::audiences()),
            'colors' => $this->options(Course::colors()),
        ]);
    }

    /**
     * EN: Update a course.
     * ES: Actualiza un curso o taller.
     */
    public function update(CourseRequest $request, Course $course): RedirectResponse
    {
        $data = $this->prepareData($request);
        $image = $request->file('image');

        if ($image !== null) {
            $this->deleteImage($course->image_path);
            $data['image_path'] = $image->store('courses', 'public');
        } elseif ($request->boolean('remove_image')) {
            $this->deleteImage($course->image_path);
            $data['image_path'] = null;
        }

        $course->update($data);

        return redirect()
            ->route('admin.courses.index')
            ->with('success', 'El curso o taller fue actualizado correctamente.');
    }

    /**
     * EN: Delete a course.
     * ES: Elimina un curso o taller.
     */
    public function destroy(Request $request, Course $course): RedirectResponse
    {
        $this->authorizeManage($request);

        $this->deleteImage($course->image_path);
        $course->delete();

        return redirect()
            ->route('admin.courses.index')
            ->with('success', 'El curso o taller fue eliminado correctamente.');
    }

    /**
     * EN: Courses ordered newest first.
     * ES: Cursos, del más nuevo al más antiguo.
     *
     * @return Collection<int, Course>
     */
    private function courses(): Collection
    {
        return Course::query()
            ->latest()
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @return array<string, mixed>
     */
    private function prepareData(CourseRequest $request): array
    {
        $data = $request->validated();
        unset($data['image'], $data['remove_image']);

        return $data;
    }

    private function deleteImage(?string $path): void
    {
        if ($path !== null) {
            Storage::disk('public')->delete($path);
        }
    }

    private function authorizeView(Request $request): void
    {
        abort_unless(
            $request->user()?->can(Permission::CoursesView->value),
            403,
            'No tienes permiso para ver los cursos y talleres.',
        );
    }

    private function authorizeManage(Request $request): void
    {
        abort_unless(
            $request->user()?->can(Permission::CoursesManage->value),
            403,
            'No tienes permiso para gestionar los cursos y talleres.',
        );
    }

    /**
     * @param  array<string, string>  $values
     * @return array<int, array{value: string, label: string}>
     */
    private function options(array $values): array
    {
        return collect($values)
            ->map(static fn (string $label, string $value): array => [
                'value' => $value,
                'label' => $label,
            ])
            ->values()
            ->all();
    }
}
