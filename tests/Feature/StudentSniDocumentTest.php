<?php

use App\Enums\AdmissionDocumentStatus;
use App\Enums\AdmissionDocumentType;
use App\Enums\AdmissionStatus;
use App\Enums\Role;
use App\Models\Admission;
use App\Models\AdmissionDocument;
use App\Models\StudentProfile;
use App\Models\User;
use Database\Seeders\Core\RolePermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    Storage::fake('local');
});

function createStudentWithAdmission(): array
{
    $student = User::factory()->create();
    $student->assignRole(Role::Estudiante->value);

    $admission = Admission::factory()->create([
        'campus_id' => 1,
        'nationality' => 'V',
        'id_number' => '18534451',
        'first_name' => 'Kleider',
        'last_name' => 'Rosamilia',
        'status' => AdmissionStatus::Aprobada->value,
        'converted_user_id' => $student->id,
    ]);

    $profile = StudentProfile::factory()->create([
        'user_id' => $student->id,
        'career_id' => $admission->career_id,
        'campus_id' => $admission->campus_id,
        'student_code' => 'EST-001',
        'status' => 'is_active',
    ]);

    return [$student, $admission, $profile];
}

test('student can upload and replace registro_sni in canonical student expediente path', function () {
    [$student, $admission] = createStudentWithAdmission();

    $file = UploadedFile::fake()->create('sni.pdf', 200, 'application/pdf');

    $this->actingAs($student)
        ->post(route('student.documents.store'), [
            'type' => AdmissionDocumentType::RegistroSni->value,
            'document' => $file,
        ])
        ->assertRedirect();

    $document = AdmissionDocument::query()
        ->where('admission_id', $admission->id)
        ->where('type', AdmissionDocumentType::RegistroSni->value)
        ->firstOrFail();

    $expectedPath = 'estudiantes/sede/1/V-18534451-kleider-rosamilia/expediente/V-18534451-kleider-rosamilia-registro_sni.pdf';

    expect($document->path)->toBe($expectedPath)
        ->and($document->original_name)->toBe('V-18534451-kleider-rosamilia-registro_sni.pdf')
        ->and($document->status)->toBe(AdmissionDocumentStatus::Pendiente->value)
        ->and($document->notes)->toBeNull()
        ->and($document->reviewed_by)->toBeNull()
        ->and($document->review_requested_at)->not->toBeNull();

    Storage::disk('local')->assertExists($expectedPath);

    $replacement = UploadedFile::fake()->image('sni.jpg');

    $this->actingAs($student)
        ->post(route('student.documents.store'), [
            'type' => AdmissionDocumentType::RegistroSni->value,
            'document' => $replacement,
        ])
        ->assertRedirect();

    $document->refresh();
    $newPath = 'estudiantes/sede/1/V-18534451-kleider-rosamilia/expediente/V-18534451-kleider-rosamilia-registro_sni.jpg';

    expect($document->path)->toBe($newPath)
        ->and($document->original_name)->toBe('V-18534451-kleider-rosamilia-registro_sni.jpg')
        ->and($document->status)->toBe(AdmissionDocumentStatus::Pendiente->value)
        ->and($document->notes)->toBeNull();

    Storage::disk('local')->assertExists($newPath);
    Storage::disk('local')->assertMissing($expectedPath);
    expect(AdmissionDocument::withTrashed()->where('admission_id', $admission->id)->where('type', AdmissionDocumentType::RegistroSni->value)->count())->toBe(1);
});

test('admin can validate and reject registro_sni with observations', function () {
    [$student, $admission] = createStudentWithAdmission();

    $admin = User::factory()->create(['campus_id' => 1]);
    $admin->assignRole(Role::Admin->value);

    $path = 'estudiantes/sede/1/V-18534451-kleider-rosamilia/expediente/V-18534451-kleider-rosamilia-registro_sni.pdf';
    Storage::disk('local')->put($path, 'pdf');
    $document = AdmissionDocument::factory()->create([
        'admission_id' => $admission->id,
        'type' => AdmissionDocumentType::RegistroSni->value,
        'status' => AdmissionDocumentStatus::Pendiente->value,
        'path' => $path,
        'original_name' => 'sni.pdf',
    ]);

    $this->actingAs($admin)
        ->patch(route('admin.admissions.documents.review', ['admission' => $admission->code, 'document' => $document->id]), [
            'status' => AdmissionDocumentStatus::Rechazado->value,
            'notes' => 'El documento no es legible.',
        ])
        ->assertRedirect();

    $document->refresh();
    expect($document->status)->toBe(AdmissionDocumentStatus::Rechazado->value)
        ->and($document->notes)->toBe('El documento no es legible.');

    $this->actingAs($admin)
        ->patch(route('admin.admissions.documents.review', ['admission' => $admission->code, 'document' => $document->id]), [
            'status' => AdmissionDocumentStatus::Validado->value,
            'notes' => null,
        ])
        ->assertRedirect();

    $document->refresh();
    expect($document->status)->toBe(AdmissionDocumentStatus::Validado->value)
        ->and($document->reviewed_by)->toBe($admin->id);
});

