<?php

namespace App\Http\Middleware;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\Enrollment;
use App\Models\User;
use App\Services\StudentSuspensionService;
use App\Support\AdmissionWindow;
use App\Support\StudentEnrollment;
use App\Support\StudentReviewRequests;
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
                    'roles' => $user->getRoleNames()->values(),
                    'permissions' => $this->permissionNames($user),
                    'portal_role' => $user->portalRole()?->value,
                    'portal_role_label' => $user->portalRole()?->label(),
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
}
