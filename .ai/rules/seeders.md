# Reglas Permanentes de Seeders y Factories (UPEL 2026)

1. **Idioma 100 % Inglés en Código Interno:**
   - Todas las carpetas, clases, namespaces, traits, métodos y variables en `database/seeders/` y `database/factories/` deben escribirse estrictamente en **inglés** (ej. `States/`, `Campuses/`, `Professors/`, `Students/`, `Curricula/`, `StatesSeeder`, `CampusesSeeder`, `CurriculaSeeder`, `ManagesCurricula`, `seedFederalEntity`).
   - Los valores de datos institucionales (nombres de estados, materias, descripciones en español) se mantienen en español.

2. **Comentarios y PHPDoc Bilingües (`EN` + `ES`):**
   - Todos los bloques PHPDoc y comentarios de línea (`//`) deben escribirse en **inglés y español** (primero en inglés y debajo en español), explicando claramente el propósito de cada seeder, orden de dependencias o lógica de transformación.

3. **Arquitectura Modular (Orquestadores + Subcarpetas + Traits):**
   - **Raíz (`database/seeders/`, `Database\Seeders`):** Reservada exclusivamente para `DatabaseSeeder.php` y los **orquestadores puros** (`CoreSeeder`, `StatesSeeder`, `CampusesSeeder`, `AcademicSeeder`, `CurriculaSeeder`, `ProfessorsSeeder`, `StudentsSeeder`, `CourseSeeder`). Los orquestadores solo usan `$this->call([...])` y no contienen arreglos masivos de datos ni se duplican en `DatabaseSeeder`.
   - **Subcarpetas por dominio (`PascalCase` en inglés):** Todos los seeders específicos viven en su subcarpeta temática.
   - **Prohibido crear clases base abstractas (`Base*Seeder`):** Toda lógica reutilizable se implementa mediante **Traits**.

4. **Uso Pragmático de Traits (`database/seeders/Concerns/`):**
   - Revisa primero los traits existentes antes de escribir lógica de inserción.
   - **NO crees un trait nuevo** si el seeder es puntual o siembra pocos registros sin repetición.
   - **SÍ crea un trait (`Manages<Entity>.php`)** únicamente cuando dos o más seeders compartan la misma lógica o se trate de una carga masiva estructurada reutilizable.

5. **Idempotencia y Orden de Dependencias:**
   - Todos los seeders deben ser **100 % idempotentes** (`updateOrCreate` o `firstOrNew`). Prohibido usar `->delete()` destructivo sobre catálogos existentes en seeders.
   - Orden estricto de llaves foráneas: `CoreSeeder` (roles, permisos, superadmin, estados) → `CampusesSeeder` → `AcademicSeeder` → `CurriculaSeeder` → `ProfessorsSeeder` → `StudentsSeeder` → catálogos y demostración.
   - Al crear o mover seeders: `composer dump-autoload`, `vendor/bin/pint --dirty --format agent` y `php artisan test --compact`.
