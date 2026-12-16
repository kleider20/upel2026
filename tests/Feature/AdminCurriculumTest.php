<?php

use App\Enums\Role;
use App\Models\Career;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\Core\RolePermissionSeeder;
use Database\Seeders\CurriculaSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

/**
 * User with academic permissions to manage pensums.
 * Usuario con permisos académicos para gestionar pensums.
 */
function pensumManager(): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::CoordinadorAcademico->value);

    return $user;
}

test('guests are redirected to the admin login page from curricula', function () {
    $this->get(route('admin.curricula.index'))
        ->assertRedirect(route('admin.login'));
});

test('financial staff cannot access curricula', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::PersonalAdministrativo->value);

    $this->actingAs($user)
        ->get(route('admin.curricula.index'))
        ->assertForbidden();
});

test('academic managers can list careers with their curriculum summary', function () {
    $career = Career::factory()->create([
        'name' => 'Educación Primaria',
        'code' => 'EDPRI',
        'icon' => '📚',
    ]);

    Subject::factory()->for($career)->create(['period' => 1, 'credits' => 4]);
    Subject::factory()->for($career)->create(['period' => 1, 'credits' => 3]);
    Subject::factory()->for($career)->create(['period' => 2, 'credits' => 5]);

    $this->actingAs(pensumManager())
        ->get(route('admin.curricula.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/curricula/index')
            ->has('careers', 1)
            ->where('careers.0.name', 'Educación Primaria')
            ->where('careers.0.code', 'EDPRI')
            ->where('careers.0.icon', '📚')
            ->where('careers.0.subjects_count', 3)
            ->where('careers.0.periods_count', 2)
            ->where('careers.0.credits_total', 12)
            ->where('careers.0.show_url', route('admin.curricula.show', ['career' => 'EDPRI']))
            ->where('can_manage', true)
            ->has('stats', 4)
        );
});

