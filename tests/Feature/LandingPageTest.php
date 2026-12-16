<?php

use App\Models\AdmissionWindowSetting;
use App\Models\Campus;
use App\Models\Career;
use App\Models\CareerOffering;
use App\Models\Course;
use App\Models\NewsPost;
use App\Models\ProfessorProfile;
use App\Models\StudentProfile;
use App\Models\Subject;
use App\Services\CampusContextResolver;
use Database\Seeders\Careers\AcademicSeeder;
use Database\Seeders\Core\RolePermissionSeeder;
use Database\Seeders\CourseSeeder;
use Database\Seeders\CurriculaSeeder;
use Database\Seeders\News\NewsPostSeeder;
use Database\Seeders\ProfessorsSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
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

test('las cuatro carreras públicas muestran 53 unidades y 205 créditos en su pensum base', function (string $careerCode, string $careerName) {
    Career::factory()->create([
        'code' => $careerCode,
        'name' => $careerName,
    ]);

    $this->seed(CurriculaSeeder::class);

    $this->get(route('careers.show', ['career' => $careerCode]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('landing/career')
            ->where('career.code', $careerCode)
            ->where('career.subjects_count', 53)
            ->where('career.credits_total', 205)
            ->has('curricula', 8)
            ->where('curricula.7.credits', 23)
            ->where('curricula', function ($curricula): bool {
                $subjects = collect($curricula)->flatMap(
                    static fn (array $period): array => $period['subjects'],
                );

                return $subjects->count() === 53
                    && $subjects->where('is_elective_slot', true)->count() === 14
                    && $subjects->where('type', 'UNCLE')->where('is_elective_slot', false)->isEmpty();
            }));
})->with([
    'Educación Primaria' => ['EDPRI', 'Educación Primaria'],
    'Geografía e Historia' => ['GEHIS', 'Geografía e Historia'],
    'Educación Especial' => ['EDESP', 'Educación Especial'],
    'Lengua y Literatura' => ['LENLI', 'Lengua y Literatura'],
]);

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

test('the landing page shares the master campus and the active campus selector', function () {
    $this->get(route('landing'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('landing/index')
            ->where('masterCampus.code', 'RECT-00')
            ->where('masterCampus.name', 'Rectorado UPEL')
            ->where('masterCampus.full_name', 'Universidad Pedagógica Experimental Libertador · Rectorado')
            ->where('masterCampus.address', 'Av. Sucre, Parque del Oeste, Catia, Caracas, Distrito Capital, Venezuela')
            ->where('masterCampus.phone', '+58 (212) 860-5000')
            ->where('masterCampus.contact_email', 'admision@upel.edu.ve')
            ->where('masterCampus.schedule', 'Lunes a viernes · 8:00 AM - 4:00 PM')
            ->has('campuses', 9)
            ->where('campuses.0.code', 'LG-01')
            ->where('campuses.0.state', 'La Guaira')
            ->where('campuses.0.municipality', 'Vargas')
            ->where('campuses.0.parish', 'Macuto')
            ->where('campuses.0.display_label', 'La Guaira - Extensión Académica Macuto')
            ->where('campuses', fn ($campuses) => collect($campuses)->every(
                fn (array $campus): bool => $campus['code'] !== 'RECT-00'
                    && $campus['display_label'] === $campus['state'].' - '.$campus['name'],
            )));
});

test('only one campus can be marked as the master campus', function () {
    $master = Campus::master();

    expect($master)->not->toBeNull()
        ->and($master->code)->toBe('RECT-00')
        ->and($master->is_master)->toBeTrue();

    $other = Campus::query()->where('code', 'LG-01')->firstOrFail();
    $other->update(['is_master' => true]);

    expect($other->fresh()->is_master)->toBeTrue()
        ->and($master->fresh()->is_master)->toBeFalse()
        ->and(Campus::query()->where('is_master', true)->count())->toBe(1);
});

test('el directorio público de sedes comparte el layout de la landing', function () {
    $this->get(route('campuses.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('campuses/index')
            ->where('masterCampus.code', 'RECT-00')
            ->has('campuses', 9)
            ->where('campuses', fn ($campuses) => collect($campuses)->every(
                fn (array $campus): bool => $campus['code'] !== 'RECT-00'
                    && isset($campus['slug'], $campus['display_label'], $campus['state']),
            )));
});

test('la sede guardada en la cookie se preselecciona sin query params', function () {
    $campus = Campus::query()->where('code', 'LG-01')->firstOrFail();

    $this->withUnencryptedCookie('upel_selected_campus', (string) $campus->id)
        ->get(route('landing'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('landing/index')
            ->where('initialCampusId', $campus->id));

    $this->withUnencryptedCookie('upel_selected_campus', (string) $campus->id)
        ->get(route('campuses.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('campuses/index')
            ->where('initialCampusId', $campus->id));

    $master = Campus::master();

    $this->withUnencryptedCookie('upel_selected_campus', (string) $master->id)
        ->get(route('landing'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('landing/index')
            ->where('initialCampusId', null));
});

test('the landing page exposes campus ids and global flags for dynamic filtering', function () {
    app(CampusContextResolver::class)->seeAll();

    $campus = Campus::query()->where('code', 'LG-01')->firstOrFail();

    $localCareer = Career::factory()->create([
        'code' => 'FILT01',
        'campus_id' => $campus->id,
    ]);
    CareerOffering::factory()->for($localCareer)->create([
        'campus_id' => $campus->id,
        'is_active' => true,
    ]);

    $globalCareer = Career::factory()->create([
        'code' => 'FILT02',
        'campus_id' => null,
    ]);
    CareerOffering::factory()->for($globalCareer)->create([
        'campus_id' => null,
        'is_active' => true,
    ]);

    Course::factory()->create([
        'name' => 'Curso de sede',
        'campus_id' => $campus->id,
        'audience' => 'publico',
        'is_active' => true,
    ]);
    Course::factory()->create([
        'name' => 'Curso global',
        'campus_id' => null,
        'audience' => 'publico',
        'is_active' => true,
    ]);

    ProfessorProfile::factory()->create(['campus_id' => $campus->id]);
    ProfessorProfile::factory()->create(['campus_id' => null]);

    NewsPost::factory()->create([
        'campus_id' => $campus->id,
        'date' => now()->subDay()->toDateString(),
    ]);
    NewsPost::factory()->create([
        'campus_id' => null,
        'date' => now()->subDay()->toDateString(),
    ]);

    $this->get(route('landing'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('landing/index')
            ->where('careers', fn ($items) => collect($items)->contains(
                fn (array $career): bool => $career['code'] === 'FILT01'
                    && $career['campus_id'] === $campus->id
                    && $career['is_global'] === false,
            ) && collect($items)->contains(
                fn (array $career): bool => $career['code'] === 'FILT02'
                    && $career['campus_id'] === null
                    && $career['is_global'] === true,
            ))
            ->where('courses', fn ($items) => collect($items)->contains(
                fn (array $course): bool => $course['name'] === 'Curso de sede'
                    && $course['campus_id'] === $campus->id
                    && $course['is_global'] === false,
            ) && collect($items)->contains(
                fn (array $course): bool => $course['name'] === 'Curso global'
                    && $course['campus_id'] === null
                    && $course['is_global'] === true,
            ))
            ->where('teachers', fn ($items) => collect($items)->contains(
                fn (array $teacher): bool => $teacher['campus_id'] === $campus->id
                    && $teacher['is_global'] === false,
            ) && collect($items)->contains(
                fn (array $teacher): bool => $teacher['campus_id'] === null
                    && $teacher['is_global'] === true,
            ))
            ->where('newsPosts', fn ($items) => collect($items)->contains(
                fn (array $post): bool => $post['campus_id'] === $campus->id
                    && $post['is_global'] === false,
            ) && collect($items)->contains(
                fn (array $post): bool => $post['campus_id'] === null
                    && $post['is_global'] === true,
            ))
        );
});

test('una sede sin datos no mezcla los registros demo de La Guaira', function () {
    $this->seed(AcademicSeeder::class);
    $this->seed(CurriculaSeeder::class);
    $this->seed(CourseSeeder::class);
    $this->seed(RolePermissionSeeder::class);
    $this->seed(ProfessorsSeeder::class);
    $this->seed(NewsPostSeeder::class);

    $laGuaira = Campus::query()->where('code', 'LG-01')->firstOrFail();
    $aragua = Campus::query()->where('code', 'IPMAR-01')->firstOrFail();

    // EN: The demo seeders assign every record to LG-01.
    // ES: Los seeders demo asignan cada registro a LG-01.
    expect(Career::query()->where('campus_id', $laGuaira->id)->count())->toBe(11)
        ->and(Course::query()->where('campus_id', $laGuaira->id)->exists())->toBeTrue()
        ->and(ProfessorProfile::query()->where('campus_id', $laGuaira->id)->count())->toBe(7)
        ->and(NewsPost::query()->where('campus_id', $laGuaira->id)->count())->toBe(6);

    // EN: Strict filter by campus_id: Aragua matches none of the La Guaira records.
    // ES: Filtro estricto por campus_id: Aragua no coincide con ningún registro de La Guaira.
    $onlyLaGuaira = static function ($items) use ($laGuaira, $aragua): bool {
        $items = collect($items);

        return $items->isNotEmpty()
            && $items->every(
                static fn (array $item): bool => $item['campus_id'] === $laGuaira->id,
            )
            && $items->where('campus_id', $aragua->id)->isEmpty();
    };

    $this->get(route('landing'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('landing/index')
            ->where('careers', $onlyLaGuaira)
            ->where('courses', $onlyLaGuaira)
            ->where('teachers', $onlyLaGuaira)
            ->where('newsPosts', $onlyLaGuaira)
        );
});

test('la página de una carrera incluye a La Guaira en sus sedes ofertantes', function () {
    $laGuaira = Campus::query()->where('code', 'LG-01')->firstOrFail();

    $career = Career::factory()->create([
        'code' => 'EDPRI',
        'name' => 'Educación Primaria',
        'campus_id' => $laGuaira->id,
    ]);

    CareerOffering::factory()->for($career)->create([
        'campus_id' => $laGuaira->id,
        'modality' => 'presencial',
        'schedule' => 'lunes_viernes',
        'shift' => 'diurno',
        'is_active' => true,
    ]);
    CareerOffering::factory()->for($career)->create([
        'campus_id' => $laGuaira->id,
        'modality' => 'online',
        'schedule' => 'sabatino',
        'shift' => 'diurno',
        'is_active' => true,
    ]);

    $this->get(route('careers.show', ['career' => 'EDPRI']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('landing/career')
            ->has('offeringCampuses', 1)
            ->where('offeringCampuses.0.id', $laGuaira->id)
            ->where('offeringCampuses.0.code', 'LG-01')
            ->where('offeringCampuses.0.name', 'Extensión Académica Macuto')
            ->where('offeringCampuses.0.slug', 'la-guaira-macuto')
            ->where('offeringCampuses.0.state_name', 'La Guaira')
            ->where('offeringCampuses.0.display_label', 'La Guaira - Extensión Académica Macuto')
            ->has('offeringCampuses.0.offerings', 2)
            ->where('offeringCampuses.0.offerings.0.modality_label', 'Presencial')
            ->where('offeringCampuses.0.offerings.1.modality_label', 'Online')
        );
});

test('la landing muestra estadisticas institucionales reales globales y por nucleo', function (): void {
    Cache::flush();

    $campusA = Campus::query()->create([
        'code' => 'TST-01',
        'name' => 'Nucleo Prueba A',
        'full_name' => 'Nucleo Prueba A',
        'slug' => 'nucleo-prueba-a',
        'is_active' => true,
        'is_master' => false,
    ]);
    $campusB = Campus::query()->create([
        'code' => 'TST-02',
        'name' => 'Nucleo Prueba B',
        'full_name' => 'Nucleo Prueba B',
        'slug' => 'nucleo-prueba-b',
        'is_active' => true,
        'is_master' => false,
    ]);
    Campus::query()->create([
        'code' => 'TST-03',
        'name' => 'Nucleo Inactivo',
        'full_name' => 'Nucleo Inactivo',
        'slug' => 'nucleo-inactivo',
        'is_active' => false,
        'is_master' => false,
    ]);

    $career = Career::factory()->create(['campus_id' => $campusA->id]);

    // EN: Graduates / ES: Egresados.
    StudentProfile::factory()->count(2)->create(['campus_id' => $campusA->id, 'career_id' => $career->id, 'status' => 'egresado']);
    StudentProfile::factory()->create(['campus_id' => $campusB->id, 'career_id' => $career->id, 'status' => 'egresado']);

    // EN: Active students / ES: Estudiantes activos.
    StudentProfile::factory()->count(3)->create(['campus_id' => $campusA->id, 'career_id' => $career->id, 'status' => 'activo']);
    StudentProfile::factory()->create(['campus_id' => $campusB->id, 'career_id' => $career->id, 'status' => 'activo']);

    // EN: Non-active student should not be counted as active. / ES: Un estudiante no activo no debe contarse como activo.
    StudentProfile::factory()->create(['campus_id' => $campusA->id, 'career_id' => $career->id, 'status' => 'suspendido']);

    // EN: Professors / ES: Profesores.
    ProfessorProfile::factory()->count(4)->create(['campus_id' => $campusA->id]);
    ProfessorProfile::factory()->count(2)->create(['campus_id' => $campusB->id]);

    $activeCampuses = Campus::query()->where('is_active', true)->count();

    $this->get(route('landing'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('landing/index')
            ->where('institutionalStats.global.graduates', 3)
            ->where('institutionalStats.global.active_students', 4)
            ->where('institutionalStats.global.professors', 6)
            ->where('institutionalStats.global.campuses', $activeCampuses)
            ->where("institutionalStats.by_campus.{$campusA->id}.graduates", 2)
            ->where("institutionalStats.by_campus.{$campusA->id}.active_students", 3)
            ->where("institutionalStats.by_campus.{$campusA->id}.professors", 4)
            ->where("institutionalStats.by_campus.{$campusA->id}.campuses", $activeCampuses)
            ->where("institutionalStats.by_campus.{$campusB->id}.graduates", 1)
            ->where("institutionalStats.by_campus.{$campusB->id}.active_students", 1)
            ->where("institutionalStats.by_campus.{$campusB->id}.professors", 2)
            ->where("institutionalStats.by_campus.{$campusB->id}.campuses", $activeCampuses)
        );
});
