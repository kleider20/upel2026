<?php

use App\Models\SystemSetting;
use App\Services\AdminBadgeService;
use App\Services\CampusContextResolver;
use App\Services\StudentBadgeService;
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

// EN: Give each PHP process its own fake-storage roots. `Storage::fake()` cleans
//     its root directory on every call, so two suites running concurrently
//     (parallel agents, IDE runners) would otherwise wipe each other's fake
//     files mid-test and make filesystem assertions fail at random.
//     `Storage::fake()` appends the `TEST_TOKEN` to its roots, so a per-process
//     token keeps every process isolated (and still works under ParaTest).
// ES: Da a cada proceso PHP sus propias raíces de almacenamiento fake.
//     `Storage::fake()` limpia su directorio raíz en cada llamada, de modo que
//     dos suites ejecutándose en concurrencia (agentes en paralelo, corridas
//     del IDE) se borrarían mutuamente los archivos fake a mitad de prueba y
//     harían fallar aserciones de filesystem de forma aleatoria.
//     `Storage::fake()` añade el `TEST_TOKEN` a sus raíces, así que un token
//     por proceso mantiene aislado cada proceso (y sigue funcionando con ParaTest).
$_SERVER['TEST_TOKEN'] ??= (string) getmypid();

pest()->beforeEach(function () {
    // EN: Prevent tests from writing physical files to real storage: every
    //     operational disk is faked (with a per-process root), so no test can
    //     reach the real Backblaze B2 buckets or shared directories in storage/app.
    //     `b2_backups` is intentionally NOT faked here: backup flows are pinned
    //     to the local `backup` disk below, tests exercising b2 fake it
    //     themselves, and `AdminDatabaseManagerTest` needs the real (credential-
    //     less) disk to assert the failure error message.
    // ES: Evita que las pruebas escriban archivos físicos en el almacenamiento
    //     real: todos los discos operativos se fakean (con raíz por proceso),
    //     de modo que ninguna prueba llegue a los buckets reales de Backblaze
    //     B2 ni a los directorios compartidos de storage/app.
    //     `b2_backups` NO se fakea aquí a propósito: los flujos de respaldos
    //     quedan fijados al disco local `backup` más abajo, las pruebas que
    //     ejercitan b2 lo fakean por sí mismas y `AdminDatabaseManagerTest`
    //     necesita el disco real (sin credenciales) para afirmar el mensaje de
    //     error ante el fallo.
    foreach (['local', 'public', 'backup', 'b2_documents'] as $disk) {
        Storage::fake($disk);
    }

    // EN: Pin backup storage modes to explicit local so backup disk resolution
    //     never depends on .env values (e.g. BACKUPS_DISK=b2_backups) or on
    //     implicit defaults; tests exercising b2 set their own settings inside
    //     the test body. Documents and db-backup modes keep their config/legacy
    //     fallback chain (deterministic in tests: ADMISSIONS_DOCUMENTS_DISK and
    //     config('backup.disk') resolve per test), so they are not pinned here.
    // ES: Fija los modos de respaldos en local explícito para que la resolución
    //     del disco de respaldos nunca dependa de valores del .env (p. ej.
    //     BACKUPS_DISK=b2_backups) ni de valores por defecto; las pruebas que
    //     ejercitan b2 fijan sus propios ajustes dentro del cuerpo del test.
    //     Los modos de documentos y respaldos de BD conservan su cadena de
    //     fallback por config/legacy (determinista en pruebas), por lo que no
    //     se fijan aquí.
    SystemSetting::set('file_backups_storage_mode', 'local', 'file_backups');
    SystemSetting::set('file_backups_storage_mode_explicit', 'true', 'file_backups');
    SystemSetting::set('backup_disk', 'local', 'backups');
    SystemSetting::set('backup_disk_explicit', 'true', 'backups');

    // EN: Badge payloads are cached per user with a short TTL; bumping the
    // generation counters here guarantees every test computes its badges from
    // fresh data instead of a value cached by a previous test in the same
    // process (the array cache store survives between tests).
    // ES: Los payloads de insignias se cachean por usuario con un TTL corto;
    // incrementar aquí los contadores de generación garantiza que cada prueba
    // calcule sus insignias con datos frescos en lugar de un valor cacheado
    // por una prueba anterior del mismo proceso (el store de caché array
    // sobrevive entre pruebas).
    AdminBadgeService::flush();
    StudentBadgeService::flush();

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
