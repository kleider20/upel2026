<?php

use App\Enums\ProcedureRequestStatus;
use App\Enums\ProcedureRequestType;
use App\Enums\Role;
use App\Mail\ProcedureRequestStatusChanged;
use App\Models\Admission;
use App\Models\ProcedureRequest;
use App\Models\StudentProfile;
use App\Models\User;
use Database\Seeders\Core\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

/**
 * Student with an approved admission and an active profile.
 * Estudiante con admisión aprobada y perfil activo.
 *
 * @return array{0: User, 1: Admission, 2: StudentProfile}
 */
function makeProcedureStudent(
    string $idNumber = '18534451',
    int $campusId = 1,
    string $firstName = 'Kleider',
    string $lastName = 'Rosamilia',
): array {
    $student = User::factory()->create(['campus_id' => $campusId]);
    $student->assignRole(Role::Estudiante->value);

    $admission = Admission::factory()->create([
        'campus_id' => $campusId,
        'nationality' => 'V',
        'id_number' => $idNumber,
        'first_name' => $firstName,
        'last_name' => $lastName,
        'converted_user_id' => $student->id,
    ]);

    $profile = StudentProfile::factory()->create([
        'user_id' => $student->id,
        'career_id' => $admission->career_id,
        'campus_id' => $campusId,
        'status' => 'is_active',
    ]);

    return [$student, $admission, $profile];
}

test('student can request a procedure with an optional attachment', function () {
    [$student, $admission] = makeProcedureStudent();

    $attachment = UploadedFile::fake()->create('solicitud.pdf', 300, 'application/pdf');

    $this->actingAs($student)
        ->post(route('student.procedures.store'), [
            'type' => ProcedureRequestType::ConstanciaEstudios->value,
            'reason' => 'Necesito la constancia de estudios para un trámite bancario.',
            'attachment' => $attachment,
        ])
        ->assertRedirect();

    $procedure = ProcedureRequest::query()->firstOrFail();

    $expectedPath = 'estudiantes/sede/1/V-18534451-kleider-rosamilia/tramites/'
        .'V-18534451-kleider-rosamilia-solicitud-'.$procedure->tracking_code.'.pdf';

    expect($procedure->tracking_code)->toBe('TRA-'.now()->year.'-000001')
        ->and($procedure->type)->toBe(ProcedureRequestType::ConstanciaEstudios->value)
        ->and($procedure->status)->toBe(ProcedureRequestStatus::Pendiente->value)
        ->and($procedure->student_id)->toBe($student->id)
        ->and($procedure->user_id)->toBe($student->id)
        ->and($procedure->campus_id)->toBe(1)
        ->and($procedure->career_id)->toBe($admission->career_id)
        ->and($procedure->student_attachment_path)->toBe($expectedPath);

    Storage::disk('local')->assertExists($expectedPath);

    expect(DB::table('system_logs')
        ->where('message', 'Solicitud de trámite estudiantil registrada')
        ->exists())->toBeTrue();
});

test('student can request consecutive procedures without an attachment', function () {
    [$student] = makeProcedureStudent();

    foreach (['Primera solicitud de constancia de notas.', 'Segunda solicitud de solvencia.'] as $reason) {
        $this->actingAs($student)
            ->post(route('student.procedures.store'), [
                'type' => ProcedureRequestType::ConstanciaNotas->value,
                'reason' => $reason,
            ])
            ->assertRedirect();
    }

    $codes = ProcedureRequest::query()->orderBy('id')->pluck('tracking_code')->all();

    expect($codes)->toBe([
        'TRA-'.now()->year.'-000001',
        'TRA-'.now()->year.'-000002',
    ]);

    expect(ProcedureRequest::query()->whereNull('student_attachment_path')->count())->toBe(2);
});

test('students only see their own procedures and cannot download foreign files', function () {
    [$owner] = makeProcedureStudent('18534451');
    [$other] = makeProcedureStudent('22222222');

    $procedure = ProcedureRequest::factory()->create([
        'tracking_code' => 'TRA-'.now()->year.'-000010',
        'student_id' => $owner->id,
        'user_id' => $owner->id,
        'campus_id' => 1,
        'type' => ProcedureRequestType::ConstanciaNotas->value,
        'status' => ProcedureRequestStatus::Pendiente->value,
        'student_attachment_path' => 'estudiantes/sede/1/V-18534451-kleider-rosamilia/tramites/soporte.pdf',
    ]);

    $this->actingAs($owner)
        ->get(route('student.procedures'))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('student/procedures/index')
            ->has('procedures', 1)
            ->where('procedures.0.tracking_code', $procedure->tracking_code));

    $this->actingAs($other)
        ->get(route('student.procedures'))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page->has('procedures', 0));

    $this->actingAs($other)
        ->get(route('student.procedures.attachment', ['procedure' => $procedure->id]))
        ->assertNotFound();

    $this->actingAs($other)
        ->get(route('student.procedures.response', ['procedure' => $procedure->id]))
        ->assertNotFound();

    Storage::disk('local')->put((string) $procedure->student_attachment_path, 'contenido');

    $this->actingAs($owner)
        ->get(route('student.procedures.attachment', ['procedure' => $procedure->id]))
        ->assertOk();
});

