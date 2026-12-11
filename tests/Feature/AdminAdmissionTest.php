<?php

use App\Enums\AdmissionDocumentStatus;
use App\Enums\AdmissionDocumentType;
use App\Enums\AdmissionStatus;
use App\Enums\Permission;
use App\Enums\Role;
use App\Mail\AdmissionConverted;
use App\Mail\AdmissionStatusChanged;
use App\Models\AcademicPeriod;
use App\Models\Admission;
use App\Models\CareerOffering;
use App\Models\StudentProfile;
use App\Models\SystemSetting;
use App\Models\User;
use App\Support\AdmissionRecordStorage;
use Database\Seeders\Core\RolePermissionSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

/**
 * Attach the mandatory admission documents to an application.
 * Adjunta los documentos obligatorios de admisión a una solicitud.
 */
function attachCompleteAdmissionDocuments(Admission $admission, string $mode = 'local'): void
{
    foreach (AdmissionDocumentType::cases() as $type) {
        if (! $type->requiredForAdmission()) {
            continue;
        }

        $path = 'admissions/'.$admission->code.'/'.$type->value.'.pdf';

        if (in_array($mode, ['local', 'both'], true)) {
            Storage::disk('local')->put($path, 'contenido');
        }

        if (in_array($mode, ['b2', 'both'], true)) {
            $cloudPath = str_starts_with($path, 'private/') ? $path : 'private/'.$path;
            Storage::disk('b2_documents')->put($cloudPath, 'contenido');
        }

        $admission->documents()->create([
            'type' => $type->value,
            'status' => AdmissionDocumentStatus::Validado->value,
            'original_name' => $type->value.'.pdf',
            'path' => $path,
            'mime_type' => 'application/pdf',
            'size' => 1024,
        ]);
    }
}

/**
 * Create an administrative user with the given role.
 * Crea un usuario administrativo con el rol indicado.
 */
