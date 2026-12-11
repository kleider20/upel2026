<?php

use App\Enums\AdmissionDocumentStatus;
use App\Enums\AdmissionDocumentType;
use App\Enums\AdmissionStatus;
use App\Mail\AdmissionReceived;
use App\Models\Admission;
use App\Models\Campus;
use App\Models\Career;
use App\Models\CareerOffering;
use App\Models\HighSchool;
use App\Models\Municipality;
use App\Models\Parish;
use App\Models\State;
use App\Models\StudentProfile;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Career with an active offer ready for pre-enrollment.
 * Carrera con una oferta activa lista para la preinscripción.
 *
 * @param  array<string, mixed>  $attributes
 */
function offeredCareer(array $attributes = []): Career
{
    $career = Career::factory()->create($attributes);

    CareerOffering::factory()->create([
        'career_id' => $career->id,
        'modality' => 'mixta',
        'schedule' => 'lunes_viernes',
        'shift' => 'diurno',
        'is_active' => true,
    ]);

    return $career;
}

/**
 * Valid data for the public pre-enrollment form.
 * Datos válidos para el formulario público de preinscripción.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function validAdmissionPayload(Career $career, array $overrides = []): array
{
    $campus = Campus::query()->where('is_active', true)->first();
    $nucleoId = $career->campus_id ?? $campus?->id;
    $estadoId = $campus?->state_id ?? State::query()->value('id');
    $municipioId = $campus?->municipality_id ?? Municipality::query()->where('state_id', $estadoId)->value('id');
    $parroquiaId = $campus?->parish_id ?? Parish::query()->where('municipality_id', $municipioId)->value('id');

    return array_merge([
        'first_name' => 'María Fernanda',
        'last_name' => 'Rodríguez Pérez',
        'nationality' => 'V',
        'id_number' => '18765432',
        'birth_date' => '2004-03-14',
        'gender' => 'femenino',
        'marital_status' => 'soltero',
        'email' => 'maria.rodriguez@example.com',
        'phone' => '0414 1234567',
        'address' => 'Caracas, Municipality Libertador.',
        'campus_id' => $nucleoId,
        'state_id' => $estadoId,
        'municipality_id' => $municipioId,
        'parish_id' => $parroquiaId,
        'career_id' => $career->id,
        'modality' => 'mixta',
        'schedule' => 'lunes_viernes',
        'shift' => 'diurno',
        'high_school' => 'Unidad Educativa Nacional Andrés Bello',
        'high_school_year' => 2022,
        'high_school_average' => 18.45,
        'terms' => true,
    ], $overrides);
}

test('la preinscripción se muestra cerrada antes del 2 de noviembre', function () {
    $this->travelTo(Carbon::parse('2026-10-24T12:00:00-04:00'));

    $this->get(route('admissions.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admissions/closed')
            ->where('periodYear', 2027)
            ->where('remainingDays', 9)
        );
});

test('la preinscripción se habilita a partir del 2 de noviembre', function () {
    $this->travelTo(Carbon::parse('2026-11-02T08:00:00-04:00'));
    offeredCareer();
    HighSchool::factory()->create(['name' => 'Liceo Fermín Toro']);
    HighSchool::factory()->create(['name' => 'Liceo Andrés Bello']);

    $this->get(route('admissions.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admissions/apply')
            ->where('periodYear', 2027)
            ->has('careers', 1)
            ->has('documentTypes', 6)
            ->has('highSchools', 2)
            ->where('highSchools.0', 'Liceo Andrés Bello')
            ->where('highSchools.1', 'Liceo Fermín Toro')
        );
});

test('la preinscripción recibe la sede elegida previamente en la landing', function () {
    $this->travelTo(Carbon::parse('2026-11-02T08:00:00-04:00'));

    $campus = Campus::query()->where('code', 'LG-01')->firstOrFail();
    $master = Campus::master();

    $this->get(route('admissions.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admissions/apply')
            ->where('initialCampusId', null)
        );

    $this->withUnencryptedCookie('upel_selected_campus', (string) $campus->id)
        ->get(route('admissions.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admissions/apply')
            ->where('initialCampusId', $campus->id)
        );

    $this->withUnencryptedCookie('upel_selected_campus', (string) $master->id)
        ->get(route('admissions.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admissions/apply')
            ->where('initialCampusId', null)
        );

    $campus->update(['is_active' => false]);

    $this->withUnencryptedCookie('upel_selected_campus', (string) $campus->id)
        ->get(route('admissions.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admissions/apply')
            ->where('initialCampusId', null)
        );
});

test('solo se muestran las carreras activas con ofertas activas', function () {
    $this->travelTo(Carbon::parse('2026-11-02T08:00:00-04:00'));

    $offered = offeredCareer(['name' => 'Carrera Ofertada']);
    offeredCareer(['name' => 'Carrera Inactiva', 'is_active' => false]);
    Career::factory()->create(['name' => 'Carrera Sin Ofertas']);

    $inactiveOffering = Career::factory()->create(['name' => 'Carrera con Oferta Inactiva']);
    CareerOffering::factory()->create([
        'career_id' => $inactiveOffering->id,
        'modality' => 'mixta',
        'schedule' => 'lunes_viernes',
        'shift' => 'diurno',
        'is_active' => false,
    ]);

    CareerOffering::factory()->create([
        'career_id' => $offered->id,
        'modality' => 'online',
        'schedule' => 'sabatino',
        'shift' => 'diurno',
        'is_active' => false,
    ]);

    $this->get(route('admissions.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admissions/apply')
            ->has('careers', 1)
            ->where('careers.0.name', 'Carrera Ofertada')
            ->has('careers.0.offerings', 1)
            ->where('careers.0.offerings.0.modality', 'mixta')
            ->where('careers.0.offerings.0.schedule', 'lunes_viernes')
            ->where('careers.0.offerings.0.shift', 'diurno')
        );
});

test('un aspirante puede registrar su solicitud y recibe su código', function () {
    Mail::fake();
    Storage::fake('local');
    $this->travelTo(Carbon::parse('2026-11-02T08:00:00-04:00'));

    $career = offeredCareer();

    $response = $this->post(
        route('admissions.store'),
        validAdmissionPayload($career),
    );

    $admission = Admission::query()->firstOrFail();

    $response->assertRedirect();
    $response->assertSessionHas('success');

    expect($response->headers->get('Location'))
        ->toContain('/preinscripcion/solicitud/'.$admission->code)
        ->toContain('signature=');

    expect($admission->code)->toMatch('/^ASP-2027-\d{6}$/')
        ->and($admission->status)->toBe(AdmissionStatus::Recibida->value)
        ->and($admission->period_year)->toBe(2027)
        ->and($admission->marital_status)->toBe('soltero')
        ->and($admission->submitted_at)->not->toBeNull()
        ->and($admission->statusHistories()->count())->toBe(1);

    Storage::disk('local')->assertExists('admisiones/sede/'.($admission->campus_id ?? 1).'/V-18765432');
    Mail::assertQueued(AdmissionReceived::class);
});

test('el plantel escrito se guarda en el catálogo al enviar la solicitud', function () {
    Mail::fake();
    Storage::fake('local');
    $this->travelTo(Carbon::parse('2026-11-02T08:00:00-04:00'));

    $career = offeredCareer();

    $this->post(route('admissions.store'), validAdmissionPayload($career, [
        'high_school' => 'Unidad Educativa Nueva Esperanza',
    ]))->assertSessionHasNoErrors();

    expect(HighSchool::query()->where('name', 'Unidad Educativa Nueva Esperanza')->exists())
        ->toBeTrue();
});

test('el plantel existente no se duplica al enviar la solicitud', function () {
    Mail::fake();
    Storage::fake('local');
    $this->travelTo(Carbon::parse('2026-11-02T08:00:00-04:00'));

    $career = offeredCareer();
    HighSchool::factory()->create(['name' => 'Liceo Andrés Bello']);

    $this->post(route('admissions.store'), validAdmissionPayload($career, [
        'high_school' => 'Liceo Andrés Bello',
    ]))->assertSessionHasNoErrors();

    expect(HighSchool::query()->where('name', 'Liceo Andrés Bello')->count())
        ->toBe(1);
});

test('cannot registrar una solicitud fuera de la ventana', function () {
    Mail::fake();
    $this->travelTo(Carbon::parse('2026-10-24T12:00:00-04:00'));

    $career = offeredCareer();

    $this->post(route('admissions.store'), validAdmissionPayload($career))
        ->assertForbidden();

    expect(Admission::query()->count())->toBe(0);
    Mail::assertNothingQueued();
});

test('la cédula no puede repetirse en la misma convocatoria', function () {
    Mail::fake();
    $this->travelTo(Carbon::parse('2026-11-02T08:00:00-04:00'));

    $career = offeredCareer();
    $payload = validAdmissionPayload($career);

    $this->post(route('admissions.store'), $payload)
        ->assertSessionHasNoErrors();

    $this->post(route('admissions.store'), [
        ...$payload,
        'email' => 'otro.aspirante@example.com',
    ])->assertSessionHasErrors('id_number');
});

test('el correo no puede repetirse en una solicitud de la misma convocatoria', function () {
    Mail::fake();
    Storage::fake('local');
    $this->travelTo(Carbon::parse('2026-11-02T08:00:00-04:00'));

    $career = offeredCareer();
    $payload = validAdmissionPayload($career);

    $this->post(route('admissions.store'), $payload)
        ->assertSessionHasNoErrors();

    $this->post(route('admissions.store'), [
        ...$payload,
        'id_number' => '19876543',
    ])->assertSessionHasErrors([
        'email' => 'Ya existe una cuenta o solicitud asociada a este correo.',
    ]);

    expect(Admission::query()->count())->toBe(1);
});

test('cannot preinscribir con la cédula o el correo de un estudiante existente', function () {
    Mail::fake();
    Storage::fake('local');
    $this->travelTo(Carbon::parse('2026-11-02T08:00:00-04:00'));

    $career = offeredCareer();
    $student = User::factory()->create(['email' => 'estudiante@example.com']);
    Admission::factory()->create([
        'period_year' => 2026,
        'id_number' => '18765432',
        'email' => $student->email,
        'converted_user_id' => $student->id,
        'status' => AdmissionStatus::Convertida->value,
    ]);

    $this->post(route('admissions.store'), validAdmissionPayload($career, [
        'id_number' => '18.765.432',
        'email' => 'ESTUDIANTE@example.com',
    ]))->assertSessionHasErrors([
        'id_number' => 'Ya existe una solicitud o un estudiante registrado con esta cédula.',
        'email' => 'Ya existe una cuenta o solicitud asociada a este correo.',
    ]);

    expect(Admission::query()->count())->toBe(1);
});

test('la preinscripción rechaza cédulas y correos de solicitudes de convocatorias anteriores', function () {
    Mail::fake();
    $this->travelTo(Carbon::parse('2026-11-02T08:00:00-04:00'));

    $career = offeredCareer();
    Admission::factory()->create([
        'period_year' => 2026,
        'id_number' => '18765432',
        'email' => 'aspirante.anterior@example.com',
    ]);

    $this->post(route('admissions.store'), validAdmissionPayload($career, [
        'id_number' => '18.765.432',
        'email' => 'ASPIRANTE.ANTERIOR@example.com',
    ]))->assertSessionHasErrors([
        'id_number' => 'Ya existe una solicitud o un estudiante registrado con esta cédula.',
        'email' => 'Ya existe una cuenta o solicitud asociada a este correo.',
    ]);

    expect(Admission::query()->count())->toBe(1);
    Mail::assertNothingQueued();
});

test('la preinscripción rechaza el correo personal de un estudiante existente', function () {
    Mail::fake();
    $this->travelTo(Carbon::parse('2026-11-02T08:00:00-04:00'));

    $career = offeredCareer();
    StudentProfile::factory()
        ->for(User::factory()->create(['email' => 'estudiante.usuario@example.com']))
        ->create(['personal_email' => 'estudiante.personal@example.com']);

    $this->post(route('admissions.store'), validAdmissionPayload($career, [
        'email' => 'ESTUDIANTE.PERSONAL@example.com',
    ]))->assertSessionHasErrors([
        'email' => 'Ya existe una cuenta o solicitud asociada a este correo.',
    ]);

    expect(Admission::query()->count())->toBe(0);
    Mail::assertNothingQueued();
});

test('la validación previa rechaza cédulas y correos duplicados antes de enviar la solicitud', function () {
    $this->travelTo(Carbon::parse('2026-11-02T08:00:00-04:00'));
    Admission::factory()->create([
        'period_year' => 2026,
        'id_number' => '18765432',
        'email' => 'aspirante.anterior@example.com',
    ]);

    $this->postJson(route('admissions.identity'), [
        'id_number' => '18.765.432',
        'email' => 'ASPIRANTE.ANTERIOR@example.com',
    ])
        ->assertUnprocessable()
        ->assertJsonPath(
            'errors.id_number.0',
            'Ya existe una solicitud o un estudiante registrado con esta cédula.',
        )
        ->assertJsonPath(
            'errors.email.0',
            'Ya existe una cuenta o solicitud asociada a este correo.',
        );
});

test('la validación previa permite una identidad disponible sin crear una solicitud', function () {
    $this->travelTo(Carbon::parse('2026-11-02T08:00:00-04:00'));

    $this->postJson(route('admissions.identity'), [
        'id_number' => '18765432',
        'email' => 'nueva.aspirante@example.com',
    ])->assertOk()
        ->assertExactJson([]);

    expect(Admission::query()->count())->toBe(0);
});

test('un aspirante menor de 15 años no puede preinscribirse', function () {
    Mail::fake();
    $this->travelTo(Carbon::parse('2026-11-02T08:00:00-04:00'));

    $career = offeredCareer();

    $this->post(route('admissions.store'), validAdmissionPayload($career, [
        'birth_date' => now()->subYears(14)->toDateString(),
    ]))->assertSessionHasErrors('birth_date');
});

test('el estado civil debe ser una opción válida', function () {
    Mail::fake();
    $this->travelTo(Carbon::parse('2026-11-02T08:00:00-04:00'));

    $career = offeredCareer();

    $this->post(route('admissions.store'), validAdmissionPayload($career, [
        'marital_status' => 'estado-no-valido',
    ]))->assertSessionHasErrors('marital_status');

    expect(Admission::query()->count())->toBe(0);
    Mail::assertNothingQueued();
});

test('cannot elegir una modalidad que la carrera no oferta', function () {
    Mail::fake();
    $this->travelTo(Carbon::parse('2026-11-02T08:00:00-04:00'));

    $career = offeredCareer();

    $this->post(route('admissions.store'), validAdmissionPayload($career, [
        'modality' => 'online',
    ]))->assertSessionHasErrors('modality');

    expect(Admission::query()->count())->toBe(0);
    Mail::assertNothingQueued();
});

test('cannot elegir un horario que la carrera no oferta', function () {
    Mail::fake();
    $this->travelTo(Carbon::parse('2026-11-02T08:00:00-04:00'));

    $career = offeredCareer();

    $this->post(route('admissions.store'), validAdmissionPayload($career, [
        'schedule' => 'sabatino',
    ]))->assertSessionHasErrors('schedule');

    expect(Admission::query()->count())->toBe(0);
    Mail::assertNothingQueued();
});

test('cannot elegir un turno que la carrera no oferta', function () {
    Mail::fake();
    $this->travelTo(Carbon::parse('2026-11-02T08:00:00-04:00'));

    $career = offeredCareer();

    $this->post(route('admissions.store'), validAdmissionPayload($career, [
        'shift' => 'nocturno',
    ]))->assertSessionHasErrors('shift');

    expect(Admission::query()->count())->toBe(0);
    Mail::assertNothingQueued();
});

test('cannot preinscribir en una carrera sin ofertas activas', function () {
    Mail::fake();
    $this->travelTo(Carbon::parse('2026-11-02T08:00:00-04:00'));

    $career = Career::factory()->create();

    $this->post(route('admissions.store'), validAdmissionPayload($career))
        ->assertSessionHasErrors('career_id');

    expect(Admission::query()->count())->toBe(0);
    Mail::assertNothingQueued();
});

test('el aspirante consulta su solicitud con correo y cédula', function () {
    $admission = Admission::factory()->create([
        'code' => 'ASP-2027-000001',
        'email' => 'ana@example.com',
        'id_number' => '18765432',
    ]);

    $response = $this->post(route('admissions.lookup.submit'), [
        'email' => 'Ana@Example.com',
        'id_number' => '18.765.432',
    ]);

    $response->assertRedirect();
    expect($response->headers->get('Location'))
        ->toContain('/preinscripcion/solicitud/'.$admission->code)
        ->toContain('signature=');
});

test('la consulta falla cuando el correo o la cédula no coinciden', function () {
    Admission::factory()->create([
        'code' => 'ASP-2027-000002',
        'email' => 'ana@example.com',
        'id_number' => '18765432',
    ]);

    $this->post(route('admissions.lookup.submit'), [
        'email' => 'otra@example.com',
        'id_number' => '18765432',
    ])->assertSessionHasErrors([
        'email' => 'No encontramos una solicitud con ese correo y cédula. Verifica los datos e inténtalo de nuevo.',
    ]);

    $this->post(route('admissions.lookup.submit'), [
        'email' => 'ana@example.com',
        'id_number' => '99999999',
    ])->assertSessionHasErrors([
        'email' => 'No encontramos una solicitud con ese correo y cédula. Verifica los datos e inténtalo de nuevo.',
    ]);
});

test('la consulta abre la solicitud más reciente del aspirante', function () {
    $previous = Admission::factory()->create([
        'code' => 'ASP-2026-000010',
        'email' => 'ana@example.com',
        'id_number' => '18765432',
        'period_year' => 2026,
    ]);
    $previous->forceFill(['created_at' => now()->subYear()])->save();

    $latest = Admission::factory()->create([
        'code' => 'ASP-2027-000011',
        'email' => 'ana@example.com',
        'id_number' => '18765432',
    ]);

    $response = $this->post(route('admissions.lookup.submit'), [
        'email' => 'ana@example.com',
        'id_number' => '18765432',
    ]);

    expect($response->headers->get('Location'))
        ->toContain('/preinscripcion/solicitud/'.$latest->code);
});

test('la consulta exige el correo y la cédula', function () {
    $this->post(route('admissions.lookup.submit'), [])
        ->assertSessionHasErrors(['email', 'id_number']);
});

test('el expediente solo se muestra con un enlace firmado', function () {
    $admission = Admission::factory()->create();

    $this->get($admission->trackingUrl(60))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admissions/status')
            ->where('admission.code', $admission->code)
        );

    $this->get(route('admissions.show', ['admission' => $admission->code]))
        ->assertForbidden();
});

test('el seguimiento expone la constancia cuando la solicitud fue aprobada', function () {
    $admission = Admission::factory()->create([
        'status' => AdmissionStatus::Aprobada->value,
    ]);

    $this->get($admission->trackingUrl(60))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admissions/status')
            ->where('admission.certificate.preview_url', fn ($url) => is_string($url) && str_contains($url, '/constancia?'))
            ->where('admission.certificate.download_url', fn ($url) => is_string($url) && str_contains($url, '/constancia/descargar?'))
        );
});

test('la constancia no se expone mientras la solicitud no esté aprobada', function () {
    $admission = Admission::factory()->create();

    $this->get($admission->trackingUrl(60))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admissions/status')
            ->where('admission.certificate', null)
        );
});

test('la constancia de admisión se sirve en línea con enlace firmado', function () {
    Storage::fake('local');

    $admission = Admission::factory()->create([
        'status' => AdmissionStatus::Aprobada->value,
    ]);

    $url = URL::temporarySignedRoute(
        'admissions.certificate.preview',
        now()->addDay(),
        ['admission' => $admission->code],
    );

    $response = $this->get($url);

    $response->assertOk();
    expect($response->streamedContent())->toStartWith('%PDF-');
});

test('la constancia de admisión se descarga con enlace firmado', function () {
    Storage::fake('local');

    $admission = Admission::factory()->create([
        'status' => AdmissionStatus::Aprobada->value,
    ]);

    $url = URL::temporarySignedRoute(
        'admissions.certificate.download',
        now()->addDay(),
        ['admission' => $admission->code],
    );

    $response = $this->get($url);

    $response->assertOk();
    expect($response->headers->get('content-disposition'))
        ->toStartWith('attachment;')
        ->toContain('constancia_admision.pdf');
});

test('la constancia no está disponible para solicitudes sin aprobar', function () {
    $admission = Admission::factory()->create();

    $url = URL::temporarySignedRoute(
        'admissions.certificate.preview',
        now()->addDay(),
        ['admission' => $admission->code],
    );

    $this->get($url)->assertNotFound();
});

test('la constancia exige un enlace firmado', function () {
    $admission = Admission::factory()->create([
        'status' => AdmissionStatus::Aprobada->value,
    ]);

    $this->get(route('admissions.certificate.preview', ['admission' => $admission->code]))
        ->assertForbidden();
});

test('el seguimiento muestra el contacto de la sede elegida en la solicitud', function () {
    $admission = Admission::factory()->create();
    $campus = Campus::query()->findOrFail($admission->campus_id);

    $this->get($admission->trackingUrl(60))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admissions/status')
            ->where('admission.campus.name', $campus->name)
            ->where('admission.campus.contact_email', $campus->contact_email)
            ->where('admission.campus.phone', $campus->phone)
            ->where('admission.campus.address', $campus->address)
        );
});

test('el seguimiento muestra el estado del documento y su revisión en el historial', function () {
    $admission = Admission::factory()->create();
    $admission->documents()->create([
        'type' => AdmissionDocumentType::Cedula->value,
        'status' => AdmissionDocumentStatus::Validado->value,
        'original_name' => 'cedula.pdf',
        'path' => 'admissions/'.$admission->code.'/cedula.pdf',
        'mime_type' => 'application/pdf',
        'size' => 1024,
    ]);
    $admission->statusHistories()->create([
        'from_status' => AdmissionStatus::Recibida->value,
        'to_status' => AdmissionStatus::Recibida->value,
        'note' => 'Se ha validado tu Cédula de identidad.',
    ]);

    $this->get($admission->trackingUrl(60))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admissions/status')
            ->where('admission.documents.0.status_label', 'Validado')
            ->where('admission.history.0.title', 'Se ha validado tu Cédula de identidad.')
            ->where('admission.history.0.note', null)
        );
});

test('el aspirante puede cargar un documento desde el seguimiento', function () {
    Storage::fake('local');

    $admission = Admission::factory()->create();
    $url = URL::temporarySignedRoute(
        'admissions.documents.store',
        now()->addDay(),
        ['admission' => $admission->code],
    );

    $this->post($url, [
        'type' => 'titulo_bachiller',
        'document' => UploadedFile::fake()->create('titulo.pdf', 120, 'application/pdf'),
    ])->assertRedirect();

    $document = $admission->documents()->firstOrFail();

    expect($document->type)->toBe('titulo_bachiller')
        ->and($document->status)->toBe('pendiente')
        ->and($document->original_name)->toBe('V-'.$admission->id_number.'-admission-titulo_bachiller.pdf')
        ->and($document->path)->toStartWith('admisiones/sede/'.$admission->campus_id.'/V-'.$admission->id_number.'/');

    Storage::disk('local')->assertExists($document->path);

    $document->forceFill([
        'created_at' => now()->subDay(),
        'updated_at' => now(),
    ])->save();

    $this->get($admission->trackingUrl(60))
        ->assertInertia(fn (Assert $page) => $page
            ->where('admission.documents.0.uploaded_at', now()->format('d/m/Y'))
        );
});

test('el expediente acepta documentos de hasta 50 MB', function () {
    Storage::fake('local');

    $admission = Admission::factory()->create();
    $url = URL::temporarySignedRoute(
        'admissions.documents.store',
        now()->addDay(),
        ['admission' => $admission->code],
    );

    $this->post($url, [
        'type' => 'titulo_bachiller',
        'document' => UploadedFile::fake()->create('titulo.pdf', 10240, 'application/pdf'),
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect($admission->documents()->count())->toBe(1);
});

test('el expediente rechaza documentos de más de 50 MB', function () {
    Storage::fake('local');

    $admission = Admission::factory()->create();
    $url = URL::temporarySignedRoute(
        'admissions.documents.store',
        now()->addDay(),
        ['admission' => $admission->code],
    );

    $this->post($url, [
        'type' => 'titulo_bachiller',
        'document' => UploadedFile::fake()->create('titulo.pdf', 51201, 'application/pdf'),
    ])->assertSessionHasErrors([
        'document' => 'El archivo supera el tamaño máximo permitido (50 MB).',
    ]);

    expect($admission->documents()->count())->toBe(0);
});

test('los documentos distintos de la foto solo aceptan archivos PDF', function () {
    Storage::fake('local');

    $admission = Admission::factory()->create();
    $url = URL::temporarySignedRoute(
        'admissions.documents.store',
        now()->addDay(),
        ['admission' => $admission->code],
    );

    $this->post($url, [
        'type' => 'cedula',
        'document' => UploadedFile::fake()->image('cedula.jpg'),
    ])->assertSessionHasErrors([
        'document' => 'El formato del archivo no es válido para este documento.',
    ]);

    expect($admission->documents()->count())->toBe(0);
});

test('los documentos PDF también deben tener extensión PDF', function () {
    Storage::fake('local');

    $admission = Admission::factory()->create();
    $url = URL::temporarySignedRoute(
        'admissions.documents.store',
        now()->addDay(),
        ['admission' => $admission->code],
    );

    $this->post($url, [
        'type' => 'cedula',
        'document' => UploadedFile::fake()->createWithContent('cedula.jpg', "%PDF-1.4\n"),
    ])->assertSessionHasErrors([
        'document' => 'La extensión del archivo no es válida para este documento.',
    ]);

    expect($admission->documents()->count())->toBe(0);
});

test('la fotografía tipo carnet acepta imágenes', function () {
    Storage::fake('local');

    $admission = Admission::factory()->create();
    $url = URL::temporarySignedRoute(
        'admissions.documents.store',
        now()->addDay(),
        ['admission' => $admission->code],
    );

    $this->post($url, [
        'type' => 'foto',
        'document' => UploadedFile::fake()->image('foto.png'),
    ])->assertRedirect();

    $document = $admission->documents()->firstOrFail();

    expect($document->type)->toBe('foto')
        ->and($document->original_name)->toBe('V-'.$admission->id_number.'-admission-foto.png');

    Storage::disk('local')->assertExists($document->path);
});

test('la fotografía tipo carnet no acepta documentos PDF', function () {
    Storage::fake('local');

    $admission = Admission::factory()->create();
    $url = URL::temporarySignedRoute(
        'admissions.documents.store',
        now()->addDay(),
        ['admission' => $admission->code],
    );

    $this->post($url, [
        'type' => 'foto',
        'document' => UploadedFile::fake()->create('foto.pdf', 120, 'application/pdf'),
    ])->assertSessionHasErrors([
        'document' => 'La fotografía tipo carnet debe ser una imagen JPG, JPEG o PNG.',
    ]);

    expect($admission->documents()->count())->toBe(0);
});

test('el rechazo de PHP por tamaño muestra el motivo de la carga fallida', function () {
    $admission = Admission::factory()->create();
    $url = URL::temporarySignedRoute(
        'admissions.documents.store',
        now()->addDay(),
        ['admission' => $admission->code],
    );
    $file = UploadedFile::fake()->create('titulo.pdf');
    $failedUpload = new UploadedFile(
        $file->getPathname(),
        'titulo.pdf',
        'application/pdf',
        UPLOAD_ERR_INI_SIZE,
        true,
    );

    $this->post($url, [
        'type' => 'titulo_bachiller',
        'document' => $failedUpload,
    ])->assertSessionHasErrors([
        'document' => 'El servidor rechazó el archivo porque supera el límite de carga de PHP. Reduce el tamaño del archivo o aumenta upload_max_filesize.',
    ]);
});

test('el fallo al escribir el temporal muestra el motivo de la carga fallida', function () {
    $admission = Admission::factory()->create();
    $url = URL::temporarySignedRoute(
        'admissions.documents.store',
        now()->addDay(),
        ['admission' => $admission->code],
    );
    $file = UploadedFile::fake()->create('titulo.pdf');
    $failedUpload = new UploadedFile(
        $file->getPathname(),
        'titulo.pdf',
        'application/pdf',
        UPLOAD_ERR_CANT_WRITE,
        true,
    );

    $this->post($url, [
        'type' => 'titulo_bachiller',
        'document' => $failedUpload,
    ])->assertSessionHasErrors([
        'document' => 'El servidor no pudo escribir el archivo temporal. Revisa el espacio disponible y los permisos de la carpeta temporal.',
    ]);
});

test('la falta de carpeta temporal muestra el motivo real de la carga fallida', function () {
    $admission = Admission::factory()->create();
    $url = URL::temporarySignedRoute(
        'admissions.documents.store',
        now()->addDay(),
        ['admission' => $admission->code],
    );
    $file = UploadedFile::fake()->create('titulo.pdf');
    $failedUpload = new UploadedFile(
        $file->getPathname(),
        'titulo.pdf',
        'application/pdf',
        UPLOAD_ERR_NO_TMP_DIR,
        true,
    );

    $this->post($url, [
        'type' => 'titulo_bachiller',
        'document' => $failedUpload,
    ])->assertSessionHasErrors([
        'document' => 'El servidor no tiene disponible una carpeta temporal para recibir archivos.',
    ]);
});

test('un documento rechazado eliminado puede cargarse de nuevo sin violar la unicidad', function () {
    Storage::fake('local');

    $admission = Admission::factory()->create([
        'status' => AdmissionStatus::Observada->value,
    ]);

    $oldPath = 'admisiones/sede/1/V-18534451/V-18534451-admission-foto.png';
    Storage::disk('local')->put($oldPath, 'old');

    $existing = $admission->documents()->create([
        'type' => 'foto',
        'status' => AdmissionDocumentStatus::Rechazado->value,
        'original_name' => 'V-18534451-admission-foto.png',
        'path' => $oldPath,
        'mime_type' => 'image/png',
        'size' => 10,
        'reviewed_by' => null,
        'reviewed_at' => now(),
    ]);
    $existing->delete();

    $url = URL::temporarySignedRoute(
        'admissions.documents.store',
        now()->addDay(),
        ['admission' => $admission->code],
    );

    $this->post($url, [
        'type' => 'foto',
        'document' => UploadedFile::fake()->image('foto.png', 400, 400),
    ])->assertRedirect();

    $document = $admission->documents()->where('type', 'foto')->first();

    expect($document)->not->toBeNull()
        ->and($document->status)->toBe('pendiente')
        ->and($document->deleted_at)->toBeNull();
});

test('no se pueden cargar documentos en una solicitud cerrada', function () {
    Storage::fake('local');

    $admission = Admission::factory()->create([
        'status' => AdmissionStatus::Rechazada->value,
    ]);

    $url = URL::temporarySignedRoute(
        'admissions.documents.store',
        now()->addDay(),
        ['admission' => $admission->code],
    );

    $this->post($url, [
        'type' => 'cedula',
        'document' => UploadedFile::fake()->create('cedula.pdf', 120, 'application/pdf'),
    ])->assertSessionHasErrors('document');

    expect($admission->documents()->count())->toBe(0);
});

test('el aspirante can delete un documento para reemplazarlo', function () {
    Storage::fake('local');

    $admission = Admission::factory()->create();
    $path = 'admissions/'.$admission->code.'/cedula.pdf';

    Storage::disk('local')->put($path, 'contenido');

    $document = $admission->documents()->create([
        'type' => 'cedula',
        'status' => 'pendiente',
        'original_name' => 'cedula.pdf',
        'path' => $path,
        'mime_type' => 'application/pdf',
        'size' => 9,
    ]);

    $url = URL::temporarySignedRoute(
        'admissions.documents.destroy',
        now()->addDay(),
        ['admission' => $admission->code, 'document' => $document->id],
    );

    $this->delete($url)->assertRedirect();

    expect($admission->documents()->count())->toBe(0);
    Storage::disk('local')->assertMissing($path);

    $log = DB::table('system_logs')
        ->where('message', 'Documento de admisión/estudiante eliminado de inmediato')
        ->latest('id')
        ->first();

    expect($log)->not->toBeNull();

    $context = json_decode((string) $log->context, true);

    expect($context['actor'])->toBe('Aspirante (enlace de seguimiento)')
        ->and($context['actor_id'])->toBeNull()
        ->and($context['admission_id'])->toBe($admission->id)
        ->and($context['national_id'])->toBe($admission->formattedIdNumber())
        ->and($context['applicant_name'])->toBe($admission->fullName())
        ->and($context['document_type'])->toBe('Cédula de identidad')
        ->and($context['path'])->toBe($path)
        ->and($context['disk'])->toBe('local');
});

test('la solicitud convertida muestra el acceso del estudiante en el seguimiento', function () {
    $user = User::factory()->create([
        'name' => 'María Rodríguez',
        'email' => 'maria.estudiante@example.com',
        'must_change_password' => true,
    ]);
    StudentProfile::factory()->create([
        'user_id' => $user->id,
        'student_code' => 'EST-2027-001',
    ]);

    $admission = Admission::factory()->create([
        'status' => AdmissionStatus::Convertida->value,
        'converted_user_id' => $user->id,
        'converted_at' => now(),
    ]);

    $this->get($admission->trackingUrl(60))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admissions/status')
            ->where('admission.status', AdmissionStatus::Convertida->value)
            ->where('admission.student.student_code', 'EST-2027-001')
            ->where('admission.student.email', 'maria.estudiante@example.com')
            ->where('admission.student.career', $admission->career?->name)
            ->where('admission.student.period_year', $admission->period_year)
            ->where('admission.student.login_url', route('login'))
            ->missing('admission.student.initial_password')
        );
});

test('una solicitud sin convertir no expone datos de acceso', function () {
    $admission = Admission::factory()->create();

    $this->get($admission->trackingUrl(60))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admissions/status')
            ->where('admission.student', null)
        );
});

test('el seguimiento nunca expone la contraseña inicial', function () {
    $user = User::factory()->create(['must_change_password' => true]);
    StudentProfile::factory()->create(['user_id' => $user->id]);
    $admission = Admission::factory()->create([
        'status' => AdmissionStatus::Convertida->value,
        'converted_user_id' => $user->id,
    ]);

    $this->get($admission->trackingUrl(60))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admissions/status')
            ->missing('admission.student.initial_password')
        );
});

test('la preinscripción requiere un núcleo activo', function () {
    Mail::fake();
    Storage::fake('local');
    $this->travelTo(Carbon::parse('2026-11-02T08:00:00-04:00'));

    $career = offeredCareer();

    $this->post(route('admissions.store'), validAdmissionPayload($career, ['campus_id' => null]))
        ->assertSessionHasErrors('campus_id');

    $this->post(route('admissions.store'), validAdmissionPayload($career, ['campus_id' => 99999]))
        ->assertSessionHasErrors('campus_id');

    expect(Admission::query()->count())->toBe(0);
});

test('la preinscripción rechaza un núcleo inactivo', function () {
    Mail::fake();
    Storage::fake('local');
    $this->travelTo(Carbon::parse('2026-11-02T08:00:00-04:00'));

    $career = offeredCareer();
    Campus::query()->findOrFail(1)->update(['is_active' => false]);

    $this->post(route('admissions.store'), validAdmissionPayload($career, ['campus_id' => 1]))
        ->assertSessionHasErrors('campus_id');

    expect(Admission::query()->count())->toBe(0);
});

test('la carrera debe pertenecer al núcleo elegido', function () {
    Mail::fake();
    Storage::fake('local');
    $this->travelTo(Carbon::parse('2026-11-02T08:00:00-04:00'));

    $other = Campus::create([
        'code' => 'XX',
        'name' => 'Otro',
        'full_name' => 'Otro Núcleo',
        'slug' => 'otro-nucleo',
        'is_active' => true,
    ]);
    $career = offeredCareer(['campus_id' => $other->id]);

    $this->post(route('admissions.store'), validAdmissionPayload($career, ['campus_id' => 1]))
        ->assertSessionHasErrors('career_id');

    expect(Admission::query()->count())->toBe(0);
});

test('la geografía residencial debe ser coherente', function () {
    Mail::fake();
    Storage::fake('local');
    $this->travelTo(Carbon::parse('2026-11-02T08:00:00-04:00'));

    $career = offeredCareer();

    $estadoA = State::create(['name' => 'State A', 'code' => 'A']);
    $estadoB = State::create(['name' => 'State B', 'code' => 'B']);
    $municipioA = Municipality::create(['state_id' => $estadoA->id, 'name' => 'Municipality A', 'code' => 'MA']);
    $municipioB = Municipality::create(['state_id' => $estadoB->id, 'name' => 'Municipality B', 'code' => 'MB']);
    $parroquiaA = Parish::create(['municipality_id' => $municipioA->id, 'name' => 'Parish A', 'code' => 'PA']);
    $parroquiaB = Parish::create(['municipality_id' => $municipioB->id, 'name' => 'Parish B', 'code' => 'PB']);

    $payload = validAdmissionPayload($career, [
        'campus_id' => 1,
        'state_id' => $estadoA->id,
        'municipality_id' => $municipioA->id,
        'parish_id' => $parroquiaA->id,
    ]);

    // Municipality not belonging to the selected state. | Municipality que no pertenece al estado seleccionado.
    $this->post(route('admissions.store'), [...$payload, 'municipality_id' => $municipioB->id])
        ->assertSessionHasErrors('municipality_id');

    // Parish not belonging to the selected municipality. | Parish que no pertenece al municipio seleccionado.
    $this->post(route('admissions.store'), [...$payload, 'parish_id' => $parroquiaB->id])
        ->assertSessionHasErrors('parish_id');

    expect(Admission::query()->count())->toBe(0);
});

test('la dirección se guarda como "{Detalle}, {Parroquia}, {Estado}, {Municipio}"', function () {
    Mail::fake();
    Storage::fake('local');
    $this->travelTo(Carbon::parse('2026-11-02T08:00:00-04:00'));

    $career = offeredCareer(['campus_id' => 1]);

    $state = State::query()->where('name', 'La Guaira')->firstOrFail();
    $municipality = Municipality::query()
        ->where('state_id', $state->id)
        ->where('name', 'Vargas')
        ->firstOrFail();
    $parishModel = Parish::query()->firstOrCreate(
        ['municipality_id' => $municipality->id, 'name' => 'Catia La Mar'],
        ['code' => 'CL'],
    );

    $detail = 'Av. Atlántida, Sector Playa Verde, Calle 3, Casa 12';

    $this->post(route('admissions.store'), validAdmissionPayload($career, [
        'campus_id' => 1,
        'state_id' => $state->id,
        'municipality_id' => $municipality->id,
        'parish_id' => $parishModel->id,
        'address_detail' => '',
        'address' => $detail,
    ]))->assertSessionHasNoErrors();

    $admission = Admission::query()->firstOrFail();

    expect($admission->address)
        ->toBe($detail.', Catia La Mar, La Guaira, Vargas');
});

test('no se duplica la parroquia o el estado ya escritos al final del detalle', function () {
    Mail::fake();
    Storage::fake('local');
    $this->travelTo(Carbon::parse('2026-11-02T08:00:00-04:00'));

    $career = offeredCareer(['campus_id' => 1]);

    $state = State::query()->where('name', 'La Guaira')->firstOrFail();
    $municipality = Municipality::query()
        ->where('state_id', $state->id)
        ->where('name', 'Vargas')
        ->firstOrFail();
    $parishModel = Parish::query()->firstOrCreate(
        ['municipality_id' => $municipality->id, 'name' => 'Catia La Mar'],
        ['code' => 'CL'],
    );

    $this->post(route('admissions.store'), validAdmissionPayload($career, [
        'campus_id' => 1,
        'state_id' => $state->id,
        'municipality_id' => $municipality->id,
        'parish_id' => $parishModel->id,
        'address' => 'Av. Álamo, Sector El Teleférico, Calle Real, Casa N.º 14, Catia La Mar, La Guaira, Vargas',
    ]))->assertSessionHasNoErrors();

    $admission = Admission::query()->firstOrFail();

    expect($admission->address)
        ->toBe('Av. Álamo, Sector El Teleférico, Calle Real, Casa N.º 14, Catia La Mar, La Guaira, Vargas');
});

test('la residencia puede diferir del núcleo y la dirección se compone con el formato oficial', function () {
    Mail::fake();
    Storage::fake('local');
    $this->travelTo(Carbon::parse('2026-11-02T08:00:00-04:00'));

    $career = offeredCareer(['campus_id' => 1]);

    $state = State::create(['name' => 'Miranda Capital', 'code' => 'MC']);
    $municipality = Municipality::create(['state_id' => $state->id, 'name' => 'Guaicaipuro', 'code' => 'GU']);
    $parish = Parish::create(['municipality_id' => $municipality->id, 'name' => 'Los Teques', 'code' => 'LT']);

    $this->post(route('admissions.store'), validAdmissionPayload($career, [
        'campus_id' => 1,
        'state_id' => $state->id,
        'municipality_id' => $municipality->id,
        'parish_id' => $parish->id,
        'address_detail' => 'Urbanización Los Pinos Calle 3',
        'address' => 'texto libre que no debe usarse',
    ]))->assertSessionHasNoErrors();

    $admission = Admission::query()->firstOrFail();

    expect($admission->address)
        ->toBe('Urbanización Los Pinos Calle 3, Los Teques, Miranda Capital, Guaicaipuro')
        ->and($admission->campus_id)->toBe(1)
        ->and($admission->getAttributes())->not->toHaveKey('address_detail')
        ->and($admission->getAttributes())->not->toHaveKey('state_id')
        ->and($admission->getAttributes())->not->toHaveKey('municipality_id')
        ->and($admission->getAttributes())->not->toHaveKey('parish_id');
});

test('admission submission respects the documents storage mode selector (local, b2, both)', function (string $mode) {
    Mail::fake();
    Storage::fake('local');
    Storage::fake('b2_documents');
    $this->travelTo(Carbon::parse('2026-11-02T08:00:00-04:00'));

    SystemSetting::set('documents_storage_mode', $mode, 'storage');
    SystemSetting::set('documents_storage_mode_explicit', 'true', 'storage');

    $career = offeredCareer();

    $this->post(route('admissions.store'), validAdmissionPayload($career))->assertSessionHasNoErrors();

    $admission = Admission::query()->latest('id')->firstOrFail();
    $localPath = 'admisiones/sede/'.($admission->campus_id ?? 1).'/V-18765432';

    if ($mode === 'local') {
        Storage::disk('local')->assertExists($localPath);
        expect(Storage::disk('b2_documents')->allFiles())->toBeEmpty();
    }

    if ($mode === 'b2') {
        // EN: In B2 mode no admission folder/files must be created on local storage.
        // ES: En modo B2 no debe crearse carpeta/archivos de admisión en almacenamiento local.
        Storage::disk('local')->assertMissing($localPath);
        expect(Storage::disk('local')->allFiles())->toBeEmpty();
    }

    if ($mode === 'both') {
        // EN: Both mode keeps local folder; S3 has no empty directory object (files are written on upload).
        // ES: Modo ambos conserva carpeta local; S3 no crea objeto de carpeta vacía (los archivos se escriben al subir).
        Storage::disk('local')->assertExists($localPath);
    }
})->with(['local', 'b2', 'both']);

test('la preinscripción normaliza nombres a Title Case y correo a minúsculas', function () {
    $this->travelTo(Carbon::parse('2026-11-02T08:00:00-04:00'));
    $career = offeredCareer();

    $response = $this->post(route('admissions.store'), validAdmissionPayload($career, [
        'first_name' => 'kleider keith',
        'last_name' => 'rosamilia pérez',
        'email' => 'KLEIDER6@GMAIL.COM',
    ]));

    $admission = Admission::query()->latest('id')->firstOrFail();
    $response->assertRedirect($admission->trackingUrl());

    expect($admission->first_name)->toBe('Kleider Keith')
        ->and($admission->last_name)->toBe('Rosamilia Pérez')
        ->and($admission->email)->toBe('kleider6@gmail.com');
});

test('la preinscripción rechaza un promedio de bachillerato mayor a 20', function () {
    $this->travelTo(Carbon::parse('2026-11-02T08:00:00-04:00'));
    $career = offeredCareer();

    $this->post(route('admissions.store'), validAdmissionPayload($career, [
        'high_school_average' => 20.01,
    ]))->assertSessionHasErrors('high_school_average');
});

test('la preinscripción rechaza un promedio de bachillerato menor a 0', function () {
    $this->travelTo(Carbon::parse('2026-11-02T08:00:00-04:00'));
    $career = offeredCareer();

    $this->post(route('admissions.store'), validAdmissionPayload($career, [
        'high_school_average' => -1,
    ]))->assertSessionHasErrors('high_school_average');
});
