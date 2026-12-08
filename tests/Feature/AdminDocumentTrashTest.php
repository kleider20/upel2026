<?php

use App\Enums\AdmissionDocumentStatus;
use App\Enums\AdmissionDocumentType;
use App\Enums\Role;
use App\Models\Admission;
use App\Models\AdmissionDocument;
use App\Models\AdmissionDocumentRevision;
use App\Models\User;
use App\Services\DocumentDirectoryService;
use Database\Seeders\Core\RolePermissionSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    Storage::fake('local');
});

/**
 * User with trash permission on the given nucleus.
 * Usuario con permiso de papelera en el núcleo indicado.
 */
function papeleraActor(Role $role, int $nucleoId = 1): User
{
    $actor = User::factory()->create(['campus_id' => $nucleoId]);
    $actor->assignRole($role->value);

    return $actor;
}

/**
 * File `E-84512367` in `admissions/{nucleo}/E-84512367` with document and revision.
 * Expediente `E-84512367` en `admissions/{nucleo}/E-84512367` con documento y revisión.
 */
function papeleraAdmission(int $nucleoId = 1): Admission
{
    $admission = Admission::factory()->create([
        'campus_id' => $nucleoId,
        'nationality' => 'E',
        'id_number' => '84512367',
    ]);

    $dir = 'admissions/'.$nucleoId.'/E-84512367';
    $docPath = $dir.'/cedula/documento.pdf';
    $revPath = $dir.'/en_revision/revision_cedula.pdf';

    Storage::disk('local')->put($docPath, 'documento');
    Storage::disk('local')->put($revPath, 'revision');

    AdmissionDocument::factory()->create([
        'admission_id' => $admission->id,
        'type' => AdmissionDocumentType::Cedula->value,
        'status' => AdmissionDocumentStatus::Validado->value,
        'path' => $docPath,
        'original_name' => 'documento.pdf',
    ]);

    AdmissionDocumentRevision::factory()->create([
        'admission_id' => $admission->id,
        'type' => AdmissionDocumentType::Cedula->value,
        'status' => AdmissionDocumentStatus::Pendiente->value,
        'path' => $revPath,
        'original_name' => 'revision.pdf',
    ]);

    return $admission;
}

test('trash lists moved records with a 90-day countdown and missing status', function () {
    $admission = papeleraAdmission();

    $this->actingAs(papeleraActor(Role::SuperAdmin))
        ->post(route('admin.document-directory.trash', ['admission' => $admission->id]))
        ->assertRedirect();

    expect(Admission::withTrashed()->findOrFail($admission->id)->trashed())->toBeTrue()
        ->and(AdmissionDocument::withTrashed()->where('admission_id', $admission->id)->whereNotNull('deleted_at')->count())->toBe(1)
        ->and(AdmissionDocumentRevision::withTrashed()->where('admission_id', $admission->id)->whereNotNull('deleted_at')->count())->toBe(1);

    $this->actingAs(papeleraActor(Role::SuperAdmin))
        ->get(route('admin.document-directory.trash.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/document-directory/trash')
            ->where('retention_days', 90)
            ->where('entries.0.id', $admission->id)
            ->where('entries.0.formatted_id_number', 'E-84512367')
            ->where('entries.0.documents_count', 1)
            ->where('entries.0.revisions_count', 1)
            ->where('entries.0.retention_days', 90)
            ->where('entries.0.days_in_trash', 0)
            ->where('entries.0.days_remaining', 90)
            ->where('entries.0.missing', false)
            ->where('entries.0.physical_present', true)
            ->has('history'));
});

