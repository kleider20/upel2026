<?php

use App\Models\AdmissionWindowSetting;
use App\Models\Career;
use App\Models\CareerOffering;
use App\Models\ProfessorProfile;
use App\Models\Subject;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

test('the landing page se renderiza con las inscripciones cerradas antes de noviembre', function () {
    $this->travelTo(Carbon::parse('2026-10-24T12:00:00-04:00'));

    $response = $this->get(route('landing'));

    $response
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('landing/index')
            ->where('canRegister', false)
            ->where('canEnroll', false)
            ->where('preEnrollmentOpensAt', '2026-11-02T08:00:00-04:00')
            ->where('enrollmentOpensAt', '2027-01-12T08:00:00-04:00')
            ->where('graduationDate', '2026-12-12T09:00:00-04:00')
        );
});

test('the landing page habilita las preinscripciones desde el 2 de noviembre', function () {
    $this->travelTo(Carbon::parse('2026-11-02T08:00:00-04:00'));

    $response = $this->get(route('landing'));

    $response
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('landing/index')
            ->where('canRegister', true)
            ->where('canEnroll', false)
        );
});

test('the landing page informa de la fecha de cierre cuando la preinscripción ya terminó', function () {
    $this->travelTo(Carbon::parse('2027-01-13T10:00:00-04:00'));

    $this->get(route('landing'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('landing/index')
            ->where('canRegister', false)
            ->where('preEnrollmentStatus', 'after')
            ->where('preEnrollmentClosesAt', '2027-01-12T23:59:59-04:00')
        );
});

test('the landing page refleja el cierre manual de las preinscripciones', function () {
    AdmissionWindowSetting::current()->update([
        'mode' => AdmissionWindowSetting::MODE_CLOSED,
    ]);

    $this->travelTo(Carbon::parse('2026-11-10T10:00:00-04:00'));

    $this->get(route('landing'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canRegister', false)
            ->where('preEnrollmentStatus', 'manual')
        );
});

test('the landing page habilita la inscripción regular desde enero de 2027', function () {
    $this->travelTo(Carbon::parse('2027-01-12T08:00:00-04:00'));

    $response = $this->get(route('landing'));

    $response
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('landing/index')
            ->where('canRegister', true)
            ->where('canEnroll', true)
        );
});

test('the landing page solo lista carreras con ofertas académicas activas', function () {
    $offered = Career::factory()->create([
        'name' => 'Educación Primaria',
        'code' => 'EDPRI',
        'description' => 'Formación para acompañar el desarrollo integral de niños y niñas en la etapa primaria, con herramientas didácticas innovadoras.',
        'degree' => 'Licenciatura',
        'icon' => '📚',
        'duration_periods' => 8,
    ]);

    CareerOffering::factory()->for($offered)->create([
        'modality' => 'online',
        'is_active' => true,
    ]);
    CareerOffering::factory()->for($offered)->create([
        'modality' => 'presencial',
        'is_active' => true,
    ]);

    // Active career with no registered offers. | Carrera activa sin ofertas registradas.
    Career::factory()->create(['name' => 'Carrera sin oferta', 'code' => 'SINOFR']);

    // Active career whose offers are disabled. | Carrera activa cuyas ofertas están desactivadas.
    $withInactiveOffer = Career::factory()->create([
        'name' => 'Carrera con oferta inactiva',
        'code' => 'OFIACT',
    ]);
    CareerOffering::factory()->for($withInactiveOffer)->create([
        'is_active' => false,
    ]);

    // Disabled career even with an active offer. | Carrera desactivada aunque tenga oferta activa.
    $inactiveCareer = Career::factory()->create([
        'name' => 'Carrera desactivada',
        'code' => 'DESACT',
        'is_active' => false,
    ]);
    CareerOffering::factory()->for($inactiveCareer)->create([
        'is_active' => true,
    ]);

    $this->get(route('landing'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('landing/index')
            ->has('careers', 1)
            ->where('careers.0.code', 'EDPRI')
            ->where('careers.0.degree', 'Licenciatura')
            ->where('careers.0.icon', '📚')
            ->where('careers.0.duration', '4 años')
            ->where('careers.0.modality', 'mixta')
            ->where('careers.0.show_url', route('careers.show', ['career' => 'EDPRI']))
        );
});

test('the landing page usa la modalidad de la única oferta activa de una carrera', function () {
    $career = Career::factory()->create([
        'name' => 'Lengua y Literatura',
        'code' => 'LENLI',
        'modality' => 'presencial',
    ]);

    CareerOffering::factory()->for($career)->create([
        'modality' => 'online',
        'is_active' => true,
    ]);

    $this->get(route('landing'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('landing/index')
            ->has('careers', 1)
            ->where('careers.0.modality', 'online')
        );
});

test('la página pública de una carrera muestra su pensum agrupado por período', function () {
    $career = Career::factory()->create([
        'name' => 'Educación Primaria',
        'code' => 'EDPRI',
        'degree' => 'Licenciatura',
        'icon' => '📚',
        'modality' => 'presencial',
        'duration_periods' => 8,
    ]);

    CareerOffering::factory()->for($career)->create([
        'modality' => 'online',
        'schedule' => 'lunes_viernes',
        'shift' => 'diurno',
        'is_active' => true,
    ]);

    Subject::factory()->for($career)->create([
        'name' => 'Didáctica General',
        'code' => 'DID-101',
        'period' => 1,
        'credits' => 4,
        'is_active' => true,
    ]);
    Subject::factory()->for($career)->create([
        'name' => 'Psicología del Desarrollo',
        'code' => 'PSI-101',
        'period' => 1,
        'credits' => 3,
        'is_active' => true,
    ]);
    Subject::factory()->for($career)->create([
        'name' => 'Currículo',
        'code' => 'CUR-201',
        'period' => 2,
        'credits' => 5,
        'is_active' => true,
    ]);
    Subject::factory()->for($career)->create([
        'name' => 'Materia inactiva',
        'code' => 'INA-101',
        'period' => 3,
        'credits' => 2,
        'is_active' => false,
    ]);

    $this->get(route('careers.show', ['career' => 'EDPRI']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('landing/career')
            ->where('career.name', 'Educación Primaria')
            ->where('career.degree', 'Licenciatura')
            ->where('career.icon', '📚')
            ->where('career.duration', '4 años')
            ->where('career.modality', 'online')
            ->where('career.subjects_count', 3)
            ->where('career.credits_total', 12)
            ->has('career.offerings', 1)
            ->where('career.offerings.0.modality_label', 'Online')
            ->where('career.offerings.0.schedule_label', 'Lunes a viernes')
            ->has('curricula', 2)
            ->where('curricula.0.period', 1)
            ->where('curricula.0.label', 'I')
            ->where('curricula.0.credits', 7)
            ->has('curricula.0.subjects', 2)
            ->where('curricula.1.period', 2)
            ->where('curricula.1.credits', 5)
        );
});

test('la página pública de una carrera muestra los bloques de libre elección del plan base', function () {
    $career = Career::factory()->create([
        'code' => 'EDPRI',
        'modality' => 'presencial',
    ]);

    Subject::factory()->for($career)->create([
        'name' => 'Didáctica General',
        'code' => 'DID-101',
        'period' => 1,
        'component' => 'CFD',
        'type' => 'UNCO',
        'is_active' => true,
    ]);
    Subject::factory()->for($career)->create([
        'name' => 'Uncle Del Componente De Formación Contextualizada',
        'code' => 'EDPRI-UNCLE-101',
        'period' => 1,
        'component' => 'CFC',
        'type' => 'UNCLE',
        'is_elective_slot' => true,
        'credits' => 2,
        'theory_hours' => 2,
        'practice_hours' => 4,
        'is_active' => true,
    ]);
    Subject::factory()->for($career)->create([
        'name' => 'Educación Alimentaria y Nutrición',
        'code' => 'EAN-PA1ONLINEUNCLE',
        'period' => 1,
        'component' => 'CFC',
        'type' => 'UNCLE',
        'credits' => 2,
        'is_active' => true,
    ]);

    $this->get(route('careers.show', ['career' => 'EDPRI']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('landing/career')
            ->has('curricula.0.subjects', 2)
            ->where('curricula.0.subjects.0.name', 'Didáctica General')
            ->where('curricula.0.subjects.0.code', 'DID-101')
            ->where('curricula.0.subjects.0.is_elective_slot', false)
            ->where('curricula.0.subjects.1.name', 'Uncle Del Componente De Formación Contextualizada')
            ->where('curricula.0.subjects.1.code', '')
            ->where('curricula.0.subjects.1.is_elective_slot', true)
        );
});

test('the landing page pública de una carrera inactiva responde 404', function () {
    Career::factory()->create([
        'code' => 'INACT',
        'is_active' => false,
    ]);

    $this->get(route('careers.show', ['career' => 'INACT']))
        ->assertNotFound();
});

test('the landing page publica el claustro registrado en la base de datos', function () {
    $doctor = ProfessorProfile::factory()->create([
        'employee_code' => 'PROF-001',
        'department' => 'Educación',
        'academic_title' => 'Doctora en Educación',
        'position' => 'Decana de Postgrado',
        'bio' => 'Doctora en Educación con 22 años de experiencia en formación avanzada y gestión académica.',
        'photo_path' => 'professors/carmen.jpg',
    ]);

    ProfessorProfile::factory()->create([
        'employee_code' => 'PROF-002',
        'department' => 'Pedagogía',
        'academic_title' => 'Magíster en Educación',
    ]);

    $this->get(route('landing'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('landing/index')
            ->has('teachers', 2)
            ->where('teachers.0.name', $doctor->user->name)
            ->where('teachers.0.role', 'Decana de Postgrado')
            ->where('teachers.0.bio', 'Doctora en Educación con 22 años de experiencia en formación avanzada y gestión académica.')
            ->where('teachers.0.email', $doctor->user->email)
            ->where('teachers.0.avatar_url', '/storage/professors/carmen.jpg')
            ->where('teachers.1.role', 'Magíster en Educación')
            ->where('teachers.1.bio', 'Docente del departamento de Pedagogía de la UPEL.')
            ->where('teachers.1.avatar_url', null)
        );
});
