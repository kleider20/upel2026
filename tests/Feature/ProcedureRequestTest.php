<?php

use App\Enums\ProcedureRequestStatus;
use App\Enums\ProcedureRequestType;
use App\Enums\Role;
use App\Mail\ProcedureRequestStatusChanged;
use App\Models\Admission;
use App\Models\Campus;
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

function fakePaymentReceipt(): UploadedFile
{
    return UploadedFile::fake()->create('pago.pdf', 120, 'application/pdf');
}

test('student can request a procedure with attachment and payment receipt', function () {
    [$student, $admission] = makeProcedureStudent();

    $attachment = UploadedFile::fake()->create('solicitud.pdf', 300, 'application/pdf');

    $this->actingAs($student)
        ->post(route('student.procedures.store'), [
            'type' => ProcedureRequestType::ConstanciaEstudios->value,
            'reason' => 'Necesito la constancia de estudios para un trámite bancario.',
            'attachment' => $attachment,
            'payment_receipt' => fakePaymentReceipt(),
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
        ->and($procedure->student_attachment_path)->toBe($expectedPath)
        ->and($procedure->payment_receipt_path)->not->toBeNull();

    Storage::disk('local')->assertExists($expectedPath);
    Storage::disk('local')->assertExists((string) $procedure->payment_receipt_path);

    expect(DB::table('system_logs')
        ->where('message', 'Solicitud de trámite estudiantil registrada')
        ->exists())->toBeTrue();
});

test('student can request consecutive procedures with payment receipt', function () {
    [$student] = makeProcedureStudent();

    foreach (['Primera solicitud de constancia de notas.', 'Segunda solicitud de solvencia.'] as $reason) {
        $this->actingAs($student)
            ->post(route('student.procedures.store'), [
                'type' => ProcedureRequestType::ConstanciaNotas->value,
                'reason' => $reason,
                'payment_receipt' => fakePaymentReceipt(),
            ])
            ->assertRedirect();
    }

    $codes = ProcedureRequest::query()->orderBy('id')->pluck('tracking_code')->all();

    expect($codes)->toBe([
        'TRA-'.now()->year.'-000001',
        'TRA-'.now()->year.'-000002',
    ]);

    expect(ProcedureRequest::query()->whereNull('student_attachment_path')->count())->toBe(2);
    expect(ProcedureRequest::query()->whereNotNull('payment_receipt_path')->count())->toBe(2);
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

test('full procedure cycle verifies payment, dean signs and student downloads verified certificate', function () {
    Mail::fake();
    Storage::fake('local');
    Storage::fake('public');

    [$student] = makeProcedureStudent('18534451', 1);
    $admin = User::factory()->create(['campus_id' => 1]);
    $admin->assignRole(Role::Admin->value);

    $dean = User::factory()->create(['campus_id' => 1, 'name' => 'Decano Prueba']);
    $dean->assignRole(Role::Decano->value);
    $dean->forceFill(['signature_image_path' => 'signatures/users/dean.png'])->save();
    Storage::disk('public')->put('signatures/users/dean.png', file_get_contents(public_path('images/logos/upel-logo.png')));

    $campus = Campus::query()->find(1);
    $campus?->forceFill(['seal_image_path' => 'signatures/campuses/seal.png'])->save();
    Storage::disk('public')->put('signatures/campuses/seal.png', file_get_contents(public_path('images/logos/impm-logo.png')));

    $this->actingAs($student)
        ->post(route('student.procedures.store'), [
            'type' => ProcedureRequestType::ConstanciaEstudios->value,
            'reason' => 'Necesito constancia para trámite personal.',
            'payment_receipt' => fakePaymentReceipt(),
        ])
        ->assertRedirect();

    $procedure = ProcedureRequest::query()->firstOrFail();
    expect($procedure->status)->toBe(ProcedureRequestStatus::Pendiente->value);

    $this->actingAs($admin)
        ->patch(route('admin.procedures.update', ['procedure' => $procedure->id]), [
            'status' => ProcedureRequestStatus::PorFirmaDecano->value,
            'admin_notes' => 'Pago verificado.',
        ])
        ->assertRedirect();

    $procedure->refresh();
    expect($procedure->status)->toBe(ProcedureRequestStatus::PorFirmaDecano->value)
        ->and($procedure->payment_verified_by)->toBe($admin->id)
        ->and($procedure->payment_verified_at)->not->toBeNull();

    // Student cannot download while pending signature.
    $this->actingAs($student)
        ->get(route('student.procedures.response', ['procedure' => $procedure->id]))
        ->assertNotFound();

    $this->actingAs($dean)
        ->post(route('admin.procedures.sign', ['procedure' => $procedure->id]))
        ->assertRedirect();

    $procedure->refresh();
    expect($procedure->status)->toBe(ProcedureRequestStatus::Aprobado->value)
        ->and($procedure->signed_by)->toBe($dean->id)
        ->and($procedure->signed_at)->not->toBeNull()
        ->and($procedure->verification_code)->toStartWith('VER-'.now()->year.'-')
        ->and($procedure->document_hash)->not->toBeNull()
        ->and($procedure->response_document_path)->not->toBeNull();

    Storage::disk('local')->assertExists((string) $procedure->response_document_path);

    $this->actingAs($student)
        ->get(route('student.procedures.response', ['procedure' => $procedure->id]))
        ->assertOk();

    $this->get(route('procedures.verify', ['code' => $procedure->verification_code]))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('public/verify-procedure')
            ->where('valid', true)
            ->where('procedure.tracking_code', $procedure->tracking_code));

    Mail::assertQueued(ProcedureRequestStatusChanged::class);
});

test('Control de Estudios can reject a procedure with mandatory observation', function () {
    Mail::fake();
    [$student] = makeProcedureStudent('18534451', 1);
    $admin = User::factory()->create(['campus_id' => 1]);
    $admin->assignRole(Role::Admin->value);

    $procedure = ProcedureRequest::factory()->create([
        'tracking_code' => 'TRA-'.now()->year.'-000101',
        'student_id' => $student->id,
        'user_id' => $student->id,
        'campus_id' => 1,
        'status' => ProcedureRequestStatus::Pendiente->value,
    ]);

    $this->actingAs($admin)
        ->patch(route('admin.procedures.update', ['procedure' => $procedure->id]), [
            'status' => ProcedureRequestStatus::Rechazado->value,
            'admin_notes' => '',
        ])
        ->assertSessionHasErrors('admin_notes');

    $this->actingAs($admin)
        ->patch(route('admin.procedures.update', ['procedure' => $procedure->id]), [
            'status' => ProcedureRequestStatus::Rechazado->value,
            'admin_notes' => 'Falta documento de identidad.',
        ])
        ->assertRedirect();

    expect($procedure->fresh()->status)->toBe(ProcedureRequestStatus::Rechazado->value);
});