test('student cannot be marked as egresado without validated registro_sni', function () {
    [$student, $admission, $profile] = createStudentWithAdmission();

    $admin = User::factory()->create(['campus_id' => 1]);
    $admin->assignRole(Role::Admin->value);

    $payload = [
        'name' => $student->name,
        'email' => $student->email,
        'student_code' => $profile->student_code,
        'career_id' => $profile->career_id,
        'identity_document' => $profile->identity_document,
        'cohort' => $profile->cohort,
        'current_period' => $profile->current_period,
        'status' => 'egresado',
        'phone' => $profile->phone,
        'personal_email' => $profile->personal_email,
        'address' => $profile->address,
        'birth_date' => $profile->birth_date?->format('Y-m-d'),
        'birth_place' => $profile->birth_place,
        'emergency_contact' => $profile->emergency_contact,
        'shift' => $profile->shift,
        'advisor' => $profile->advisor,
        'admission_year' => $profile->admission_year,
        'graduation_year' => now()->year,
    ];

    $this->actingAs($admin)
        ->put(route('admin.students.update', ['student' => $profile->student_code]), $payload)
        ->assertSessionHasErrors('status');

    $profile->refresh();
    expect($profile->status)->toBe('is_active');

    $path = 'estudiantes/sede/1/V-18534451-kleider-rosamilia/expediente/V-18534451-kleider-rosamilia-registro_sni.pdf';
    Storage::disk('local')->put($path, 'pdf');
    AdmissionDocument::factory()->create([
        'admission_id' => $admission->id,
        'type' => AdmissionDocumentType::RegistroSni->value,
        'status' => AdmissionDocumentStatus::Validado->value,
        'path' => $path,
        'original_name' => 'sni.pdf',
    ]);

    $this->actingAs($admin)
        ->put(route('admin.students.update', ['student' => $profile->student_code]), $payload)
        ->assertRedirect();

    $profile->refresh();
    expect($profile->status)->toBe('egresado');
});

test('control de estudios can reopen a validated document and student can replace it only when not validated', function () {
    [$student, $admission] = createStudentWithAdmission();

    $admin = User::factory()->create(['campus_id' => 1]);
    $admin->assignRole(Role::Admin->value);

    $path = 'estudiantes/sede/1/V-18534451-kleider-rosamilia/expediente/V-18534451-kleider-rosamilia-cedula.pdf';
    Storage::disk('local')->put($path, 'old-pdf');

    $document = AdmissionDocument::factory()->create([
        'admission_id' => $admission->id,
        'type' => AdmissionDocumentType::Cedula->value,
        'status' => AdmissionDocumentStatus::Validado->value,
        'path' => $path,
        'original_name' => 'V-18534451-kleider-rosamilia-cedula.pdf',
        'notes' => null,
    ]);

    $this->actingAs($student)
        ->post(route('student.documents.store'), [
            'type' => AdmissionDocumentType::Cedula->value,
            'document' => UploadedFile::fake()->create('cedula-nueva.pdf', 100, 'application/pdf'),
        ])
        ->assertSessionHasErrors('document');

    $document->refresh();
    expect($document->status)->toBe(AdmissionDocumentStatus::Validado->value)
        ->and($document->path)->toBe($path);

    $this->actingAs($admin)
        ->patch(route('admin.admissions.documents.review', ['admission' => $admission->code, 'document' => $document->id]), [
            'status' => AdmissionDocumentStatus::Pendiente->value,
            'notes' => 'Debe actualizar la cédula legible por ambas caras.',
        ])
        ->assertRedirect();

    $document->refresh();
    expect($document->status)->toBe(AdmissionDocumentStatus::Pendiente->value)
        ->and($document->notes)->toBe('Debe actualizar la cédula legible por ambas caras.')
        ->and($document->review_requested_at)->not->toBeNull();

    $this->actingAs($student)
        ->post(route('student.documents.store'), [
            'type' => AdmissionDocumentType::Cedula->value,
            'document' => UploadedFile::fake()->create('cedula-corregida.pdf', 120, 'application/pdf'),
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $document->refresh();
    $newPath = 'estudiantes/sede/1/V-18534451-kleider-rosamilia/expediente/V-18534451-kleider-rosamilia-cedula.pdf';

    expect($document->status)->toBe(AdmissionDocumentStatus::Pendiente->value)
        ->and($document->notes)->toBeNull()
        ->and($document->original_name)->toBe('V-18534451-kleider-rosamilia-cedula.pdf')
        ->and($document->path)->toBe($newPath);

    Storage::disk('local')->assertExists($newPath);
});
