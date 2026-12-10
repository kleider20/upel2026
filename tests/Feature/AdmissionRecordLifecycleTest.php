<?php

use App\Enums\AdmissionDocumentType;
use App\Enums\AdmissionStatus;
use App\Enums\Role;
use App\Models\Admission;
use App\Models\AdmissionDocument;
use App\Models\User;
use Database\Seeders\Core\RolePermissionSeeder;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    Storage::fake('local');
});

/**
 * Admin actor with admissions permissions.
 * Actor administrativo con permisos de admisiones.
 */
function admissionActor(): User
{
    $actor = User::factory()->create(['campus_id' => 1]);
    $actor->assignRole(Role::Admin->value);

    return $actor;
}

/**
 * Decompress the first content stream of a generated PDF.
 * Descomprime el primer flujo de contenido de un PDF generado.
 */
function certificateContent(string $pdf): string
{
    if (! preg_match('/stream\r?\n(.*?)endstream/s', $pdf, $matches)) {
        return '';
    }

    return (string) @gzuncompress($matches[1]);
}

test('approving an admission moves the individual record to student folders and generates the admission certificate', function () {
    $admission = Admission::factory()->create([
        'campus_id' => 1,
        'nationality' => 'V',
        'id_number' => '18534451',
        'first_name' => 'Kleider',
        'last_name' => 'Rosamilia',
        'status' => AdmissionStatus::EnRevision->value,
    ]);

    $admissionDir = 'admisiones/sede/1/V-18534451';
    foreach ([
        AdmissionDocumentType::Cedula,
        AdmissionDocumentType::TituloBachiller,
        AdmissionDocumentType::NotasCertificadas,
        AdmissionDocumentType::Foto,
        AdmissionDocumentType::PartidaNacimiento,
    ] as $type) {
        $ext = $type === AdmissionDocumentType::Foto ? 'jpg' : 'pdf';
        $path = $admissionDir.'/V-18534451-admission-'.$type->value.'.'.$ext;
        Storage::disk('local')->put($path, 'contenido '.$type->value);
        AdmissionDocument::factory()->create([
            'admission_id' => $admission->id,
            'type' => $type->value,
            'path' => $path,
            'original_name' => basename($path),
        ]);
    }

    $actor = User::factory()->create([
        'campus_id' => 1,
        'name' => 'Ana Perez',
    ]);
    $actor->assignRole(Role::Admin->value);

    $this->actingAs($actor)
        ->patch(route('admin.admissions.status', ['admission' => $admission->code]), [
            'status' => AdmissionStatus::Aprobada->value,
            'note' => 'Aprobado para prueba.',
        ])
        ->assertRedirect();

    $admission->refresh();

    $studentBase = 'estudiantes/sede/1/V-18534451-kleider-rosamilia';
    $expediente = $studentBase.'/expediente/V-18534451-kleider-rosamilia-cedula.pdf';
    $certificate = $studentBase.'/constancias/V-18534451-kleider-rosamilia-constancia_admision.pdf';

    expect($admission->status)->toBe(AdmissionStatus::Aprobada->value)
        ->and(Storage::disk('local')->exists($expediente))->toBeTrue()
        ->and(Storage::disk('local')->exists($certificate))->toBeTrue()
        ->and(Storage::disk('local')->exists($admissionDir))->toBeFalse()
        ->and(Storage::disk('local')->exists('admisiones/sede/1'))->toBeTrue();

    $movedDoc = $admission->documents()->where('type', AdmissionDocumentType::Cedula->value)->firstOrFail();
    expect($movedDoc->path)->toBe($expediente);

    $certDoc = $admission->documents()->where('type', AdmissionDocumentType::ConstanciaAdmision->value)->firstOrFail();
    expect($certDoc->path)->toBe($certificate)
        ->and($certDoc->status)->toBe('validado');

    $content = certificateContent(Storage::disk('local')->get($certificate));
    expect($content)
        ->toContain('Ana Perez')
        ->not->toContain('Nilva Liuval');
});

test('rejecting an admission deletes only the individual admission folder and preserves the campus folder', function () {
    $admission = Admission::factory()->create([
        'campus_id' => 1,
        'nationality' => 'V',
        'id_number' => '20000001',
        'status' => AdmissionStatus::EnRevision->value,
    ]);

    $admissionDir = 'admisiones/sede/1/V-20000001';
    $otherDir = 'admisiones/sede/1/V-99999999';
    Storage::disk('local')->put($admissionDir.'/V-20000001-admission-cedula.pdf', 'a');
    Storage::disk('local')->put($otherDir.'/V-99999999-admission-cedula.pdf', 'b');

    $this->actingAs(admissionActor())
        ->patch(route('admin.admissions.status', ['admission' => $admission->code]), [
            'status' => AdmissionStatus::Rechazada->value,
            'note' => 'No cumple requisitos.',
        ])
        ->assertRedirect();

    expect(Storage::disk('local')->exists($admissionDir))->toBeFalse()
        ->and(Storage::disk('local')->exists($otherDir))->toBeTrue()
        ->and(Storage::disk('local')->exists('admisiones/sede/1'))->toBeTrue();
});

test('SNI is optional for admission and marked as required for graduation', function () {
    $sni = AdmissionDocumentType::RegistroSni;

    expect($sni->requiredForAdmission())->toBeFalse()
        ->and($sni->requiredForGraduation())->toBeTrue()
        ->and($sni->isUploadableByApplicant())->toBeTrue();

    $options = collect(AdmissionDocumentType::options());
    $sniOption = $options->firstWhere('value', 'registro_sni');

    expect($sniOption)->not->toBeNull()
        ->and($sniOption['required'])->toBeFalse();

    // EN: Basic admission records must be required. | ES: Recaudos básicos de admisión deben ser obligatorios.
    expect(AdmissionDocumentType::Cedula->requiredForAdmission())->toBeTrue()
        ->and(AdmissionDocumentType::TituloBachiller->requiredForAdmission())->toBeTrue()
        ->and(AdmissionDocumentType::NotasCertificadas->requiredForAdmission())->toBeTrue()
        ->and(AdmissionDocumentType::Foto->requiredForAdmission())->toBeTrue()
        ->and(AdmissionDocumentType::PartidaNacimiento->requiredForAdmission())->toBeTrue();
});