test('academic managers can open a career curriculum grouped by period', function () {
    $career = Career::factory()->create([
        'name' => 'Educación Primaria',
        'code' => 'EDPRI',
        'degree' => 'Licenciatura',
        'icon' => '📚',
        'duration_periods' => 8,
    ]);

    Subject::factory()->for($career)->create([
        'name' => 'Didáctica General',
        'code' => 'DID-101',
        'period' => 1,
        'credits' => 4,
        'component' => 'CFPE',
        'type' => 'UNCO',
        'area' => 'FUND',
        'level' => 'I',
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
        'is_active' => false,
    ]);

    $this->actingAs(pensumManager())
        ->get(route('admin.curricula.show', ['career' => 'EDPRI']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/curricula/show')
            ->where('career.name', 'Educación Primaria')
            ->where('career.code', 'EDPRI')
            ->where('career.degree', 'Licenciatura')
            ->where('career.subjects_count', 3)
            ->where('career.credits_total', 12)
            ->where('can_manage', true)
            ->has('curriculum', 2)
            ->where('curriculum.0.period', 1)
            ->where('curriculum.0.label', 'I')
            ->where('curriculum.0.credits', 7)
            ->has('curriculum.0.subjects', 2)
            ->where('curriculum.0.subjects.0.component', 'CFPE')
            ->where('curriculum.1.period', 2)
            ->where('curriculum.1.subjects.0.is_active', false)
            ->where('curriculum.1.subjects.0.edit_url', route('admin.subjects.edit', [
                'subject' => Subject::query()->where('code', 'CUR-201')->firstOrFail(),
                'return_to' => 'curriculum',
            ]))
        );
});

test('el pensum base incluye los bloques de libre elección y excluye las ofertas', function () {
    $career = Career::factory()->create([
        'name' => 'Educación Primaria',
        'code' => 'EDPRI',
    ]);

    Subject::factory()->for($career)->create([
        'name' => 'Didáctica General',
        'code' => 'DID-101',
        'period' => 1,
        'credits' => 4,
        'component' => 'CFD',
        'type' => 'UNCO',
    ]);
    Subject::factory()->for($career)->create([
        'name' => 'Uncle Del Componente De Formación Contextualizada',
        'code' => 'EDPRI-UNCLE-101',
        'period' => 1,
        'credits' => 2,
        'component' => 'CFC',
        'type' => 'UNCLE',
        'is_elective_slot' => true,
    ]);
    Subject::factory()->for($career)->create([
        'name' => 'Educación Alimentaria y Nutrición',
        'code' => 'EAN-PA1ONLINEUNCLE',
        'period' => 1,
        'credits' => 2,
        'component' => 'CFC',
        'type' => 'UNCLE',
    ]);

    $this->actingAs(pensumManager())
        ->get(route('admin.curricula.show', ['career' => 'EDPRI']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/curricula/show')
            ->where('career.subjects_count', 2)
            ->where('career.credits_total', 6)
            ->has('curriculum.0.subjects', 2)
            ->where('curriculum.0.subjects.1.code', 'EDPRI-UNCLE-101')
            ->where('curriculum.0.subjects.1.name', 'Uncle Del Componente De Formación Contextualizada')
            ->where('curriculum.0.subjects.1.is_elective_slot', true)
        );
});

test('academic managers can view and download a career curriculum as a PDF', function () {
    $career = Career::factory()->create([
        'name' => 'Educación Primaria',
        'code' => 'EDPRI',
    ]);

    Subject::factory()->for($career)->create([
        'name' => 'Didactica General',
        'period' => 1,
        'component' => 'CFPE',
        'type' => 'UNCO',
        'credits' => 4,
    ]);

    $manager = pensumManager();
    $pdfUrl = route('admin.curricula.pdf', ['career' => $career->code]);

    $preview = $this->actingAs($manager)->get($pdfUrl);
    $preview
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf')
        ->assertHeader('content-disposition', 'inline; filename="curriculum-educacion-primaria.pdf"');

    $pdfContent = $preview->getContent();
    preg_match('/startxref\n(\d+)\n%%EOF/', $pdfContent, $xrefMatch);

    expect($pdfContent)
        ->toStartWith('%PDF-1.4')
        ->toContain('(Didactica General) Tj ET')
        ->toContain('startxref')
        ->and($xrefMatch)->not->toBeEmpty()
        ->and(substr($pdfContent, (int) $xrefMatch[1], 4))->toBe('xref');

    $this->get($pdfUrl.'?download=1')
        ->assertOk()
        ->assertHeader('content-disposition', 'attachment; filename="curriculum-educacion-primaria.pdf"');
});

test('el PDF del pensum completo de Educación Primaria cabe en una sola página', function () {
    Career::factory()->create([
        'name' => 'Educación Primaria',
        'code' => 'EDPRI',
    ]);

    $this->seed(CurriculaSeeder::class);

    $pdf = $this->actingAs(pensumManager())
        ->get(route('admin.curricula.pdf', ['career' => 'EDPRI']))
        ->assertOk()
        ->getContent();

    expect($pdf)
        ->toContain('/Count 1')
        ->and(substr_count($pdf, '/Type /Page '))->toBe(1)
        ->and($pdf)->toContain('(205) Tj ET');
});

test('los números de período del pensum quedan centrados dentro de la columna PA', function () {
    Career::factory()->create([
        'name' => 'Educación Primaria',
        'code' => 'EDPRI',
    ]);

    $this->seed(CurriculaSeeder::class);

    $pdf = $this->actingAs(pensumManager())
        ->get(route('admin.curricula.pdf', ['career' => 'EDPRI']))
        ->assertOk()
        ->getContent();

    preg_match_all(
        '/1 0 0 1 ([\d.]+) [\d.]+ Tm \(([IVX]+)\) Tj ET/',
        $pdf,
        $matches,
        PREG_SET_ORDER,
    );

    // Only the Roman numerals in column PA (x near the left edge of the table). | Sólo los romanos de la columna PA (x cercano al borde izquierdo de la tabla).
    $labels = collect($matches)
        ->filter(static fn (array $match): bool => (float) $match[1] < 200)
        ->map(static fn (array $match): string => $match[2])
        ->values();

    // Left edge of column PA on the official sheet. | Borde izquierdo de la columna PA en la planilla oficial.
    $columnLeft = 154.94;
    $columnWidth = 9.24;

    expect($labels->all())->toBe(['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII']);

    foreach ($matches as $match) {
        $textLeft = (float) $match[1];

        if ($textLeft >= 200) {
            continue;
        }

        // The Roman numeral must stay inside the column, never on top of the edge. | El romano debe quedar dentro de la columna, nunca encima del borde.
        expect($textLeft)->toBeGreaterThanOrEqual($columnLeft)
            ->and($textLeft)->toBeLessThan($columnLeft + $columnWidth);
    }
});

test('users without academic permissions cannot access a career curriculum PDF', function () {
    $career = Career::factory()->create(['code' => 'EDPRI']);
    $user = User::factory()->create();
    $user->assignRole(Role::PersonalAdministrativo->value);

    $this->actingAs($user)
        ->get(route('admin.curricula.pdf', ['career' => $career->code]))
        ->assertForbidden();
});