test('Control de Estudios resolves procedures filtered by campus and issues the official document', function () {
    Mail::fake();

    [$campusOneStudent] = makeProcedureStudent('18534451', 1);
    [$campusTwoStudent] = makeProcedureStudent('29999999', 2);

    $local = ProcedureRequest::factory()->create([
        'tracking_code' => 'TRA-'.now()->year.'-000101',
        'student_id' => $campusOneStudent->id,
        'user_id' => $campusOneStudent->id,
        'campus_id' => 1,
        'type' => ProcedureRequestType::ConstanciaEstudios->value,
        'status' => ProcedureRequestStatus::Pendiente->value,
    ]);

    $remote = ProcedureRequest::factory()->create([
        'tracking_code' => 'TRA-'.now()->year.'-000102',
        'student_id' => $campusTwoStudent->id,
        'user_id' => $campusTwoStudent->id,
        'campus_id' => 2,
        'type' => ProcedureRequestType::ConstanciaEstudios->value,
        'status' => ProcedureRequestStatus::Pendiente->value,
    ]);

    $admin = User::factory()->create(['campus_id' => 1]);
    $admin->assignRole(Role::Admin->value);

    $this->actingAs($admin)
        ->get(route('admin.procedures.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('admin/procedures/index')
            ->has('procedures.data', 1)
            ->where('procedures.data.0.tracking_code', $local->tracking_code));

    $document = UploadedFile::fake()->create('constancia.pdf', 200, 'application/pdf');

    $this->actingAs($admin)
        ->patch(route('admin.procedures.update', ['procedure' => $local->id]), [
            'status' => ProcedureRequestStatus::Aprobado->value,
            'admin_notes' => 'Documento emitido por Control de Estudios.',
            'document' => $document,
        ])
        ->assertRedirect();

    $local->refresh();

    $expectedPath = 'estudiantes/sede/1/V-18534451-kleider-rosamilia/constancias/'
        .'V-18534451-kleider-rosamilia-constancia-'.$local->tracking_code.'.pdf';

    expect($local->status)->toBe(ProcedureRequestStatus::Aprobado->value)
        ->and($local->reviewed_by)->toBe($admin->id)
        ->and($local->reviewed_at)->not->toBeNull()
        ->and($local->completed_at)->not->toBeNull()
        ->and($local->response_document_path)->toBe($expectedPath);

    Storage::disk('local')->assertExists($expectedPath);

    Mail::assertQueued(
        ProcedureRequestStatusChanged::class,
        fn (ProcedureRequestStatusChanged $mail): bool => $mail->procedure->id === $local->id,
    );

    expect(DB::table('system_logs')
        ->where('message', 'Trámite estudiantil resuelto por Control de Estudios')
        ->exists())->toBeTrue();

    $this->actingAs($admin)
        ->patch(route('admin.procedures.update', ['procedure' => $remote->id]), [
            'status' => ProcedureRequestStatus::Aprobado->value,
        ])
        ->assertNotFound();

    expect($remote->fresh()->status)->toBe(ProcedureRequestStatus::Pendiente->value);
});

test('resolving a procedure notifies the student in the database and clears the student badge after review', function () {
    Mail::fake();

    [$student] = makeProcedureStudent();
    $admin = User::factory()->create(['campus_id' => 1]);
    $admin->assignRole(Role::Admin->value);

    $procedure = ProcedureRequest::factory()->create([
        'tracking_code' => 'TRA-'.now()->year.'-000201',
        'student_id' => $student->id,
        'user_id' => $student->id,
        'campus_id' => 1,
        'type' => ProcedureRequestType::ConstanciaEstudios->value,
        'status' => ProcedureRequestStatus::Pendiente->value,
    ]);

    $this->actingAs($student)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('studentBadges.procedures', 0)
            ->where('studentBadges.notifications', 0));

    $this->actingAs($admin)
        ->patch(route('admin.procedures.update', ['procedure' => $procedure->id]), [
            'status' => ProcedureRequestStatus::Aprobado->value,
            'admin_notes' => 'Constancia aprobada por Control de Estudios.',
        ])
        ->assertRedirect();

    $notification = $student->fresh()->notifications()->firstOrFail();

    expect($notification->data['title'])->toBe('Trámite estudiantil atendido')
        ->and($notification->data['message'])
        ->toBe('Control de Estudios aprobó tu solicitud Constancia de estudios ('.$procedure->tracking_code.'). Tu solicitud pasó de Pendiente a Aprobado.')
        ->and($notification->data['destination'])->toBe('tramites');

    $this->actingAs($student)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('studentBadges.procedures', 1)
            ->where('studentBadges.notifications', 1));

    $this->actingAs($student)
        ->get(route('student.procedures'))
        ->assertOk();

    expect($procedure->fresh()->student_seen_at)->not->toBeNull();

    $this->actingAs($student)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('studentBadges.procedures', 0)
            ->where('studentBadges.notifications', 1));
});

test('issued procedure documents can only be downloaded by their owner', function () {
    [$owner] = makeProcedureStudent('18534451');
    [$other] = makeProcedureStudent('22222222');

    $path = 'estudiantes/sede/1/V-18534451-kleider-rosamilia/constancias/constancia.pdf';
    Storage::disk('local')->put($path, 'contenido');

    $procedure = ProcedureRequest::factory()->create([
        'tracking_code' => 'TRA-'.now()->year.'-000020',
        'student_id' => $owner->id,
        'user_id' => $owner->id,
        'campus_id' => 1,
        'status' => ProcedureRequestStatus::Entregado->value,
        'response_document_path' => $path,
    ]);

    $this->actingAs($owner)
        ->get(route('student.procedures.response', ['procedure' => $procedure->id]))
        ->assertOk();

    $this->actingAs($other)
        ->get(route('student.procedures.response', ['procedure' => $procedure->id]))
        ->assertNotFound();
});
