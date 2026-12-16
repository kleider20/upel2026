<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\CampusRequest;
use App\Models\Campus;
use App\Models\Municipality;
use App\Models\Parish;
use App\Models\State;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\CampusCodeGenerator;
use App\Services\InitialPasswordService;
use App\Services\SignatureImageProcessor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * CRUD de sedes (núcleos) y alta de decano. Requiere permiso `nucleos.manage`.
 */
class AdminCampusController extends Controller
{
    public function __construct(
        private readonly CampusCodeGenerator $codes,
        private readonly AuditLogger $audit,
    ) {}

    public function index(Request $request): Response
    {
        $this->authorizeManage($request);

        return Inertia::render('admin/campuses/index', [
            'campuses' => Campus::query()
                ->with(['state', 'municipality', 'parish'])
                ->orderBy('name')
                ->get()
                ->map(fn (Campus $campus): array => $this->campusRow($campus))
                ->all(),
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorizeManage($request);

        return Inertia::render('admin/campuses/form', [
            'campus' => null,
            'geography' => $this->geography(),
            'can_manage' => true,
        ]);
    }

    public function store(CampusRequest $request, InitialPasswordService $passwords, SignatureImageProcessor $images): RedirectResponse
    {
        $data = $request->validated();

        $decanoInput = $request->input('decano', []);
        $decano = [];

        if (is_array($decanoInput) && ! empty($decanoInput['name']) && ! empty($decanoInput['email'])) {
            $decano = validator($decanoInput, [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            ])->validate();
        }
        $credentials = null;
        $decanoUser = null;

        DB::transaction(function () use ($data, $decano, $request, $passwords, &$credentials, &$decanoUser): void {
            $state = State::query()->find($data['state_id']);
            $parish = ! empty($data['parish_id']) ? Parish::query()->find($data['parish_id']) : null;

            $sealPath = $request->file('seal_image')
                ? $images->process($request->file('seal_image'), 'signatures/campuses', 'public', 400)
                : null;

            $campus = Campus::query()->create([
                'state_id' => $data['state_id'],
                'municipality_id' => $data['municipality_id'] ?? $parish?->municipality_id,
                'parish_id' => $data['parish_id'] ?? null,
                'code' => $this->codes->generateCode($state, $parish),
                'name' => $data['name'],
                'full_name' => $data['full_name'],
                'slug' => $this->codes->generateSlug($data['name']),
                'phone' => $data['phone'] ?? null,
                'contact_email' => $data['contact_email'] ?? null,
                'address' => $data['address'] ?? null,
                'schedule' => $data['schedule'] ?? null,
                'is_active' => $request->boolean('is_active', true),
                'is_master' => $request->boolean('is_master'),
                'seal_image_path' => $sealPath,
            ]);

            $this->audit->log('Sede creada', [
                'actor_id' => $request->user()?->id,
                'campus_id' => $campus->id,
                'code' => $campus->code,
            ]);

            if (! empty($decano['name']) && ! empty($decano['email'])) {
                $user = User::query()->create([
                    'name' => $decano['name'],
                    'email' => $decano['email'],
                    'password' => Hash::make((string) Str::password(16)),
                    'campus_id' => $campus->id,
                    'must_change_password' => true,
                    'email_verified_at' => now(),
                ]);
                $user->assignRole(Role::Decano->value);

                // One-time temporary password; the secret goes to cache,
                // not to the database or session. Revealed only once.
                // Contraseña temporal de un solo uso; el secreto va a caché,
                // no a la base ni a la sesión. Se revela una sola vez.
                $credentials = $passwords->issue($user);
                $decanoUser = $user;

                $this->audit->log('Decano creado', [
                    'actor_id' => $request->user()?->id,
                    'target_id' => $user->id,
                    'campus_id' => $campus->id,
                ]);
            }
        });

        $response = redirect()
            ->route('admin.campuses.index')
            ->with('success', 'Sede creada correctamente.');

        if (is_array($credentials) && $decanoUser instanceof User) {
            $response = $response->with($this->passwordFlash($credentials, $decanoUser));
        }

        return $response;
    }

    public function edit(Request $request, Campus $campus): Response
    {
        $this->authorizeManage($request);

        return Inertia::render('admin/campuses/form', [
            'campus' => $this->campusRow($campus->load(['state', 'municipality', 'parish'])),
            'geography' => $this->geography(),
            'can_manage' => true,
        ]);
    }

    public function update(CampusRequest $request, Campus $campus, SignatureImageProcessor $images): RedirectResponse
    {
        $data = $request->validated();
        $parish = ! empty($data['parish_id']) ? Parish::query()->find($data['parish_id']) : null;

        $payload = [
            'state_id' => $data['state_id'],
            'municipality_id' => $data['municipality_id'] ?? $parish?->municipality_id,
            'parish_id' => $data['parish_id'] ?? null,
            'name' => $data['name'],
            'full_name' => $data['full_name'],
            'phone' => $data['phone'] ?? null,
            'contact_email' => $data['contact_email'] ?? null,
            'address' => $data['address'] ?? null,
            'schedule' => $data['schedule'] ?? null,
            'is_active' => $request->boolean('is_active', $campus->is_active),
            'is_master' => $request->boolean('is_master', $campus->is_master),
        ];

        if ($request->hasFile('seal_image')) {
            $old = $campus->seal_image_path;
            $payload['seal_image_path'] = $images->process($request->file('seal_image'), 'signatures/campuses/'.$campus->id, 'public', 400);
            if (is_string($old) && $old !== '' && $old !== $payload['seal_image_path']) {
                Storage::disk('public')->delete($old);
            }
        }

        $campus->update($payload);

        $this->audit->log('Sede actualizada', [
            'actor_id' => $request->user()?->id,
            'campus_id' => $campus->id,
        ]);

        return redirect()->route('admin.campuses.index')->with('success', 'Sede actualizada.');
    }

    public function destroy(Request $request, Campus $campus): RedirectResponse
    {
        $this->authorizeManage($request);

        // Campuses with data are not deleted; they are deactivated to avoid breaking references.
        // No se borran sedes con datos: se desactivan para no romper referencias.
        if ($this->hasReferences($campus)) {
            return back()->with('error', 'No se puede eliminar una sede con usuarios o registros asociados; desactívala.');
        }

        $campus->delete();

        $this->audit->log('Sede eliminada', [
            'actor_id' => $request->user()?->id,
            'campus_id' => $campus->id,
        ]);

        return redirect()->route('admin.campuses.index')->with('success', 'Sede eliminada.');
    }

    /** Formulario de alta de decano para una sede existente. */
    public function createDean(Request $request, Campus $campus): Response
    {
        $this->authorizeManage($request);

        return Inertia::render('admin/campuses/dean', [
            'campus' => $this->campusRow($campus->load(['state', 'municipality', 'parish'])),
        ]);
    }

    /** Crea el decano de una sede con contraseña temporal de un solo uso. */
    public function storeDean(Request $request, Campus $campus, InitialPasswordService $passwords): RedirectResponse
    {
        $this->authorizeManage($request);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
        ]);

        $user = DB::transaction(function () use ($data, $campus): User {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make((string) Str::password(16)),
                'campus_id' => $campus->id,
                'must_change_password' => true,
                'email_verified_at' => now(),
            ]);
            $user->assignRole(Role::Decano->value);

            $this->audit->log('Decano creado', [
                'campus_id' => $campus->id,
                'target_id' => $user->id,
                'target_email' => $user->email,
            ]);

            return $user;
        });

        $credentials = $passwords->issue($user);

        return back()
            ->with('success', 'Decano creado. Se envió un correo con credenciales temporales.')
            ->with($this->passwordFlash($credentials, $user));
    }

    /** @return array<string, mixed> */
    private function campusRow(Campus $campus): array
    {
        return [
            'id' => $campus->id,
            'code' => $campus->code,
            'name' => $campus->name,
            'full_name' => $campus->full_name,
            'slug' => $campus->slug,
            'state_id' => $campus->state_id,
            'municipality_id' => $campus->municipality_id,
            'parish_id' => $campus->parish_id,
            'state' => $campus->state?->name,
            'municipality' => $campus->municipality?->name,
            'parish' => $campus->parish?->name,
            'phone' => $campus->phone,
            'contact_email' => $campus->contact_email,
            'address' => $campus->address,
            'schedule' => $campus->schedule,
            'is_active' => $campus->is_active,
            'is_master' => $campus->is_master,
            'seal_image_path' => $campus->seal_image_path,
            'seal_image_url' => $campus->seal_image_path ? Storage::disk('public')->url($campus->seal_image_path) : null,
            'is_principal' => $campus->isPrincipal(),
            'users_count' => $campus->users()->count(),
        ];
    }

    /** @return array<int, array{id: int, name: string, code: string, municipalities: array<int, array{id: int, name: string, parishes: array<int, array{id: int, name: string}>}>}> */
    private function geography(): array
    {
        return State::query()
            ->orderByRaw('lower(name)')
            ->get(['id', 'name', 'code'])
            ->map(static function (State $state): array {
                $municipalities = Municipality::query()
                    ->where('state_id', $state->id)
                    ->orderByRaw('lower(name)')
                    ->get(['id', 'name'])
                    ->map(static fn (Municipality $municipality): array => [
                        'id' => $municipality->id,
                        'name' => $municipality->name,
                        'parishes' => Parish::query()
                            ->where('municipality_id', $municipality->id)
                            ->orderByRaw('lower(name)')
                            ->get(['id', 'name'])
                            ->map(static fn (Parish $parish): array => [
                                'id' => $parish->id,
                                'name' => $parish->name,
                            ])
                            ->all(),
                    ])
                    ->all();

                return [
                    'id' => $state->id,
                    'name' => $state->name,
                    'code' => $state->code,
                    'municipalities' => $municipalities,
                ];
            })
            ->all();
    }

    private function hasReferences(Campus $campus): bool
    {
        return $campus->users()->exists()
            || DB::table('admissions')->where('campus_id', $campus->id)->exists();
    }

    /** @param array{token: string, password: string} $credentials @return array<string, string> */
    private function passwordFlash(array $credentials, User $target): array
    {
        return [
            'initial_password_token' => $credentials['token'],
            'initial_password_email' => $target->email,
            'initial_password_subject' => $target->name,
            'initial_password_reveal_url' => route('admin.users.password.credentials', ['user' => $target->id]),
            'initial_password_regenerate_url' => route('admin.users.password.regenerate', ['user' => $target->id]),
        ];
    }

    private function authorizeManage(Request $request): void
    {
        abort_unless($request->user()?->can(Permission::CampusesManage->value), 403);
    }
}
