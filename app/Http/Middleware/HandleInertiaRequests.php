<?php

namespace App\Http\Middleware;

use App\Enums\AdmissionDocumentStatus;
use App\Enums\AdmissionStatus;
use App\Enums\Permission;
use App\Enums\ProcedureRequestStatus;
use App\Enums\Role;
use App\Models\Admission;
use App\Models\AdmissionDocument;
use App\Models\Enrollment;
use App\Models\ProcedureRequest;
use App\Models\User;
use App\Services\CampusContextResolver;
use App\Services\StudentSuspensionService;
use App\Support\AdmissionWindow;
use App\Support\StudentEnrollment;
use App\Support\StudentReviewRequests;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    public function __construct(private readonly StudentSuspensionService $suspensions) {}

    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user !== null ? [
                    ...$user->only([
                        'id',
                        'name',
                        'email',
                        'email_verified_at',
                        'created_at',
                        'updated_at',
                    ]),
                    'campus_id' => $user->campus_id,
                    'roles' => $user->getRoleNames()->values(),
                    'permissions' => $this->permissionNames($user),
                    'portal_role' => $user->portalRole()?->value,
                    'portal_role_label' => $user->portalRole()?->label(),
                    'is_admin_portal' => $user->hasAnyRole(Role::adminPortalValues()),
                    'avatar_url' => match (true) {
                        $user->isProfessor() => $user->professorProfile?->photoUrl(),
                        $user->isStudent() => $user->studentProfile?->avatarUrl(),
                        default => null,
                    },
                ] : null,
            ],
            'flash' => [
                'success' => fn (): ?string => $request->session()->get('success'),
                'error' => fn (): ?string => $request->session()->get('error'),
                // EN: Unique nonce so the frontend re-shows the same flash on repeated actions.
                // ES: Nonce único para que el frontend re-muestre el mismo flash en acciones repetidas.
                'nonce' => fn (): string => (string) Str::uuid(),
            ],
            'studentNotifications' => fn (): array => $user?->isStudent()
                ? [
                    'unread_count' => $user->unreadNotifications()->count(),
                    'items' => $user->notifications()
                        ->latest()
                        ->limit(8)
                        ->get()
                        ->map(static fn ($notification): array => [
                            'id' => $notification->id,
                            'title' => data_get($notification->data, 'title', 'Notificación'),
                            'message' => data_get($notification->data, 'message', ''),
                            'destination' => data_get($notification->data, 'destination'),
                            'is_read' => $notification->read_at !== null,
                        ])
                        ->all(),
                ]
                : ['unread_count' => 0, 'items' => []],
            'adminReviewRequests' => fn (): array => $this->adminReviewRequests($user),
            'studentBadges' => fn (): array => $this->studentBadges($user),
            'adminBadges' => fn (): array => $this->adminBadges($user),
            'studentEnrollment' => fn (): array => $this->studentEnrollment($user),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /**
     * Permisos que se comparten con el frontend.
     *
     * El superadministrador recibe siempre todos los permisos del sistema,
     * igual que en el backend, sin depender de lo guardado en la base.
     *
     * @return array<int, string>
     */
    private function permissionNames(User $user): array
    {
        $names = $user->getAllPermissions()->pluck('name');

        if ($user->hasRole(Role::SuperAdmin->value)) {
            $names = $names->merge(Permission::values(Permission::cases()));
        }

        return $names->unique()->values()->all();
    }

    /**
     * Ventana de inscripción que ven los estudiantes en su portal.
     *
     * @return array{is_open: bool, submitted: bool, is_suspended: bool, suspension_message: string|null, suspension_resolution: string|null, url: string, opens_at: string, closes_at: string, reason: string}
     */
    private function studentEnrollment(?User $user): array
    {
        $empty = [
            'is_open' => false,
            'submitted' => false,
            'is_suspended' => false,
            'suspension_message' => null,
            'url' => '',
            'opens_at' => '',
            'closes_at' => '',
            'reason' => '',
        ];

        if ($user === null || ! $user->isStudent()) {
            return $empty;
        }

        $window = new AdmissionWindow;
        $enrollment = StudentEnrollment::for($user);
        $suspended = $enrollment->suspendedSubjects();
        $suspension = $this->suspensions->sync($user);

        return [
            'is_open' => $window->isEnrollmentOpen() && $suspended->isEmpty(),
            'submitted' => Enrollment::query()
                ->where('student_id', $user->id)
                ->whereHas('academicPeriod', static fn ($query) => $query->where('ends_at', '>=', now()))
                ->exists(),
            'is_suspended' => $suspended->isNotEmpty(),
            'suspension_message' => $suspended->isNotEmpty()
                ? 'Has reprobado una materia por tercera vez. Debes dirigirte a control de estudios.'
                : null,
            'suspension_resolution' => $suspension?->resolution->label(),
            'url' => route('student.enrollment.index', absolute: false),
            'opens_at' => $window->enrollmentOpensAt()->format('d/m/Y'),
            'closes_at' => $window->enrollmentClosesAt()->format('d/m/Y'),
            'reason' => $window->enrollmentClosureContext()['reason'],
        ];
    }

    /**
     * Solicitudes de revisión que el personal autorizado debe atender.
     *
     * @return array{can_review: bool, pending_students: int, pending_total: int, items: array<int, array{id: int, student_name: string, student_code: string|null, type: string, type_label: string, message: string, requested_at: string|null, url: string|null}>}
     */
    private function adminReviewRequests(?User $user): array
    {
        $empty = [
            'can_review' => false,
            'pending_students' => 0,
            'pending_total' => 0,
            'items' => [],
        ];

        if (
            $user === null
            || ! $user->can(Permission::StudentsView->value)
            || ! $user->can(Permission::StudentsViewPrivate->value)
        ) {
            return $empty;
        }

        return ['can_review' => true, ...StudentReviewRequests::overview()];
    }

    /**
     * Counters for the student sidebar badges and notification bell.
     * Contadores para las insignias del menú y la campana del estudiante.
     *
     * EN: `notifications` counts unread database notifications; `procedures`
     * counts resolutions the student has not opened yet plus requests still in
     * process, so the badge disappears after visiting "Mis Trámites".
     * ES: `notifications` cuenta las notificaciones no leídas; `procedures`
     * cuenta las resoluciones aún no abiertas más los trámites en proceso, así
     * la insignia desaparece después de visitar «Mis Trámites».
     *
     * @return array{notifications: int, procedures: int}
     */
    private function studentBadges(?User $user): array
    {
        $empty = [
            'notifications' => 0,
            'procedures' => 0,
        ];

        if ($user === null || ! $user->isStudent()) {
            return $empty;
        }

        $unseenResolutions = ProcedureRequest::query()
            ->where('student_id', $user->id)
            ->whereIn('status', [
                ProcedureRequestStatus::Aprobado->value,
                ProcedureRequestStatus::Rechazado->value,
                ProcedureRequestStatus::Entregado->value,
            ])
            ->where(static function (Builder $query): void {
                $query->whereNull('student_seen_at')
                    ->orWhereColumn('student_seen_at', '<', 'reviewed_at');
            })
            ->count();

        $inProcess = ProcedureRequest::query()
            ->where('student_id', $user->id)
            ->where('status', ProcedureRequestStatus::EnProceso->value)
            ->count();

        return [
            'notifications' => $user->unreadNotifications()->count(),
            'procedures' => $unseenResolutions + $inProcess,
        ];
    }

    /**
     * Pending counters for the admin sidebar and notification bell.
     * Contadores pendientes para el menú lateral administrativo y la campana.
     * Campus isolation is enforced by BelongsToCampus global scopes (active campus).
     * El aislamiento por sede lo aplican los scopes globales de BelongsToCampus (sede activa).
     *
     * @return array{notifications: int, admissions: int, procedures: int, documents: int}
     */
    private function adminBadges(?User $user): array
    {
        $empty = [
            'notifications' => 0,
            'admissions' => 0,
            'procedures' => 0,
            'documents' => 0,
        ];

        if ($user === null) {
            return $empty;
        }

        $resolver = app(CampusContextResolver::class);
        $isAdminContext = $user->getRoleNames()->isNotEmpty() || $user->getAllPermissions()->isNotEmpty();

        if (! $isAdminContext) {
            return $empty;
        }

        $notifications = $user->unreadNotifications()->count();

        $admissions = $user->can(Permission::AdmissionsView->value)
            ? Admission::query()
                ->whereIn('status', [AdmissionStatus::Recibida->value, AdmissionStatus::EnRevision->value])
                ->count()
            : 0;

        $procedures = $user->can(Permission::AdmissionsManage->value)
            ? ProcedureRequest::query()
                ->whereIn('status', [
                    ProcedureRequestStatus::Pendiente->value,
                    ProcedureRequestStatus::EnProceso->value,
                ])
                ->count()
            : 0;

        $documents = $user->can(Permission::AdmissionsView->value)
            ? AdmissionDocument::query()
                ->where('status', AdmissionDocumentStatus::Pendiente->value)
                ->whereHas('admission')
                ->count()
            : 0;

        // Touch resolver so campus context is explicitly respected in this computation.
        // Se referencia el resolver para dejar explícito el respeto al contexto de sede.
        $resolver->currentId();

        return [
            'notifications' => $notifications,
            'admissions' => $admissions,
            'procedures' => $procedures,
            'documents' => $documents,
        ];
    }
}
