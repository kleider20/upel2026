<?php

use App\Services\CampusContextResolver;
use Database\Seeders\Campuses\CampusSeeder;
use Database\Seeders\StatesSeeder;
use Database\Seeders\System\SystemSettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
| Caso de prueba (Test Case)
|--------------------------------------------------------------------------
|
| El cierre (closure) que pasas a tus funciones de prueba siempre queda vinculado a una
| clase de caso de prueba de PHPUnit concreta. Por defecto, esa clase es
| "PHPUnit\Framework\TestCase". Puedes cambiarla con la función "pest()" para enlazar
| otras clases o traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->beforeEach(function () {
    // EN: Prevent tests from writing physical files to real storage.
    // ES: Evita que las pruebas escriban archivos físicos en el almacenamiento real.
    Storage::fake(config('admissions.documents.disk', 'local'));

    $this->seed(StatesSeeder::class);
    $this->seed(CampusSeeder::class);
    $this->seed(SystemSettingSeeder::class);
    app(CampusContextResolver::class)->useCampus(1);
})->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
| Expectativas
|--------------------------------------------------------------------------
|
| Al escribir pruebas, a menudo necesitas comprobar que los valores cumplen ciertas
| condiciones. La función "expect()" te da acceso a un conjunto de métodos de "expectativas"
| que puedes usar para afirmar distintas cosas. Por supuesto, puedes ampliar la API de
| expectativas en cualquier momento.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
| Funciones
|--------------------------------------------------------------------------
|
| Aunque Pest es muy potente desde el primer momento, puede que tengas código de pruebas
| específico de tu proyecto que no quieras repetir en cada archivo. Aquí también puedes
| exponer ayudantes como funciones globales para reducir el número de líneas de código en
| tus archivos de prueba.
|
*/

function something()
{
    // ..
}