test('trash requires permission and respects campus scope', function () {
    $admission = papeleraAdmission();
    $admission->delete();

    $this->actingAs(papeleraActor(Role::PersonalAdministrativo))
        ->get(route('admin.document-directory.trash.index'))
        ->assertForbidden();

    // A coordinator from another nucleus does not see nucleus 1 entries. | Coordinador de otro núcleo no ve entradas de núcleo 1.
    $this->actingAs(papeleraActor(Role::CoordinadorAcademico, 2))
        ->get(route('admin.document-directory.trash.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('entries', []));
});

test('restore recovers admissions, admission_documents, admission_document_revisions and physical files', function () {
    $admission = papeleraAdmission();
    $originalDoc = 'admissions/1/E-84512367/cedula/documento.pdf';
    $originalRev = 'admissions/1/E-84512367/en_revision/revision_cedula.pdf';

    $this->actingAs(papeleraActor(Role::SuperAdmin))
        ->post(route('admin.document-directory.trash', ['admission' => $admission->id]))
        ->assertRedirect();

    // In trash: soft-deleted + physically moved. | En papelera: soft-deleted + físico movido.
    expect(Admission::query()->find($admission->id))->toBeNull()
        ->and(Storage::disk('local')->exists($originalDoc))->toBeFalse()
        ->and(Storage::disk('local')->exists($originalRev))->toBeFalse()
        ->and(collect(Storage::disk('local')->allFiles('admisiones/sede/1/papelera'))->isNotEmpty())->toBeTrue();

    $this->actingAs(papeleraActor(Role::SuperAdmin))
        ->post(route('admin.document-directory.trash.restore', ['admission' => $admission->id]))
        ->assertRedirect();

    $restored = Admission::withTrashed()->findOrFail($admission->id);

    expect($restored->trashed())->toBeFalse()
        ->and($restored->trash_original_folder)->toBeNull()
        ->and($restored->trash_folder)->toBeNull()
        ->and(AdmissionDocument::query()->where('admission_id', $admission->id)->whereNull('deleted_at')->count())->toBe(1)
        ->and(AdmissionDocumentRevision::query()->where('admission_id', $admission->id)->whereNull('deleted_at')->count())->toBe(1)
        ->and(AdmissionDocument::query()->where('admission_id', $admission->id)->firstOrFail()->path)->toBe($originalDoc)
        ->and(AdmissionDocument::query()->where('admission_id', $admission->id)->firstOrFail()->trash_original_path)->toBeNull()
        ->and(Storage::disk('local')->exists($originalDoc))->toBeTrue()
        ->and(Storage::disk('local')->get($originalDoc))->toBe('documento')
        ->and(Storage::disk('local')->exists($originalRev))->toBeTrue()
        ->and(Storage::disk('local')->get($originalRev))->toBe('revision')
        ->and(Storage::disk('local')->exists('admissions/1/E-84512367'))->toBeTrue();
});

test('restore with collision does not overwrite and moves files to admissions/{campus_id}/E-84512367/en_revision', function () {
    $admission = papeleraAdmission();

    $this->actingAs(papeleraActor(Role::SuperAdmin))
        ->post(route('admin.document-directory.trash', ['admission' => $admission->id]))
        ->assertRedirect();

    // While in trash, a file appears at the original destination. | Mientras está en papelera aparece un archivo en el destino original.
    Storage::disk('local')->put('admissions/1/E-84512367/cedula/documento.pdf', 'colision');

    $this->actingAs(papeleraActor(Role::SuperAdmin))
        ->post(route('admin.document-directory.trash.restore', ['admission' => $admission->id]))
        ->assertRedirect();

    // The restored file stays in place. | El archivo restaurado queda en su sitio.
    expect(Storage::disk('local')->get('admissions/1/E-84512367/cedula/documento.pdf'))->toBe('documento');

    // The existing one is not overwritten: it goes to `en_revision`. | El que estaba no se sobrescribe: va a `en_revision`.
    $enRevision = collect(Storage::disk('local')->allFiles('admissions/1/E-84512367/en_revision'));
    expect($enRevision->isNotEmpty())->toBeTrue()
        ->and($enRevision->contains(fn (string $path): bool => str_contains($path, 'en_revision/cedula/documento.pdf')))->toBeTrue();

    $conflict = $enRevision->first(fn (string $path): bool => str_contains($path, 'en_revision/cedula/documento.pdf'));
    expect(Storage::disk('local')->get($conflict))->toBe('colision');
});

test('restoring records without a physical file marks them as missing', function () {
    $admission = papeleraAdmission();

    $this->actingAs(papeleraActor(Role::SuperAdmin))
        ->post(route('admin.document-directory.trash', ['admission' => $admission->id]))
        ->assertRedirect();

    // Deleting the physical file inside trash: nothing to restore. | Borrar el archivo físico dentro de papelera: no hay nada que restaurar.
    $trashed = Admission::withTrashed()->findOrFail($admission->id);
    $disk = Storage::disk('local');
    foreach ($disk->allFiles($trashed->trash_folder) as $path) {
        $disk->delete($path);
    }

    $service = app(DocumentDirectoryService::class);
    $result = $service->restoreFolder(Admission::withTrashed()->findOrFail($admission->id), papeleraActor(Role::SuperAdmin));

    expect($result['missing'])->not->toBeEmpty()
        ->and(Admission::query()->findOrFail($admission->id)->trashed())->toBeFalse()
        ->and(AdmissionDocument::query()->where('admission_id', $admission->id)->count())->toBe(1);
});

test('the countdown advances and the 90-day purge deletes everything', function () {
    Carbon::setTestNow('2026-12-01 10:00:00');

    $admission = papeleraAdmission();

    $this->actingAs(papeleraActor(Role::SuperAdmin))
        ->post(route('admin.document-directory.trash', ['admission' => $admission->id]))
        ->assertRedirect();

    $service = app(DocumentDirectoryService::class);

    // 89 days: still in trash. | 89 días: sigue en papelera.
    Carbon::setTestNow(Carbon::parse('2026-12-01 10:00:00')->addDays(89));
    $entries = $service->trashList(1, true);
    expect($entries[0]['days_in_trash'])->toBe(89)
        ->and($entries[0]['days_remaining'])->toBe(1);

    Artisan::call('documents:purge-papelera');
    expect(Admission::withTrashed()->find($admission->id))->not->toBeNull();

    // 90 days: permanent purge. | 90 días: purga permanente.
    Carbon::setTestNow(Carbon::parse('2026-12-01 10:00:00')->addDays(90));
    $trashFolder = Admission::withTrashed()->findOrFail($admission->id)->trash_folder;

    Artisan::call('documents:purge-papelera');

    expect(Admission::withTrashed()->find($admission->id))->toBeNull()
        ->and(AdmissionDocument::withTrashed()->where('admission_id', $admission->id)->count())->toBe(0)
        ->and(AdmissionDocumentRevision::withTrashed()->where('admission_id', $admission->id)->count())->toBe(0)
        ->and(Storage::disk('local')->exists($trashFolder))->toBeFalse();

    Carbon::setTestNow();
});

test('history records move to trash and restore actions', function () {
    $admission = papeleraAdmission();
    $actor = papeleraActor(Role::SuperAdmin);

    $this->actingAs($actor)->post(route('admin.document-directory.trash', ['admission' => $admission->id]))->assertRedirect();
    $this->actingAs($actor)->post(route('admin.document-directory.trash.restore', ['admission' => $admission->id]))->assertRedirect();

    $history = app(DocumentDirectoryService::class)->trashHistory(100);
    $messages = collect($history)->pluck('message');

    expect($messages->contains('Carpeta documental movida a papelera'))->toBeTrue()
        ->and($messages->contains('Carpeta documental restaurada de la papelera'))->toBeTrue();
});

test('the trash folder for orphans does not contaminate the orphans list', function () {
    Storage::disk('local')->put('admissions/orphans/papelera/x.pdf', 'x');
    Storage::disk('local')->put('admissions/1/papelera/y.pdf', 'y');
    Storage::disk('local')->put('admissions/1/99999999/cedula/huerfano.pdf', 'z');

    $orphans = app(DocumentDirectoryService::class)->orphans(null);

    expect(collect($orphans)->pluck('path')->contains('admissions/1/99999999/cedula/huerfano.pdf'))->toBeTrue()
        ->and(collect($orphans)->pluck('path')->contains('admissions/orphans/papelera/x.pdf'))->toBeFalse()
        ->and(collect($orphans)->pluck('path')->contains('admissions/1/papelera/y.pdf'))->toBeFalse();

    expect(app(DocumentDirectoryService::class)->orphansTrashPath())->toBe('admisiones/sede/orphans/papelera');
});
