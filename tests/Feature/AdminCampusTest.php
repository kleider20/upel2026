<?php

use App\Enums\Role;
use App\Models\Campus;
use App\Models\Municipality;
use App\Models\Parish;
use App\Models\State;
use App\Models\User;
use Database\Seeders\Core\RolePermissionSeeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    Mail::fake();
});

function campusesManager(): User
{
    $user = User::factory()->create(['sees_all_campuses' => true]);
    $user->assignRole(Role::Admin->value);

    return $user;
}

/**
 * @return array{state_id: int, municipality_id: int, parish_id: int}
 */
function macutoLocation(): array
{
    $state = State::query()->where('name', 'La Guaira')->firstOrFail();
    $municipality = Municipality::query()->where('state_id', $state->id)->where('name', 'Vargas')->firstOrFail();
    $parish = Parish::query()->where('municipality_id', $municipality->id)->where('name', 'Macuto')->firstOrFail();

    return [
        'state_id' => $state->id,
        'municipality_id' => $municipality->id,
        'parish_id' => $parish->id,
    ];
}

test('guests cannot manage campuses', function () {
    $this->get(route('admin.campuses.index'))->assertRedirect(route('admin.login'));
});

test('users without permission cannot create campuses', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::PersonalAdministrativo->value);

    $this->actingAs($user)->get(route('admin.campuses.create'))->assertForbidden();
});

test('a campus can be created with geography and assigned a unique automatic code', function () {
    $location = macutoLocation();

    $this->actingAs(campusesManager())
        ->post(route('admin.campuses.store'), [
            ...$location,
            'name' => 'La Guaira - Caraballeda',
            'full_name' => 'Escuela de Artes La Guaira - Caraballeda',
        ])
        ->assertRedirect(route('admin.campuses.index'))
        ->assertSessionHasNoErrors();

    $campus = Campus::query()->where('name', 'La Guaira - Caraballeda')->firstOrFail();

    expect($campus->state_id)->toBe($location['state_id'])
        ->and($campus->municipality_id)->toBe($location['municipality_id'])
        ->and($campus->parish_id)->toBe($location['parish_id'])
        ->and($campus->code)->not->toBe('')
        ->and($campus->slug)->toBe('la-guaira-caraballeda')
        ->and($campus->is_active)->toBeTrue();
});

test('duplicate campus names are rejected', function () {
    $location = macutoLocation();

    Campus::query()->create([
        ...$location,
        'code' => 'LG-DUP',
        'name' => 'Sede Única',
        'full_name' => 'Sede Única',
        'slug' => 'sede-unica',
        'is_active' => true,
    ]);

    $this->actingAs(campusesManager())
        ->post(route('admin.campuses.store'), [
            ...$location,
            'name' => 'Sede Única',
            'full_name' => 'Otra sede',
        ])
        ->assertSessionHasErrors('name');
});

test('two campuses in the same parish are allowed with distinct codes', function () {
    $location = macutoLocation();

    $manager = $this->actingAs(campusesManager());

    $manager->post(route('admin.campuses.store'), [
        ...$location,
        'name' => 'La Guaira – Macuto',
        'full_name' => 'EA Macuto Norte',
    ]);

    $manager->post(route('admin.campuses.store'), [
        ...$location,
        'name' => 'La Guaira – Macuto Sur',
        'full_name' => 'EA Macuto Sur',
    ])->assertSessionHasNoErrors();

    $codes = Campus::query()->whereIn('name', ['La Guaira – Macuto', 'La Guaira – Macuto Sur'])->pluck('code');

    expect($codes->unique()->count())->toBe(2)
        ->and(Campus::query()->where('parish_id', $location['parish_id'])->whereIn('name', ['La Guaira – Macuto', 'La Guaira – Macuto Sur'])->count())->toBe(2);
});

test('a municipality from another state is rejected', function () {
    $estadoLaGuaira = State::query()->where('name', 'La Guaira')->firstOrFail();
    $otherMunicipality = Municipality::query()->where('state_id', '!=', $estadoLaGuaira->id)->firstOrFail();

    $this->actingAs(campusesManager())
        ->post(route('admin.campuses.store'), [
            'state_id' => $estadoLaGuaira->id,
            'municipality_id' => $otherMunicipality->id,
            'name' => 'Sede cruzada',
            'full_name' => 'Sede cruzada',
        ])
        ->assertSessionHasErrors('municipality_id');
});

