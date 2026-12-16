<?php

namespace App\Http\Middleware;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\User;
use App\Services\AdminBadgeService;
use App\Services\StudentBadgeService;
use App\Services\StudentEnrollmentStatusService;
use App\Support\StudentReviewRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    public function __construct(
        private readonly StudentEnrollmentStatusService $enrollmentStatus,
        private readonly AdminBadgeService $adminBadges,
        private readonly StudentBadgeService $studentBadges,
    ) {}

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
            'studentBadges' => fn (): array => $this->studentBadges->badges($user),
            'adminBadges' => fn (): array => $this->adminBadges->badges($user),
            'studentEnrollment' => fn (): array => $this->enrollmentStatus->status($user),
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
