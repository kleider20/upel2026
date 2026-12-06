<?php

use App\Models\Career;
use Database\Seeders\Careers\AcademicSeeder;

test('the four official careers are present after seeding', function () {
    Career::factory()->create(['code' => 'ADMEDU', 'name' => 'Administraci?n Educacional']);

    $this->seed(AcademicSeeder::class);

    expect(Career::query()->orderBy('code')->pluck('code')->all())
        ->toContain('EDESP', 'EDPRI', 'GEHIS', 'LENLI');
});

test('historical career codes are renamed instead of duplicated', function () {
    $career = Career::factory()->create([
        'code' => 'GEOHIS',
        'name' => 'Geograf?a e Historia',
    ]);

    $this->seed(AcademicSeeder::class);

    expect(Career::query()->where('code', 'GEHIS')->value('id'))->toBe($career->id)
        ->and(Career::query()->where('code', 'GEOHIS')->exists())->toBeFalse();
});
