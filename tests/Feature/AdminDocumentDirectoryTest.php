<?php

use App\Enums\AdmissionDocumentType;
use App\Enums\Permission;
use App\Enums\Role;
use App\Models\Admission;
use App\Models\AdmissionDocument;
use App\Models\Campus;
use App\Models\Career;
use App\Models\StudentProfile;
use App\Models\User;
use Database\Seeders\Core\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role as SpatieRole;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    Storage::fake('local');
});

/**
 * User with the directory permission on the given nucleus.
 * Usuario con el permiso del directorio en el núcleo indicado.
 */
function directoryActor(Role $role, int $nucleoId = 1): User
{
    $actor = User::factory()->create(['campus_id' => $nucleoId]);
    $actor->assignRole($role->value);

    return $actor;
}

/**
 * File with a physical folder and a registered document.
 * Expediente con una carpeta física y un documento registrado.
 */
function directoryAdmission(string $cedula, int $nucleoId = 1, ?string $type = null): Admission
{
    $admission = Admission::factory()->create([
        'id_number' => $cedula,
        'campus_id' => $nucleoId,
    ]);

    $dir = 'admissions/'.$nucleoId.'/'.preg_replace('/\D+/', '', $cedula);
    $type ??= AdmissionDocumentType::Cedula->value;
    $path = $dir.'/'.$type.'/documento.pdf';

    Storage::disk('local')->put($path, 'contenido de prueba');
    AdmissionDocument::factory()->create([
        'admission_id' => $admission->id,
        'type' => $type,
        'path' => $path,
        'original_name' => 'documento.pdf',
        'mime_type' => 'application/pdf',
        'size' => 100,
    ]);

    return $admission;
}

test('coordinador, decano, admin y superadmin pueden gestionar el directorio', function () {
    foreach ([Role::CoordinadorAcademico, Role::Decano, Role::Admin, Role::SuperAdmin] as $role) {
        expect(SpatieRole::findByName($role->value)->hasPermissionTo(Permission::DocumentsDirectoryManage->value))->toBeTrue();
    }

    expect(SpatieRole::findByName(Role::PersonalAdministrativo->value)->hasPermissionTo(Permission::DocumentsDirectoryManage->value))->toBeFalse();
});

