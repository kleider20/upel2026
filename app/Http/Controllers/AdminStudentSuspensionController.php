<?php

namespace App\Http\Controllers;

use App\Enums\Permission;
use App\Enums\Role;
use App\Enums\SuspensionResolution;
use App\Http\Requests\ManualEnrollmentRequest;
use App\Http\Requests\UpdateStudentSuspensionRequest;
use App\Models\AcademicPeriod;
use App\Models\Enrollment;
use App\Models\StudentProfile;
use App\Models\StudentSuspension;
use App\Models\Subject;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Revisión de suspensiones e inscripción manual de control de estudios.
 */
class AdminStudentSuspensionController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * Casos detectados, con filtro por estado y núcleo del actor.
     */
    public function index(Request $request): Response
    {
        $actor = $request->user();
        abort_unless($actor?->can(Permission::StudentsSuspensionManage->value), 403);

        $filter = $request->string('status')->toString();
        $filter = in_array($filter, ['pending', 'inactive', 'all'], true) ? $filter : 'pending';

        $query = StudentSuspension::query()
            ->with([
                'student:id,name,email,campus_id',
                'student.studentProfile:user_id,student_code',
                'resolvedBy:id,name',
            ]);

        if (! $actor->hasRole(Role::SuperAdmin->value)) {
            abort_if($actor->campus_id === null, 403, 'Tu cuenta no tiene un núcleo asignado.');

            $query->whereHas('student', static fn ($query) => $query
                ->where('users.campus_id', $actor->campus_id));
        }

        $query->when($filter === 'pending', static fn ($query) => $query
            ->where('resolution', SuspensionResolution::Pendiente->value))
            ->when($filter === 'inactive', static fn ($query) => $query
                ->whereIn('resolution', array_map(
                    static fn (SuspensionResolution $case): string => $case->value,
                    SuspensionResolution::inactiveCases(),
                )));

        $suspensions = $query->latest()->paginate(12)->withQueryString();

        // A single query resolves the names of all subjects on the page.
        // Una sola consulta resuelve los nombres de todas las materias de la página.
        $subjectIds = $suspensions->getCollection()
            ->flatMap(static fn (StudentSuspension $suspension): array => $suspension->subject_ids)
            ->unique()
            ->values()
            ->all();
        $subjectNames = Subject::query()->whereIn('id', $subjectIds)->pluck('name', 'id');

        $suspensions->setCollection($suspensions->getCollection()->map(
            fn (StudentSuspension $suspension): array => $this->present($suspension, $subjectNames),
        ));

        return Inertia::render('admin/suspensions/index', [
            'suspensions' => $suspensions,
            'filters' => ['status' => $filter],
            'resolutions' => array_map(
                static fn (SuspensionResolution $case): array => [
                    'value' => $case->value,
                    'label' => $case->label(),
                ],
                [SuspensionResolution::Indefinida, SuspensionResolution::HastaFecha, SuspensionResolution::Levantada],
            ),
            'can_enroll_manually' => $actor->can(Permission::EnrollmentsManage->value),
            'subjects' => Subject::query()
                ->orderBy('name')
                ->get()
                ->map(static fn (Subject $subject): array => [
                    'id' => $subject->id,
                    'code' => $subject->code,
                    'name' => $subject->name,
                    'period' => (int) $subject->period,
                ])
                ->values()
                ->all(),
        ]);
    }

    /**
     * Control de estudios resuelve el caso: indefinida, fecha de fin o reactivación.
     */
    public function update(
        UpdateStudentSuspensionRequest $request,
        StudentSuspension $suspension,
    ): RedirectResponse {
        $this->authorizeSuspension($request, $suspension);

        $validated = $request->validated();
        $resolution = SuspensionResolution::from($validated['resolution']);

        $suspension->forceFill([
            'resolution' => $resolution,
            'ends_at' => $resolution === SuspensionResolution::HastaFecha
                ? $validated['ends_at']
                : null,
            'resolved_at' => now(),
            'resolved_by' => $request->user()?->id,
            'notes' => $validated['notes'] ?? null,
        ])->save();

        $this->audit->log('Suspensión estudiantil resuelta', [
            'actor_id' => $request->user()?->id,
            'suspension_id' => $suspension->id,
            'student_id' => $suspension->user_id,
            'resolution' => $resolution->value,
            'ends_at' => $suspension->ends_at?->toDateString(),
        ]);

        return back()->with('success', 'La suspensión quedó como '.$resolution->label().'.');
    }

    /**
     * Inscripción manual sin ventanas ni prerrequisitos, con auditoría obligatoria.
     */
    public function manualEnrollment(
        ManualEnrollmentRequest $request,
        StudentProfile $student,
    ): RedirectResponse {
        $actor = $request->user();
        abort_unless($actor?->can(Permission::EnrollmentsManage->value), 403);

        if (! $actor->hasRole(Role::SuperAdmin->value)) {
            abort_if($actor->campus_id === null, 403, 'Tu cuenta no tiene un núcleo asignado.');
            abort_unless($student->user?->campus_id === $actor->campus_id, 403, 'El estudiante no pertenece a tu núcleo.');
        }

        $validated = $request->validated();
        $period = ($validated['academic_period_id'] ?? null) !== null
            ? AcademicPeriod::query()->findOrFail($validated['academic_period_id'])
            : AcademicPeriod::query()->where('is_active', true)->first();

        abort_if($period === null, 422, 'No hay un período académico activo para la inscripción.');

        $subjectIds = array_values(array_unique(array_map('intval', $validated['subject_ids'])));

        DB::transaction(function () use ($student, $subjectIds, $period): void {
            foreach ($subjectIds as $subjectId) {
                Enrollment::query()->firstOrCreate(
                    [
                        'student_id' => $student->user_id,
                        'subject_id' => $subjectId,
                        'academic_period_id' => $period->id,
                    ],
                    ['status' => 'cursando'],
                );
            }
        });

        $this->audit->log('Inscripción manual realizada', [
            'actor_id' => $actor->id,
            'student_id' => $student->user_id,
            'student_code' => $student->student_code,
            'period' => $period->name,
            'subject_ids' => $subjectIds,
            'reason' => $validated['reason'],
        ]);

        return back()->with('success', 'Inscripción manual registrada para '.$student->user?->name.'.');
    }

    /**
     * Verifica permiso y núcleo del caso a resolver.
     */
    private function authorizeSuspension(Request $request, StudentSuspension $suspension): void
    {
        $actor = $request->user();
        abort_unless($actor?->can(Permission::StudentsSuspensionManage->value), 403);

        if ($actor->hasRole(Role::SuperAdmin->value)) {
            return;
        }

        abort_if($actor->campus_id === null, 403, 'Tu cuenta no tiene un núcleo asignado.');
        abort_unless($suspension->student?->campus_id === $actor->campus_id, 403, 'El caso no pertenece a tu núcleo.');
    }

    /**
     * @param  Collection<int, string>  $subjectNames
     * @return array<string, mixed>
     */
    private function present(StudentSuspension $suspension, Collection $subjectNames): array
    {
        $studentCode = $suspension->student?->studentProfile?->student_code;

        return [
            'id' => $suspension->id,
            'student_name' => $suspension->student?->name ?? '—',
            'student_email' => $suspension->student?->email ?? '—',
            'student_code' => $studentCode ?? '—',
            'subject_ids' => $suspension->subject_ids,
            'subject_names' => collect($suspension->subject_ids)
                ->map(static fn (int $id): string => $subjectNames->get($id, '—'))
                ->values()
                ->all(),
            'resolution' => $suspension->resolution->value,
            'resolution_label' => $suspension->resolution->label(),
            'ends_at' => $suspension->ends_at?->format('d/m/Y'),
            'notes' => $suspension->notes,
            'reviewer' => $suspension->resolvedBy?->name,
            'detected_at' => $suspension->created_at?->format('d/m/Y h:i A'),
            'update_url' => route('admin.suspensions.update', ['suspension' => $suspension->id]),
            'manual_enrollment_url' => $studentCode !== null
                ? route('admin.students.manual-enrollment', ['student' => $studentCode])
                : null,
        ];
    }
}