function adminUserWithRole(string $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

/**
 * Build the editable data of an application.
 * Construye los datos editables de una solicitud.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function admissionUpdatePayload(Admission $admission, array $overrides = []): array
{
    return array_merge([
        'first_name' => $admission->first_name,
        'last_name' => $admission->last_name,
        'nationality' => $admission->nationality,
        'id_number' => $admission->id_number,
        'birth_date' => $admission->birth_date->toDateString(),
        'gender' => $admission->gender,
        'marital_status' => $admission->marital_status,
        'email' => $admission->email,
        'phone' => $admission->phone,
        'address' => $admission->address,
        'career_id' => $admission->career_id,
        'modality' => $admission->modality,
        'schedule' => $admission->schedule,
        'shift' => $admission->shift,
        'high_school' => $admission->high_school,
        'high_school_year' => $admission->high_school_year,
        'high_school_average' => $admission->high_school_average,
    ], $overrides);
}

test('guests are redirected to the admin login', function () {
    $this->get(route('admin.admissions.index'))
        ->assertRedirect(route('admin.login'));
});

test('students cannot access the admissions inbox', function () {
    $student = adminUserWithRole(Role::Estudiante->value);

    $this->actingAs($student)
        ->get(route('admin.admissions.index'))
        ->assertRedirect(route('dashboard'));
});

test('administrative staff do not have admissions permission', function () {
    $staff = adminUserWithRole(Role::PersonalAdministrativo->value);

    $this->actingAs($staff)
        ->get(route('admin.admissions.index'))
        ->assertForbidden();
});

test('el coordinador académico can view admisiones pero no gestionarlas con permisos de solo lectura', function () {
    $coordinator = adminUserWithRole(Role::CoordinadorAcademico->value);
    $coordinator->givePermissionTo(Permission::AdmissionsView->value);

    $this->actingAs($coordinator)
        ->get(route('admin.admissions.index'))
        ->assertOk();

    $admission = Admission::factory()->create();

    $this->get(route('admin.admissions.show', ['admission' => $admission->code]))
        ->assertOk();

    $this->patch(route('admin.admissions.status', ['admission' => $admission->code]), [
        'status' => AdmissionStatus::EnRevision->value,
    ])->assertForbidden();
});

test('the dean can view admissions and update their status', function () {
    Mail::fake();

    $dean = adminUserWithRole(Role::Decano->value);
    $admission = Admission::factory()->create();

    expect($dean->can(Permission::AdmissionsReview->value))->toBeTrue()
        ->and($dean->can(Permission::AdmissionsManage->value))->toBeFalse();

    $this->actingAs($dean)
        ->get(route('admin.admissions.index'))
        ->assertOk();

    $this->get(route('admin.admissions.show', ['admission' => $admission->code]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('can_update_status', true)
            ->has('transitions', 4)
        );

    $this->patch(route('admin.admissions.status', ['admission' => $admission->code]), [
        'status' => AdmissionStatus::EnRevision->value,
    ])->assertSessionHasNoErrors();

    $admission->refresh();

    expect($admission->status)->toBe(AdmissionStatus::EnRevision->value)
        ->and($admission->reviewed_by)->toBe($dean->id)
        ->and($admission->statusHistories()->count())->toBe(1);

    Mail::assertQueued(AdmissionStatusChanged::class);
});

test('the administrator has permissions to edit and delete applications', function () {
    $admin = adminUserWithRole(Role::Admin->value);
    $admission = Admission::factory()->create();

    expect($admin->can(Permission::AdmissionsEdit->value))->toBeTrue()
        ->and($admin->can(Permission::AdmissionsDelete->value))->toBeTrue();

    $this->actingAs($admin)
        ->get(route('admin.admissions.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('admissions.data.0.can_edit', true)
            ->where('admissions.data.0.can_delete', true)
        );

    $this->get(route('admin.admissions.edit', ['admission' => $admission->code]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/admissions/edit')
            ->where('update_url', route('admin.admissions.update', ['admission' => $admission->code]))
            ->where('show_url', route('admin.admissions.show', ['admission' => $admission->code]))
        );
});

test('the dean can view applications but cannot edit or delete them', function () {
    $dean = adminUserWithRole(Role::Decano->value);
    $admission = Admission::factory()->create();

    expect($dean->can(Permission::AdmissionsEdit->value))->toBeFalse()
        ->and($dean->can(Permission::AdmissionsDelete->value))->toBeFalse();

    $this->actingAs($dean)
        ->get(route('admin.admissions.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('admissions.data.0.can_edit', false)
            ->where('admissions.data.0.can_delete', false)
        );

    $this->get(route('admin.admissions.edit', ['admission' => $admission->code]))
        ->assertForbidden();

    $this->put(route('admin.admissions.update', ['admission' => $admission->code]), [])
        ->assertForbidden();

    $this->delete(route('admin.admissions.destroy', ['admission' => $admission->code]))
        ->assertForbidden();

    $this->assertDatabaseHas('admissions', ['id' => $admission->id]);
});

test('the administrator edits data without changing status or documents', function () {
    Storage::fake('local');

    $admin = adminUserWithRole(Role::Admin->value);
    $admission = Admission::factory()->create([
        'status' => AdmissionStatus::EnRevision->value,
    ]);
    $path = 'admissions/'.$admission->id_number.'/titulo_bachiller/document.pdf';
    Storage::disk('local')->put($path, "%PDF-1.4\n%%EOF");

    $document = $admission->documents()->create([
        'type' => AdmissionDocumentType::TituloBachiller->value,
        'status' => AdmissionDocumentStatus::Pendiente->value,
        'original_name' => 'titulo.pdf',
        'path' => $path,
        'mime_type' => 'application/pdf',
        'size' => 14,
    ]);
    $admission->statusHistories()->create([
        'from_status' => AdmissionStatus::Recibida->value,
        'to_status' => AdmissionStatus::EnRevision->value,
        'note' => 'Expediente en revisión.',
        'changed_by' => $admin->id,
    ]);

    $this->actingAs($admin)
        ->put(route('admin.admissions.update', ['admission' => $admission->code]), admissionUpdatePayload($admission, [
            'first_name' => '  maria   elena ',
            'high_school' => '  Unidad   Educativa Central ',
            'marital_status' => 'casado',
        ]))
        ->assertRedirect(route('admin.admissions.show', ['admission' => $admission->code]))
        ->assertSessionHasNoErrors();

    expect($admission->fresh()->first_name)->toBe('Maria Elena')
        ->and($admission->fresh()->high_school)->toBe('Unidad Educativa Central')
        ->and($admission->fresh()->marital_status)->toBe('casado')
        ->and($admission->fresh()->status)->toBe(AdmissionStatus::EnRevision->value)
        ->and($admission->statusHistories()->count())->toBe(1)
        ->and($document->fresh()->status)->toBe(AdmissionDocumentStatus::Pendiente->value)
        ->and(Storage::disk('local')->exists($path))->toBeTrue();
});

test('cannot cambiar la cédula mientras haya documentos asociados', function () {
    $admin = adminUserWithRole(Role::Admin->value);
    $admission = Admission::factory()->create();
    $admission->documents()->create([
        'type' => AdmissionDocumentType::TituloBachiller->value,
        'status' => AdmissionDocumentStatus::Pendiente->value,
        'original_name' => 'titulo.pdf',
        'path' => 'admissions/'.$admission->id_number.'/titulo.pdf',
        'mime_type' => 'application/pdf',
        'size' => 14,
    ]);

    $this->actingAs($admin)
        ->put(route('admin.admissions.update', ['admission' => $admission->code]), admissionUpdatePayload($admission, [
            'id_number' => '98765432',
        ]))
        ->assertSessionHasErrors([
            'id_number' => 'No puedes cambiar la cédula mientras la solicitud tenga documentos cargados.',
        ]);

    expect($admission->fresh()->id_number)->not->toBe('98765432');
});

test('cannot actualizar una solicitud con una oferta académica no disponible', function () {
    $admin = adminUserWithRole(Role::Admin->value);
    $admission = Admission::factory()->create([
        'modality' => 'presencial',
        'schedule' => 'lunes_viernes',
        'shift' => 'diurno',
    ]);

    $this->actingAs($admin)
        ->put(route('admin.admissions.update', ['admission' => $admission->code]), admissionUpdatePayload($admission, [
            'shift' => 'nocturno',
        ]))
        ->assertSessionHasErrors([
            'shift' => 'La combinación de carrera, modalidad, horario y turno no está disponible.',
        ]);

    expect($admission->fresh()->shift)->toBe('diurno');
});

test('the administrator can cambiar la oferta a otra combinación activa', function () {
    $admin = adminUserWithRole(Role::Admin->value);
    $admission = Admission::factory()->create([
        'modality' => 'presencial',
        'schedule' => 'lunes_viernes',
        'shift' => 'diurno',
    ]);
    CareerOffering::query()->updateOrCreate([
        'career_id' => $admission->career_id,
        'modality' => 'presencial',
        'schedule' => 'sabatino',
        'shift' => 'nocturno',
    ], [
        'is_active' => true,
    ]);

    $this->actingAs($admin)
        ->put(route('admin.admissions.update', ['admission' => $admission->code]), admissionUpdatePayload($admission, [
            'schedule' => 'sabatino',
            'shift' => 'nocturno',
        ]))
        ->assertSessionHasNoErrors();

    expect($admission->fresh()->schedule)->toBe('sabatino')
        ->and($admission->fresh()->shift)->toBe('nocturno');
});

test('the administrator deletes an application and its private documents and history', function () {
    Storage::fake('local');

    $admin = adminUserWithRole(Role::Admin->value);
    $admission = Admission::factory()->create();
    $path = 'admissions/'.$admission->id_number.'/titulo_bachiller/document.pdf';
    Storage::disk('local')->put($path, "%PDF-1.4\n%%EOF");
    $document = $admission->documents()->create([
        'type' => AdmissionDocumentType::TituloBachiller->value,
        'status' => AdmissionDocumentStatus::Pendiente->value,
        'original_name' => 'titulo.pdf',
        'path' => $path,
        'mime_type' => 'application/pdf',
        'size' => 14,
    ]);
    $history = $admission->statusHistories()->create([
        'from_status' => AdmissionStatus::Recibida->value,
        'to_status' => AdmissionStatus::EnRevision->value,
        'note' => 'Expediente en revisión.',
        'changed_by' => $admin->id,
    ]);

    $this->actingAs($admin)
        ->delete(route('admin.admissions.destroy', ['admission' => $admission->code]))
        ->assertRedirect(route('admin.admissions.index'))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseMissing('admissions', ['id' => $admission->id]);
    $this->assertDatabaseMissing('admission_documents', ['id' => $document->id]);
    $this->assertDatabaseMissing('admission_status_histories', ['id' => $history->id]);
    expect(Storage::disk('local')->exists($path))->toBeFalse();
});

test('converted applications cannot be edited or deleted', function () {
    $admin = adminUserWithRole(Role::Admin->value);
    $student = User::factory()->create();
    $admission = Admission::factory()->create([
        'converted_user_id' => $student->id,
        'status' => AdmissionStatus::Convertida->value,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.admissions.edit', ['admission' => $admission->code]))
        ->assertForbidden();

    $this->put(route('admin.admissions.update', ['admission' => $admission->code]), admissionUpdatePayload($admission))
        ->assertForbidden();

    $this->delete(route('admin.admissions.destroy', ['admission' => $admission->code]))
        ->assertForbidden();

    $this->assertDatabaseHas('admissions', ['id' => $admission->id]);
});

test('the administrator and dean see the full student profile and document folder', function () {
    $admin = adminUserWithRole(Role::Admin->value);
    $dean = adminUserWithRole(Role::Decano->value);
    $student = User::factory()->create(['name' => 'Ana Estudiante']);
    $profile = StudentProfile::factory()->for($student)->create([
        'student_code' => 'EST-2027-301',
    ]);
    $admission = Admission::factory()->create([
        'id_number' => '12345678',
        'converted_user_id' => $student->id,
    ]);
    $document = $admission->documents()->create([
        'type' => AdmissionDocumentType::TituloBachiller->value,
        'status' => AdmissionDocumentStatus::Validado->value,
        'original_name' => 'titulo.pdf',
        'path' => 'admissions/12345678/titulo_bachiller/document.pdf',
        'mime_type' => 'application/pdf',
        'size' => 1024,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.students.show', ['student' => $profile->student_code]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/students/show')
            ->where('student.name', 'Ana Estudiante')
            ->where('private.student_code', 'EST-2027-301')
            ->where('can_view_private', true)
            ->where('can_manage', true)
            ->where('can_view_documents', true)
            ->where('document_folder', 'V-12345678')
            ->has('documents', 1)
            ->where('documents.0.original_name', 'titulo.pdf')
            ->where('documents.0.download_url', route('admin.admissions.documents.download', [
                'admission' => $admission->code,
                'document' => $document->id,
            ]))
        );

    $this->actingAs($dean)
        ->get(route('admin.students.show', ['student' => $profile->student_code]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/students/show')
            ->where('private.student_code', 'EST-2027-301')
            ->where('can_view_private', true)
            ->where('can_manage', false)
            ->where('can_view_documents', true)
        );
});

test('la fotografía del estudiante se sirve a los roles con permiso de estudiantes', function () {
    Storage::fake((string) config('admissions.documents.disk'));

    $admin = adminUserWithRole(Role::Admin->value);
    $staff = adminUserWithRole(Role::PersonalAdministrativo->value);
    $student = User::factory()->create();
    $profile = StudentProfile::factory()->for($student)->create([
        'student_code' => 'EST-2027-401',
    ]);
    $admission = Admission::factory()->create([
        'id_number' => '12345678',
        'converted_user_id' => $student->id,
    ]);

    $path = 'admissions/12345678/foto/foto.png';

    Storage::disk((string) config('admissions.documents.disk'))->put(
        $path,
        base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8DwHwAFAAH/q842iQAAAABJRU5ErkJggg=='),
    );

    $admission->documents()->create([
        'type' => AdmissionDocumentType::Foto->value,
        'status' => AdmissionDocumentStatus::Validado->value,
        'original_name' => 'foto.png',
        'path' => $path,
        'mime_type' => 'image/png',
        'size' => 1200,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.students.photo', ['student' => $profile->student_code]))
        ->assertOk()
        ->assertHeader('content-type', 'image/png');

    $this->actingAs($staff)
        ->get(route('admin.students.photo', ['student' => $profile->student_code]))
        ->assertForbidden();
});

test('un rol con permiso de estudiantes pero sin permiso privado solo ve la información pública', function () {
    $staff = adminUserWithRole(Role::PersonalAdministrativo->value);
    $staff->givePermissionTo(Permission::StudentsView->value);
    $student = User::factory()->create(['name' => 'Ana Estudiante', 'email' => 'privado@example.com']);
    $profile = StudentProfile::factory()->for($student)->create();

    $this->actingAs($staff)
        ->get(route('admin.students.show', ['student' => $profile->student_code]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/students/show')
            ->where('student.name', 'Ana Estudiante')
            ->where('can_view_private', false)
            ->where('private', null)
            ->where('can_view_documents', false)
            ->where('documents', [])
            ->where('edit_url', null)
            ->where('delete_url', null)
            ->missing('private.email')
        );
});

test('the administrator views and manages students from the list', function () {
    $admin = adminUserWithRole(Role::Admin->value);
    $student = User::factory()->create(['name' => 'Ana Estudiante']);
    $profile = StudentProfile::factory()->for($student)->create([
        'student_code' => 'EST-2027-301',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.module', ['module' => 'students']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('rows.0.cells.student', 'Ana Estudiante')
            ->where('rows.0.url', null)
            ->where('rows.0.actions.view_url', route('admin.students.show', ['student' => $profile->student_code]))
            ->where('rows.0.actions.edit_url', route('admin.students.edit', ['student' => $profile->student_code]))
            ->where('rows.0.actions.delete_url', route('admin.students.destroy', ['student' => $profile->student_code]))
        );

    $this->get(route('admin.students.edit', ['student' => $profile->student_code]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/students/edit')
            ->where('student.student_code', $profile->student_code)
        );
});

test('el decano consulta el listado estudiantil y el perfil sin acciones de gestión', function () {
    $dean = adminUserWithRole(Role::Decano->value);
    $student = User::factory()->create();
    $profile = StudentProfile::factory()->for($student)->create();

    $this->actingAs($dean)
        ->get(route('admin.module', ['module' => 'students']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('rows.0.url', null)
            ->where('rows.0.actions.view_url', route('admin.students.show', ['student' => $profile->student_code]))
            ->missing('rows.0.actions.edit_url')
            ->missing('rows.0.actions.delete_url')
        );

    $this->get(route('admin.students.show', ['student' => $profile->student_code]))
        ->assertOk();

    $this->get(route('admin.students.edit', ['student' => $profile->student_code]))
        ->assertForbidden();

    $this->put(route('admin.students.update', ['student' => $profile->student_code]), [])
        ->assertForbidden();

    $this->delete(route('admin.students.destroy', ['student' => $profile->student_code]))
        ->assertForbidden();

    $this->assertDatabaseHas('users', ['id' => $student->id]);
});

test('the administrator can edit student data without duplicating their email', function () {
    $admin = adminUserWithRole(Role::Admin->value);
    $student = User::factory()->create([
        'name' => 'Ana Estudiante',
        'email' => 'ana@example.com',
    ]);
    $profile = StudentProfile::factory()->for($student)->create([
        'student_code' => 'EST-2027-302',
        'phone' => '04141234567',
        'address' => 'Caracas',
    ]);
    User::factory()->create(['email' => 'otro@example.com']);

    $this->actingAs($admin)
        ->put(route('admin.students.update', ['student' => $profile->student_code]), [
            'name' => 'Ana María Estudiante',
            'email' => 'ana@example.com',
            'student_code' => 'EST-2027-302',
            'identity_document' => ' v-18.534.451 ',
            'career_id' => $profile->career_id,
            'cohort' => '2025 - ii',
            'current_period' => 3,
            'status' => 'is_active',
            'phone' => '04149876543',
            'personal_email' => null,
            'address' => 'Valencia',
            'birth_date' => null,
            'birth_place' => null,
            'emergency_contact' => null,
            'shift' => null,
            'advisor' => null,
            'admission_year' => 2027,
            'graduation_year' => null,
        ])
        ->assertRedirect(route('admin.students.show', ['student' => $profile->student_code]))
        ->assertSessionHasNoErrors();

    expect($student->fresh()->name)->toBe('Ana María Estudiante')
        ->and($profile->fresh()->identity_document)->toBe('V-18.534.451')
        ->and($profile->fresh()->cohort)->toBe('2025-II')
        ->and($profile->fresh()->current_period)->toBe(3)
        ->and($profile->fresh()->address)->toBe('Valencia');

    $this->put(route('admin.students.update', ['student' => $profile->student_code]), [
        'name' => 'Ana María Estudiante',
        'email' => 'otro@example.com',
        'student_code' => 'EST-2027-302',
        'career_id' => $profile->career_id,
        'current_period' => 3,
        'status' => 'is_active',
    ])->assertSessionHasErrors('email');
});

test('el administrador elimina permanentemente la cuenta y conserva la solicitud histórica', function () {
    $admin = adminUserWithRole(Role::Admin->value);
    $student = User::factory()->create();
    $profile = StudentProfile::factory()->for($student)->create();
    $admission = Admission::factory()->create([
        'converted_user_id' => $student->id,
        'status' => AdmissionStatus::Convertida->value,
    ]);

    $this->actingAs($admin)
        ->delete(route('admin.students.destroy', ['student' => $profile->student_code]))
        ->assertRedirect(route('admin.module', ['module' => 'students']))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseMissing('users', ['id' => $student->id]);
    $this->assertDatabaseMissing('student_profiles', ['id' => $profile->id]);
    $this->assertDatabaseHas('admissions', [
        'id' => $admission->id,
        'status' => AdmissionStatus::Convertida->value,
        'converted_user_id' => null,
    ]);
});

test('the administrator cannot delete their own account', function () {
    $admin = adminUserWithRole(Role::Admin->value);
    $profile = StudentProfile::factory()->for($admin)->create();

    $this->actingAs($admin)
        ->delete(route('admin.students.destroy', ['student' => $profile->student_code]))
        ->assertForbidden();

    $this->assertDatabaseHas('users', ['id' => $admin->id]);
});

test('the administrator can filtrar solicitudes por estado y búsqueda', function () {
    $admin = adminUserWithRole(Role::Admin->value);

    Admission::factory()->create([
        'code' => 'ASP-2027-000101',
        'first_name' => 'María',
        'status' => AdmissionStatus::Aprobada->value,
    ]);

    Admission::factory()->create([
        'code' => 'ASP-2027-000102',
        'first_name' => 'José',
        'status' => AdmissionStatus::Recibida->value,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.admissions.index', [
            'status' => AdmissionStatus::Aprobada->value,
            'search' => 'María',
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('admissions.data', 1)
            ->where('admissions.data.0.code', 'ASP-2027-000101')
            ->where('filters.status', AdmissionStatus::Aprobada->value)
            ->where('filters.search', 'María')
        );
});

test('converted applications no longer appear in the admissions inbox', function () {
    $admin = adminUserWithRole(Role::Admin->value);
    $student = User::factory()->create();
    Admission::factory()->create(['code' => 'ASP-2027-000120']);
    Admission::factory()->create([
        'code' => 'ASP-2027-000121',
        'status' => AdmissionStatus::Convertida->value,
        'converted_user_id' => $student->id,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.admissions.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('admissions.data', 1)
            ->where('admissions.total', 1)
            ->where('stats.0.value', '1')
            ->has('statuses', 5)
        );

    $this->get(route('admin.admissions.index', ['status' => AdmissionStatus::Convertida->value]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('admissions.data', 0)
            ->where('admissions.total', 0)
        );
});

test('the converted record links to the student profile and does not expose that link to the dean', function () {
    $admin = adminUserWithRole(Role::Admin->value);
    $dean = adminUserWithRole(Role::Decano->value);
    $student = User::factory()->create();
    $profile = StudentProfile::factory()->for($student)->create();
    $admission = Admission::factory()->create([
        'converted_user_id' => $student->id,
        'status' => AdmissionStatus::Convertida->value,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.admissions.show', ['admission' => $admission->code]))
        ->assertRedirect(route('admin.students.show', ['student' => $profile->student_code]));

    $this->actingAs($dean)
        ->get(route('admin.admissions.show', ['admission' => $admission->code]))
        ->assertForbidden();
});

test('the administrator can change the status and notify the applicant', function () {
    Mail::fake();

    $admin = adminUserWithRole(Role::Admin->value);
    $admission = Admission::factory()->create();

    $this->actingAs($admin)
        ->patch(route('admin.admissions.status', [
            'admission' => $admission->code,
        ]), [
            'status' => AdmissionStatus::EnRevision->value,
            'note' => 'Tu expediente está siendo evaluado.',
        ])
        ->assertSessionHasNoErrors();

    $admission->refresh();

    expect($admission->status)->toBe(AdmissionStatus::EnRevision->value)
        ->and($admission->reviewed_by)->toBe($admin->id)
        ->and($admission->reviewed_at)->not->toBeNull()
        ->and($admission->statusHistories()->count())->toBe(1);

    Mail::assertQueued(AdmissionStatusChanged::class);
});

test('an application cannot be approved with pending documents', function () {
    Mail::fake();

    $admin = adminUserWithRole(Role::Admin->value);
    $admission = Admission::factory()->create();

    $this->actingAs($admin)
        ->patch(route('admin.admissions.status', [
            'admission' => $admission->code,
        ]), [
            'status' => AdmissionStatus::Aprobada->value,
        ])
        ->assertSessionHasErrors('status');

    expect($admission->fresh()->status)->toBe(AdmissionStatus::Recibida->value);
});

test('an application can be approved with a complete record', function () {
    Mail::fake();
    Storage::fake('local');

    $admin = adminUserWithRole(Role::Admin->value);
    $admission = Admission::factory()->create();
    attachCompleteAdmissionDocuments($admission);

    $this->actingAs($admin)
        ->patch(route('admin.admissions.status', [
            'admission' => $admission->code,
        ]), [
            'status' => AdmissionStatus::Aprobada->value,
            'note' => 'Expediente verificado.',
        ])
        ->assertSessionHasNoErrors();

    expect($admission->fresh()->status)->toBe(AdmissionStatus::Aprobada->value);
});

test('the administrator can validate or reject a document', function () {
    $admin = adminUserWithRole(Role::Admin->value);
    $admission = Admission::factory()->create();

    $document = $admission->documents()->create([
        'type' => AdmissionDocumentType::Cedula->value,
        'status' => AdmissionDocumentStatus::Pendiente->value,
        'original_name' => 'cedula.pdf',
        'path' => 'admissions/'.$admission->code.'/cedula.pdf',
        'mime_type' => 'application/pdf',
        'size' => 1024,
    ]);

    $this->actingAs($admin)
        ->patch(route('admin.admissions.documents.review', [
            'admission' => $admission->code,
            'document' => $document->id,
        ]), [
            'status' => AdmissionDocumentStatus::Rechazado->value,
            'notes' => 'La cédula está vencida.',
        ])
        ->assertSessionHasNoErrors();

    $document->refresh();

    expect($document->status)->toBe(AdmissionDocumentStatus::Rechazado->value)
        ->and($document->notes)->toBe('La cédula está vencida.')
        ->and($document->reviewed_by)->toBe($admin->id);

    $this->assertDatabaseHas('admission_status_histories', [
        'admission_id' => $admission->id,
        'from_status' => AdmissionStatus::Recibida->value,
        'to_status' => AdmissionStatus::Recibida->value,
        'note' => 'Se ha rechazado tu Cédula de identidad. Debes cargarlo nuevamente. Motivo: La cédula está vencida.',
        'changed_by' => $admin->id,
    ]);

    $this->get($admission->trackingUrl())
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('admission.history.0.title', 'Se ha rechazado tu Cédula de identidad. Debes cargarlo nuevamente. Motivo: La cédula está vencida.')
            ->where('admission.history.0.changed_by', $admin->name)
        );
});

test('the administrator records history when validating a document', function () {
    $admin = adminUserWithRole(Role::Admin->value);
    $admission = Admission::factory()->create();

    $document = $admission->documents()->create([
        'type' => AdmissionDocumentType::Cedula->value,
        'status' => AdmissionDocumentStatus::Pendiente->value,
        'original_name' => 'cedula.pdf',
        'path' => 'admissions/'.$admission->code.'/cedula.pdf',
        'mime_type' => 'application/pdf',
        'size' => 1024,
    ]);

    $this->actingAs($admin)
        ->patch(route('admin.admissions.documents.review', [
            'admission' => $admission->code,
            'document' => $document->id,
        ]), [
            'status' => AdmissionDocumentStatus::Validado->value,
        ])
        ->assertSessionHasNoErrors();

    expect($document->fresh()->status)->toBe(AdmissionDocumentStatus::Validado->value);

    $this->assertDatabaseHas('admission_status_histories', [
        'admission_id' => $admission->id,
        'from_status' => AdmissionStatus::Recibida->value,
        'to_status' => AdmissionStatus::Recibida->value,
        'note' => 'Se ha validado tu Cédula de identidad.',
        'changed_by' => $admin->id,
    ]);
});

test('the administrator can download a document from the record', function () {
    Storage::fake('local');

    $admin = adminUserWithRole(Role::Admin->value);
    $admission = Admission::factory()->create();
    $path = 'admissions/'.$admission->code.'/notas.pdf';

    Storage::disk('local')->put($path, 'contenido');

    $document = $admission->documents()->create([
        'type' => AdmissionDocumentType::NotasCertificadas->value,
        'status' => AdmissionDocumentStatus::Validado->value,
        'original_name' => 'notas.pdf',
        'path' => $path,
        'mime_type' => 'application/pdf',
        'size' => 9,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.admissions.documents.download', [
            'admission' => $admission->code,
            'document' => $document->id,
        ]))
        ->assertOk()
        ->assertDownload('notas.pdf');
});

test('the administrator can abrir un documento en una pestaña nueva', function () {
    Storage::fake('local');

    $admin = adminUserWithRole(Role::Admin->value);
    $admission = Admission::factory()->create();
    $path = 'admissions/'.$admission->code.'/notas.pdf';

    Storage::disk('local')->put($path, "%PDF-1.4\n%%EOF");

    $document = $admission->documents()->create([
        'type' => AdmissionDocumentType::NotasCertificadas->value,
        'status' => AdmissionDocumentStatus::Validado->value,
        'original_name' => 'notas.pdf',
        'path' => $path,
        'mime_type' => 'application/pdf',
        'size' => 14,
    ]);

    $response = $this->actingAs($admin)
        ->get(route('admin.admissions.documents.preview', [
            'admission' => $admission->code,
            'document' => $document->id,
        ]))
        ->assertOk();

    expect($response->headers->get('content-type'))->toContain('application/pdf')
        ->and($response->headers->get('content-disposition'))->toStartWith('inline');
});

test('a document from another application cannot be previewed', function () {
    Storage::fake('local');

    $admin = adminUserWithRole(Role::Admin->value);
    $admission = Admission::factory()->create();
    $other = Admission::factory()->create();
    $path = 'admissions/'.$other->code.'/notas.pdf';

    Storage::disk('local')->put($path, "%PDF-1.4\n%%EOF");

    $document = $other->documents()->create([
        'type' => AdmissionDocumentType::NotasCertificadas->value,
        'status' => AdmissionDocumentStatus::Validado->value,
        'original_name' => 'notas.pdf',
        'path' => $path,
        'mime_type' => 'application/pdf',
        'size' => 14,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.admissions.documents.preview', [
            'admission' => $admission->code,
            'document' => $document->id,
        ]))
        ->assertNotFound();
});

test('an approved applicant becomes a student with their profile', function () {
    Mail::fake();
    Storage::fake('local');

    $admin = adminUserWithRole(Role::Admin->value);
    $admission = Admission::factory()->approved()->create();
    attachCompleteAdmissionDocuments($admission);

    $this->actingAs($admin)
        ->post(route('admin.admissions.convert', [
            'admission' => $admission->code,
        ]))
        ->assertSessionHasNoErrors();

    $user = User::query()->where('email', $admission->email)->firstOrFail();

    expect($user->hasRole(Role::Estudiante->value))->toBeTrue()
        ->and($user->studentProfile)->not->toBeNull()
        ->and($user->studentProfile->student_code)->toBe('EST-2027-001')
        ->and($user->studentProfile->career_id)->toBe($admission->career_id)
        ->and($user->studentProfile->admission_year)->toBe(2027)
        ->and(Hash::check($admission->id_number, $user->password))->toBeFalse()
        ->and($user->needsPasswordChange())->toBeTrue();

    expect(Storage::disk('local')->directoryExists(AdmissionRecordStorage::studentExpedienteDirectory($admission->fresh())))
        ->toBeTrue();

    $admission->refresh();

    expect($admission->status)->toBe(AdmissionStatus::Convertida->value)
        ->and($admission->converted_user_id)->toBe($user->id)
        ->and($admission->converted_at)->not->toBeNull();

    Mail::assertQueued(AdmissionConverted::class, static fn (AdmissionConverted $mail): bool => $mail->password !== null
        && Hash::check($mail->password, $user->password));
});

test('la contraseña inicial se revela una sola vez al administrador', function () {
    Mail::fake();
    Storage::fake('local');

    $admin = adminUserWithRole(Role::Admin->value);
    $admission = Admission::factory()->approved()->create();
    attachCompleteAdmissionDocuments($admission);

    $response = $this->actingAs($admin)
        ->post(route('admin.admissions.convert', ['admission' => $admission->code]));

    $token = $response->getSession()->get('initial_password_token');
    expect($token)->toBeString();

    $first = $this->actingAs($admin)->get(route('admin.admissions.credentials', [
        'admission' => $admission->code,
        'token' => $token,
    ]))->assertOk()->json();

    $user = User::query()->where('email', $admission->email)->firstOrFail();

    expect($first['email'])->toBe($user->email)
        ->and(Hash::check($first['password'], $user->password))->toBeTrue();

    $this->actingAs($admin)->get(route('admin.admissions.credentials', [
        'admission' => $admission->code,
        'token' => $token,
    ]))->assertNotFound();
});

test('the administrator can generar una nueva contraseña temporal', function () {
    Mail::fake();
    Storage::fake('local');

    $admin = adminUserWithRole(Role::Admin->value);
    $admission = Admission::factory()->approved()->create();
    attachCompleteAdmissionDocuments($admission);

    $this->actingAs($admin)
        ->post(route('admin.admissions.convert', ['admission' => $admission->code]));

    $response = $this->actingAs($admin)
        ->post(route('admin.admissions.regenerate-password', ['admission' => $admission->code]));

    expect($response->getSession()->get('initial_password_token'))->toBeString();
    Mail::assertQueuedTimes(AdmissionConverted::class, 2);
});

test('la conversión asigna al estudiante la cohorte del período académico activo', function () {
    Mail::fake();
    Storage::fake('local');

    $admin = adminUserWithRole(Role::Admin->value);
    AcademicPeriod::factory()->create(['name' => '2026-II', 'is_active' => true]);
    $admission = Admission::factory()->approved()->create();
    attachCompleteAdmissionDocuments($admission);

    $this->actingAs($admin)
        ->post(route('admin.admissions.convert', [
            'admission' => $admission->code,
        ]))
        ->assertSessionHasNoErrors();

    $user = User::query()->where('email', $admission->email)->firstOrFail();

    expect($user->studentProfile->cohort)->toBe('2026-II');
});

test('only approved applications can be converted into students', function () {
    $admin = adminUserWithRole(Role::Admin->value);
    $admission = Admission::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.admissions.convert', [
            'admission' => $admission->code,
        ]))
        ->assertStatus(422);

    expect(User::query()->where('email', $admission->email)->exists())->toBeFalse();
});

test('approval and conversion respect the documents storage mode selector (local, b2, both)', function (string $mode) {
    Mail::fake();
    Storage::fake('local');
    Storage::fake('b2_documents');

    SystemSetting::set('documents_storage_mode', $mode, 'storage');
    SystemSetting::set('documents_storage_mode_explicit', 'true', 'storage');

    $admin = adminUserWithRole(Role::Admin->value);
    $admission = Admission::factory()->create([
        'status' => AdmissionStatus::EnRevision->value,
    ]);
    attachCompleteAdmissionDocuments($admission, $mode);

    $this->actingAs($admin)
        ->patch(route('admin.admissions.status', ['admission' => $admission->code]), [
            'status' => AdmissionStatus::Aprobada->value,
            'note' => 'Aprobado para prueba de almacenamiento.',
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($admin)
        ->post(route('admin.admissions.convert', ['admission' => $admission->code]))
        ->assertSessionHasNoErrors();

    $admission->refresh();
    $studentExpediente = AdmissionRecordStorage::studentExpedienteDirectory($admission);
    $studentConstancias = AdmissionRecordStorage::studentConstanciasDirectory($admission);
    $cedulaFile = AdmissionRecordStorage::studentFileName($admission, AdmissionDocumentType::Cedula->value, 'pdf');
    $certificateFile = AdmissionRecordStorage::studentFileName($admission, AdmissionDocumentType::ConstanciaAdmision->value, 'pdf');

    if ($mode === 'local') {
        expect(Storage::disk('local')->exists($studentExpediente.'/'.$cedulaFile))->toBeTrue()
            ->and(Storage::disk('local')->exists($studentConstancias.'/'.$certificateFile))->toBeTrue()
            ->and(Storage::disk('b2_documents')->allFiles())->toBeEmpty();
    }

    if ($mode === 'b2') {
        $cloudExpediente = str_starts_with($studentExpediente, 'private/') ? $studentExpediente : 'private/'.$studentExpediente;
        $cloudConstancias = str_starts_with($studentConstancias, 'private/') ? $studentConstancias : 'private/'.$studentConstancias;

        expect(Storage::disk('b2_documents')->exists($cloudExpediente.'/'.$cedulaFile))->toBeTrue()
            ->and(Storage::disk('b2_documents')->exists($cloudConstancias.'/'.$certificateFile))->toBeTrue()
            ->and(Storage::disk('local')->allFiles())->toBeEmpty();
    }

    if ($mode === 'both') {
        $localExpediente = preg_replace('#^private/#', '', $studentExpediente);
        $localConstancias = preg_replace('#^private/#', '', $studentConstancias);
        $cloudExpediente = str_starts_with($studentExpediente, 'private/') ? $studentExpediente : 'private/'.$studentExpediente;
        $cloudConstancias = str_starts_with($studentConstancias, 'private/') ? $studentConstancias : 'private/'.$studentConstancias;

        expect(Storage::disk('local')->exists($localExpediente.'/'.$cedulaFile))->toBeTrue()
            ->and(Storage::disk('local')->exists($localConstancias.'/'.$certificateFile))->toBeTrue()
            ->and(Storage::disk('b2_documents')->exists($cloudExpediente.'/'.$cedulaFile))->toBeTrue()
            ->and(Storage::disk('b2_documents')->exists($cloudConstancias.'/'.$certificateFile))->toBeTrue();
    }
})->with(['local', 'b2', 'both']);