test('el directorio lista expedientes del núcleo del operador', function () {
    $otro = Campus::query()->where('code', 'IPC-01')->firstOrFail();

    directoryAdmission('12345678');
    directoryAdmission('87654321', $otro->id);

    $this->actingAs(directoryActor(Role::CoordinadorAcademico))
        ->get(route('admin.document-directory.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('can_view_all', false)
            ->where('admissions.total', 1));

    $this->actingAs(directoryActor(Role::SuperAdmin))
        ->get(route('admin.document-directory.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('can_view_all', true)
            ->has('campuses')
            ->where('admissions.total', 2));
});

test('personal administrativo no puede entrar al directorio', function () {
    $this->actingAs(directoryActor(Role::PersonalAdministrativo))
        ->get(route('admin.document-directory.index'))
        ->assertForbidden();
});

test('el directorio pagina cincuenta expedientes por página', function () {
    $career = Career::factory()->create();

    Admission::factory()->count(51)->create([
        'campus_id' => 1,
        'career_id' => $career->id,
    ]);

    $this->actingAs(directoryActor(Role::SuperAdmin))
        ->get(route('admin.document-directory.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('admissions.total', 51)
            ->has('admissions.data', 50)
            ->where('admissions.current_page', 1));
});

test('la búsqueda del directorio se aplica a todo el conjunto y respeta el núcleo', function () {
    $otro = Campus::query()->where('code', 'IPC-01')->firstOrFail();

    Admission::factory()->create(['campus_id' => 1, 'first_name' => 'Ana', 'last_name' => 'Pérez']);
    Admission::factory()->create(['campus_id' => $otro->id, 'first_name' => 'Ana', 'last_name' => 'Gómez']);

    $this->actingAs(directoryActor(Role::CoordinadorAcademico, 1))
        ->get(route('admin.document-directory.index', ['search' => 'Ana']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('admissions.total', 1)
            ->where('admissions.data.0.campus_id', 1));

    $this->actingAs(directoryActor(Role::SuperAdmin))
        ->get(route('admin.document-directory.index', ['search' => 'Ana']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('admissions.total', 2));
});

test('el orden del directorio se resuelve en servidor con columnas permitidas', function () {
    $withDocuments = directoryAdmission('12345678');
    directoryAdmission('87654321');

    AdmissionDocument::factory()->create([
        'admission_id' => $withDocuments->id,
        'type' => AdmissionDocumentType::Foto->value,
        'path' => 'admissions/1/12345678/foto/extra.pdf',
    ]);

    $this->actingAs(directoryActor(Role::SuperAdmin))
        ->get(route('admin.document-directory.index', ['sort' => 'documents', 'direction' => 'desc']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.sort', 'documents')
            ->where('filters.direction', 'desc')
            ->where('admissions.data.0.id', $withDocuments->id));

    $this->actingAs(directoryActor(Role::SuperAdmin))
        ->get(route('admin.document-directory.index', ['sort' => 'injected', 'direction' => 'asc']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.sort', 'created_at')
            ->where('filters.direction', 'desc'));
});

test('corregir la cédula renombra la carpeta y reescribe todos los registros', function () {
    $admission = directoryAdmission('12345678');
    $profile = StudentProfile::factory()->create([
        'user_id' => $admission->converted_user_id ?? User::factory(),
        'identity_document' => '12345678',
    ]);

    $this->actingAs(directoryActor(Role::Decano))
        ->post(route('admin.document-directory.correct-national-id', ['admission' => $admission->id]), [
            'id_number' => 'V-87654321',
            'reason' => 'Error de dedo en la carga.',
        ])
        ->assertRedirect();

    $fresh = $admission->fresh();
    $document = $admission->documents()->firstOrFail();

    expect($fresh->id_number)->toBe('V-87654321')
        ->and($profile->fresh()->identity_document)->toBe('V-87654321')
        ->and($document->path)->toContain('87654321')
        ->and(Storage::disk('local')->exists($document->path))->toBeTrue()
        ->and(Storage::disk('local')->exists('admissions/1/12345678/cedula/documento.pdf'))->toBeFalse();

    expect(DB::table('system_logs')->where('message', 'Cédula de expediente corregida')->exists())->toBeTrue();
});

test('cannot corregir una cédula que ya pertenece a otro expediente', function () {
    directoryAdmission('12345678');
    $other = directoryAdmission('87654321');

    $admission = Admission::query()->where('id_number', '12345678')->firstOrFail();

    $this->actingAs(directoryActor(Role::Decano))
        ->post(route('admin.document-directory.correct-national-id', ['admission' => $admission->id]), [
            'id_number' => $other->id_number,
            'reason' => 'Corrección errónea.',
        ])
        ->assertStatus(422);

    expect($admission->fresh()->id_number)->toBe('12345678');
});

test('mover contenido en colisión conserva ambos archivos y deja el registro intacto', function () {
    $source = directoryAdmission('11111111', 1, AdmissionDocumentType::Cedula->value);
    $target = directoryAdmission('22222222', 1, AdmissionDocumentType::NotasCertificadas->value);

    Storage::disk('local')->put('admissions/1/11111111/notas_certificadas/documento.pdf', 'otro');

    $this->actingAs(directoryActor(Role::CoordinadorAcademico))
        ->post(route('admin.document-directory.move'), [
            'source_id' => $source->id,
            'target_id' => $target->id,
            'target_cedula' => $target->id_number,
        ])
        ->assertRedirect();

    $targetDoc = $target->documents()->where('type', AdmissionDocumentType::NotasCertificadas->value)->firstOrFail();

    expect($targetDoc->path)->toBe('admissions/1/22222222/notas_certificadas/documento.pdf')
        ->and(Storage::disk('local')->exists('admissions/1/22222222/notas_certificadas/documento.pdf'))->toBeTrue()
        ->and(collect(Storage::disk('local')->allFiles('admissions/1/22222222/en_revision'))
            ->contains(fn (string $path): bool => str_contains($path, 'en_revision/')))->toBeTrue();
});

test('la vista de huérfanos es solo para superadministrador', function () {
    Storage::disk('local')->put('admissions/1/99999999/cedula/huerfano.pdf', 'sin registro');

    $this->actingAs(directoryActor(Role::Decano))
        ->get(route('admin.document-directory.orphans'))
        ->assertForbidden();

    $this->actingAs(directoryActor(Role::SuperAdmin))
        ->get(route('admin.document-directory.orphans'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->has('files', 1)->where('files.0.name', 'huerfano.pdf'));
});

test('un archivo huérfano puede adjuntarse a un expediente', function () {
    $admission = directoryAdmission('12345678');
    Storage::disk('local')->put('admissions/1/99999999/cedula/huerfano.pdf', 'sin registro');

    $this->actingAs(directoryActor(Role::SuperAdmin))
        ->post(route('admin.document-directory.apply'), [
            'path' => 'admissions/1/99999999/cedula/huerfano.pdf',
            'admission_id' => $admission->id,
            'type' => AdmissionDocumentType::Foto->value,
        ])
        ->assertRedirect();

    expect($admission->documents()->where('type', AdmissionDocumentType::Foto->value)->exists())->toBeTrue()
        ->and(Storage::disk('local')->exists('admissions/1/12345678/foto/huerfano.pdf'))->toBeTrue()
        ->and(Storage::disk('local')->exists('admissions/1/99999999/cedula/huerfano.pdf'))->toBeFalse();
});

test('un coordinador no puede adjuntar archivos de otro núcleo', function () {
    $otro = Campus::query()->where('code', 'IPC-01')->firstOrFail();
    $admission = directoryAdmission('12345678', $otro->id);
    Storage::disk('local')->put('admissions/'.$otro->id.'/99999999/cedula/huerfano.pdf', 'sin registro');

    $this->actingAs(directoryActor(Role::CoordinadorAcademico))
        ->post(route('admin.document-directory.apply'), [
            'path' => 'admissions/'.$otro->id.'/99999999/cedula/huerfano.pdf',
            'admission_id' => $admission->id,
            'type' => AdmissionDocumentType::Cedula->value,
        ])
        ->assertForbidden();
});

test('descartar un archivo lo elimina permanentemente y deja auditoría', function () {
    Storage::disk('local')->put('admissions/1/99999999/cedula/huerfano.pdf', 'sin registro');

    $this->actingAs(directoryActor(Role::SuperAdmin))
        ->post(route('admin.document-directory.discard'), [
            'path' => 'admissions/1/99999999/cedula/huerfano.pdf',
        ])
        ->assertRedirect();

    expect(Storage::disk('local')->exists('admissions/1/99999999/cedula/huerfano.pdf'))->toBeFalse()
        ->and(collect(Storage::disk('local')->allFiles('admissions/papelera'))->count())->toBe(0)
        ->and(DB::table('system_logs')->where('message', 'Documento eliminado permanentemente del directorio')->exists())->toBeTrue();
});

test('la vista previa rechaza rutas que salen del directorio', function () {
    Storage::disk('local')->put('fuera/documento.pdf', 'secreto');

    $this->actingAs(directoryActor(Role::SuperAdmin))
        ->get(route('admin.document-directory.preview', ['path' => '../fuera/documento.pdf']))
        ->assertForbidden();
});

test('discard audita el documento con su expediente y el actor autenticado', function () {
    $actor = directoryActor(Role::SuperAdmin);
    $admission = directoryAdmission('12345678');
    $document = AdmissionDocument::query()->where('admission_id', $admission->id)->firstOrFail();

    $this->actingAs($actor)
        ->post(route('admin.document-directory.discard'), ['path' => $document->path])
        ->assertRedirect();

    expect(Storage::disk('local')->exists($document->path))->toBeFalse();

    $log = DB::table('system_logs')
        ->where('message', 'Documento de admisión/estudiante eliminado de inmediato')
        ->latest('id')
        ->first();

    expect($log)->not->toBeNull();

    $context = json_decode((string) $log->context, true);

    expect($context['actor'])->toBe($actor->name)
        ->and($context['actor_id'])->toBe($actor->id)
        ->and($context['admission_id'])->toBe($admission->id)
        ->and($context['national_id'])->toBe($admission->formattedIdNumber())
        ->and($context['applicant_name'])->toBe($admission->fullName())
        ->and($context['document_type'])->toBe('Cédula de identidad')
        ->and($context['path'])->toBe($document->path)
        ->and($context['disk'])->toBe('local');
});