test('a campus and its dean are created together with a one-time password', function () {
    $location = macutoLocation();

    $this->actingAs(campusesManager())
        ->post(route('admin.campuses.store'), [
            ...$location,
            'name' => 'La Guaira – Catia La Mar',
            'full_name' => 'EA Catia La Mar',
            'decano' => [
                'name' => 'Decano Macuto',
                'email' => 'decano.macuto@upel.edu.ve',
            ],
        ])
        ->assertSessionHasNoErrors();

    $campus = Campus::query()->where('name', 'La Guaira – Catia La Mar')->firstOrFail();
    $decano = User::query()->withoutGlobalScope('campus')->where('email', 'decano.macuto@upel.edu.ve')->firstOrFail();

    expect($decano->hasRole(Role::Decano->value))->toBeTrue()
        ->and($decano->campus_id)->toBe($campus->id)
        ->and($decano->must_change_password)->toBeTrue()
        ->and(session('initial_password_token'))->not->toBeNull();
});

test('a dean can be added to an existing campus', function () {
    $campus = Campus::query()->firstOrFail();

    $this->actingAs(campusesManager())
        ->post(route('admin.campuses.dean.store', $campus), [
            'name' => 'Decano Existente',
            'email' => 'decano.existente@upel.edu.ve',
        ])
        ->assertSessionHasNoErrors();

    $decano = User::query()->where('email', 'decano.existente@upel.edu.ve')->firstOrFail();

    expect($decano->hasRole(Role::Decano->value))->toBeTrue()
        ->and($decano->campus_id)->toBe($campus->id)
        ->and($decano->must_change_password)->toBeTrue();
});

test('a campus with users cannot be deleted', function () {
    $campus = Campus::query()->firstOrFail();
    User::factory()->create(['campus_id' => $campus->id]);

    $this->actingAs(campusesManager())
        ->delete(route('admin.campuses.destroy', $campus))
        ->assertSessionHas('error');

    expect(Campus::query()->find($campus->id))->not->toBeNull();
});

test('a campus can be edited', function () {
    $campus = Campus::query()->firstOrFail();
    $location = macutoLocation();

    $this->actingAs(campusesManager())
        ->put(route('admin.campuses.update', $campus), [
            ...$location,
            'name' => $campus->name.' Actualizado',
            'full_name' => $campus->full_name,
            'phone' => '0212-0000000',
            'is_active' => false,
        ])
        ->assertSessionHasNoErrors();

    $campus->refresh();

    expect($campus->phone)->toBe('0212-0000000')
        ->and($campus->is_active)->toBeFalse()
        ->and($campus->parish_id)->toBe($location['parish_id']);
});

test('campuses index renders campuses with geography', function () {
    $location = macutoLocation();

    Campus::query()->create([
        ...$location,
        'code' => 'LG-TST',
        'name' => 'La Guaira - Caraballeda',
        'full_name' => 'Escuela de Artes La Guaira - Caraballeda',
        'slug' => 'la-guaira-caraballeda',
        'is_active' => true,
    ]);

    $this->actingAs(campusesManager())
        ->get(route('admin.campuses.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/campuses/index')
            ->where('campuses', fn (Collection $campuses) => $campuses->contains(
                fn (array $campus): bool => $campus['name'] === 'La Guaira - Caraballeda'
                    && $campus['state'] === 'La Guaira',
            )));
});

test('marking a campus as master unsets the previous master campus', function () {
    $previous = Campus::master();
    $campus = Campus::query()->where('code', 'LG-01')->firstOrFail();
    $location = macutoLocation();

    $this->actingAs(campusesManager())
        ->put(route('admin.campuses.update', $campus), [
            ...$location,
            'name' => $campus->name,
            'full_name' => $campus->full_name,
            'is_active' => true,
            'is_master' => true,
        ])
        ->assertSessionHasNoErrors();

    expect($previous)->not->toBeNull()
        ->and($campus->fresh()->is_master)->toBeTrue()
        ->and($previous->fresh()->is_master)->toBeFalse()
        ->and(Campus::query()->where('is_master', true)->count())->toBe(1);
});
