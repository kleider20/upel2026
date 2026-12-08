# Reglas Permanentes de Base de Datos, Backend y Tests (UPEL 2026)

1. **Código Interno 100 % en Inglés:**
   - **Tablas y Columnas (`snake_case` inglés):** `campuses` (antes `nucleos`), `states` (`estados`), `municipalities` (`municipios`), `parishes` (`parroquias`), `campus_id`, `state_id`, `municipality_id`, `parish_id`, `name`, `full_name`, `code`, `is_active`, `is_principal`, `trash_*` (antes `papelera_*`), `national_id` (antes `cedula`).
   - **Modelos, Relaciones, Controladores, Requests, Services, Enums y Métodos:** `Campus`, `State`, `Municipality`, `Parish`, `BelongsToCampus`, `AdminCampusController`, `AdminCurriculumController`, `ProcedureController`, `TrashController`, `isPrincipal()`.
   - **Nombres de Tests (`Pest`):** Todas las descripciones de pruebas (`test('...')`, `it('...')`) deben escribirse en **inglés**.
   - **Excepción documental en disco (`storage/app/private/`):** aunque el código interno (clases, métodos, tablas, columnas, rutas `->name()`) va 100 % en inglés, las rutas físicas institucionales usan `admisiones/sede/{campus_id}/...` para expedientes en trámite y `estudiantes/sede/{campus_id}/...` para expedientes de estudiantes aprobados.

2. **Comentarios y PHPDoc Bilingües (`EN` + `ES`) + Fórmulas:**
   - Todos los comentarios de línea (`//`) y bloques PHPDoc/JSDoc (`/** ... */`) deben escribirse tanto en **inglés** como en **español** (inglés primero, español debajo o separado por `|`).
   - **Obligatorio en código complejo y fórmulas:** Siempre que se escriba o modifique una **fórmula matemática** (escalas 1-20 a 1-10, promedios, ponderaciones, conteo de créditos/UC), una **regla de negocio compleja** (suspensiones, ventanas automáticas, aislamiento multi-sede, movimiento de expedientes) o una **consulta crítica**, se debe agregar un comentario bilingüe explicando qué hace y por qué.
   - Evita comentarios obvios en código trivial o autoexplicativo.

3. **Contenido Visible al Usuario 100 % en Español:**
   - Textos de interfaz (UI), mensajes de validación (`messages()`), correos, PDFs, etiquetas de enums (`label()`) y valores de datos institucionales deben permanecer siempre en **español**.

4. **Regla de Migraciones:**
   - Nunca edites migraciones ya aplicadas. Para renombrar tablas o columnas existentes, crea migraciones nuevas reversibles (`Schema::rename`, `$table->renameColumn`) verificando compatibilidad tanto en MySQL como en SQLite.

5. **Codificación UTF-8 Estricta (Prohibido Mojibake / `?` en Tildes y `ñ`):**
   - Todos los archivos `.php`, `.tsx`, `.ts`, `.md` y `.blade.php` deben escribirse y guardarse estrictamente en **UTF-8 sin BOM**.
   - **Prohibido** escribir o modificar archivos mediante comandos de PowerShell (`Set-Content`, `Out-File`, `>`) sin `-Encoding utf8NoBOM`, o mediante scripts que lean/escriban en Latin-1/Windows-1252. Usa siempre herramientas nativas de edición o scripts con UTF-8 explícito.
   - Antes de cerrar cualquier tarea, es obligatorio verificar que ningún archivo modificado contenga caracteres corruptos (`\uFFFD` o `?` reemplazando vocales/ñ, p. ej. `Extensión`, `Pedagógico`, `Público`).
   - Si se modificó un seeder, ejecutar `php artisan db:seed` o `php artisan migrate:fresh --seed --force` para refrescar la base de datos con los datos corregidos.
