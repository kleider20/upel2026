# Reglas Permanentes de Base de Datos, Backend y Tests (UPEL 2026)

1. **C?digo Interno 100 % en Ingl?s:**
   - **Tablas y Columnas (`snake_case` ingl?s):** `campuses` (antes `nucleos`), `states` (`estados`), `municipalities` (`municipios`), `parishes` (`parroquias`), `campus_id`, `state_id`, `municipality_id`, `parish_id`, `name`, `full_name`, `code`, `is_active`, `is_principal`, `trash_*` (antes `papelera_*`), `national_id` (antes `cedula`).
   - **Modelos, Relaciones, Controladores, Requests, Services, Enums y M?todos:** `Campus`, `State`, `Municipality`, `Parish`, `BelongsToCampus`, `AdminCampusController`, `AdminCurriculumController`, `ProcedureController`, `TrashController`, `isPrincipal()`.
   - **Nombres de Tests (`Pest`):** Todas las descripciones de pruebas (`test('...')`, `it('...')`) deben escribirse en **ingl?s**.

2. **Comentarios y PHPDoc Biling?es (`EN` + `ES`) + F?rmulas:**
   - Todos los comentarios de l?nea (`//`) y bloques PHPDoc/JSDoc (`/** ... */`) deben escribirse tanto en **ingl?s** como en **espa?ol** (ingl?s primero, espa?ol debajo o separado por `|`).
   - **Obligatorio en c?digo complejo y f?rmulas:** Siempre que se escriba o modifique una **f?rmula matem?tica** (escalas 1-20 a 1-10, promedios, ponderaciones, conteo de cr?ditos/UC), una **regla de negocio compleja** (suspensiones, ventanas autom?ticas, aislamiento multi-sede, movimiento de expedientes) o una **consulta cr?tica**, se debe agregar un comentario biling?e explicando qu? hace y por qu?.
   - Evita comentarios obvios en c?digo trivial o autoexplicativo.

3. **Contenido Visible al Usuario 100 % en Espa?ol:**
   - Textos de interfaz (UI), mensajes de validaci?n (`messages()`), correos, PDFs, etiquetas de enums (`label()`) y valores de datos institucionales deben permanecer siempre en **espa?ol**.

4. **Regla de Migraciones:**
   - Nunca edites migraciones ya aplicadas. Para renombrar tablas o columnas existentes, crea migraciones nuevas reversibles (`Schema::rename`, `$table->renameColumn`) verificando compatibilidad tanto en MySQL como en SQLite.

5. **Codificaci?n UTF-8 Estricta (Prohibido Mojibake / `?` en Tildes y `?`):**
   - Todos los archivos `.php`, `.tsx`, `.ts`, `.md` y `.blade.php` deben escribirse y guardarse estrictamente en **UTF-8 sin BOM**.
   - **Prohibido** escribir o modificar archivos mediante comandos de PowerShell (`Set-Content`, `Out-File`, `>`) sin `-Encoding utf8NoBOM`, o mediante scripts que lean/escriban en Latin-1/Windows-1252. Usa siempre herramientas nativas de edici?n o scripts con UTF-8 expl?cito.
   - Antes de cerrar cualquier tarea, es obligatorio verificar que ning?n archivo modificado contenga caracteres corruptos (`\uFFFD` o `?` reemplazando vocales/?, p. ej. `Extensi?n`, `Pedag?gico`, `P?blico`).
   - Si se modific? un seeder, ejecutar `php artisan db:seed` o `php artisan migrate:fresh --seed --force` para refrescar la base de datos con los datos corregidos.
