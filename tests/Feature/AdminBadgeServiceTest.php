<?php

use App\Enums\AdmissionStatus;
use App\Enums\Permission;
use App\Enums\ProcedureRequestStatus;
use App\Models\Admission;
use App\Models\AdmissionDocument;
use App\Models\ProcedureRequest;
use App\Models\User;
use App\Services\AdminBadgeService;
use App\Services\CampusContextResolver;
use Database\Seeders\Core\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->service = app(AdminBadgeService::class);
});

/**
 * Administrative user with exactly the granted permissions, no role, so the
 * permission gating of each counter can be asserted precisely.
 * Usuario administrativo con exactamente los permisos otorgados, sin rol,
 * para afirmar con precisión el filtro por permiso de cada contador.
 */
function badgeAdmin(array $permissions = []): User
{
    $user = User::factory()->create();

    if ($permissions !== []) {
        $user->givePermissionTo($permissions);
    }

    return $user;
}

test('returns zeroed badges for guests and users without administrative context', function () {
    $empty = $this->service->badges(null);

    expect($empty)->toBe([
        'notifications' => 0,
        'admissions' => 0,
        'procedures' => 0,
        'documents' => 0,
    ]);

    $plainUser = User::factory()->create();

    expect($this->service->badges($plainUser))->toBe([
        'notifications' => 0,
        'admissions' => 0,
        'procedures' => 0,
        'documents' => 0,
    ]);
});

test('counts pending admissions procedures and documents according to permissions', function () {
    $admin = badgeAdmin([
        Permission::AdmissionsView->value,
        Permission::AdmissionsManage->value,
    ]);

    Admission::factory()->create(['status' => AdmissionStatus::Recibida->value]);
    Admission::factory()->create(['status' => AdmissionStatus::EnRevision->value]);
    Admission::factory()->create(['status' => AdmissionStatus::Aprobada->value]);

    ProcedureRequest::factory()->create(['status' => ProcedureRequestStatus::Pendiente->value]);
    ProcedureRequest::factory()->create(['status' => ProcedureRequestStatus::EnProceso->value]);
    ProcedureRequest::factory()->create(['status' => ProcedureRequestStatus::Aprobado->value]);

    $pendingAdmission = Admission::factory()->create(['status' => AdmissionStatus::Recibida->value]);

    AdmissionDocument::factory()->create(['admission_id' => $pendingAdmission->id]);
    AdmissionDocument::factory()->validated()->create(['admission_id' => $pendingAdmission->id]);

    $badges = $this->service->badges($admin);

    expect($badges['admissions'])->toBe(3)
        ->and($badges['procedures'])->toBe(2)
        ->and($badges['documents'])->toBe(1)
        ->and($badges['notifications'])->toBe(0);

    // EN: Without AdmissionsManage the procedures counter stays hidden.
    // ES: Sin AdmissionsManage el contador de trámites permanece oculto.
    $viewer = badgeAdmin([Permission::AdmissionsView->value]);
    $viewerBadges = $this->service->badges($viewer);

    expect($viewerBadges['admissions'])->toBe(3)
        ->and($viewerBadges['procedures'])->toBe(0)
        ->and($viewerBadges['documents'])->toBe(1);
});

test('isolates counters by the active campus context', function () {
    $admin = badgeAdmin([Permission::AdmissionsView->value]);

    $resolver = app(CampusContextResolver::class);
    $resolver->useCampus(1);

    Admission::factory()->create(['campus_id' => 1]);
    Admission::factory()->create(['campus_id' => 2]);

    expect($this->service->badges($admin)['admissions'])->toBe(1);

    // EN: A different active campus must not read the cached campus-1 payload.
    // ES: Una sede activa distinta no debe leer el payload cacheado de la sede 1.
    $resolver->useCampus(2);

    expect($this->service->badges($admin)['admissions'])->toBe(1);

    // EN: Without campus context (matrix admin) all campuses are counted.
    // ES: Sin contexto de sede (admin matriz) se cuentan todas las sedes.
    $resolver->useCampus(0);
    $resolver->seeAll();

    expect($this->service->badges($admin)['admissions'])->toBe(2);
});

test('caches the payload and refreshes it after flush', function () {
    $admin = badgeAdmin([Permission::AdmissionsView->value]);

    Admission::factory()->create(['status' => AdmissionStatus::Recibida->value]);

    expect($this->service->badges($admin)['admissions'])->toBe(1);

    // EN: New admission arrives while the cached payload is still valid.
    // ES: Llega una nueva admisión mientras el payload cacheado sigue válido.
    Admission::factory()->create(['status' => AdmissionStatus::Recibida->value]);

    expect($this->service->badges($admin)['admissions'])->toBe(1);

    AdminBadgeService::flush();

    expect($this->service->badges($admin)['admissions'])->toBe(2);
});
