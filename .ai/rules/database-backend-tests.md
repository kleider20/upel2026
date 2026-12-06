# Reglas Permanentes de Base de Datos, Backend y Tests (UPEL 2026)

1. **Código Interno 100 % en Inglés:**
   - **Tablas y Columnas (`snake_case` inglés):** `campuses` (antes `nucleos`), `states` (`estados`), `municipalities` (`municipios`), `parishes` (`parroquias`), `campus_id`, `state_id`, `municipality_id`, `parish_id`, `name`, `full_name`, `code`, `is_active`, `is_principal`, `trash_*` (antes `papelera_*`), `national_id` (antes `cedula`).
   - **Modelos, Relaciones, Controladores, Requests, Services, Enums y Métodos:** `Campus`, `State`, `Municipality`, `Parish`, `BelongsToCampus`, `AdminCampusController`, `AdminCurriculumController`, `ProcedureController`, `TrashController`, `isPrincipal()`.
   - **Nombres de Tests (`Pest`):** Todas las descripciones de pruebas (`test('...')`, `it('...')`) deben escribirse en **inglés**.

2. **Comentarios y PHPDoc Bilingües (`EN` + `ES`) + Fórmulas:**
   - Todos los comentarios de línea (`//`) y bloques PHPDoc/JSDoc (`/** ... */`) deben escribirse tanto en **inglés** como en **español** (inglés primero, español debajo o separado por `|`).
   - **Obligatorio en código complejo y fórmulas:** Siempre que se escriba o modifique una **fórmula matemática** (escalas 1-20 a 1-10, promedios, ponderaciones, conteo de créditos/UC), una **regla de negocio compleja** (suspensiones, ventanas automáticas, aislamiento multi-sede, movimiento de expedientes) o una **consulta crítica**, se debe agregar un comentario bilingüe explicando qué hace y por qué.
   - Evita comentarios obvios en código trivial o autoexplicativo.

3. **Contenido Visible al Usuario 100 % en Español:**
   - Textos de interfaz (UI), mensajes de validación (`messages()`), correos, PDFs, etiquetas de enums (`label()`) y valores de datos institucionales deben permanecer siempre en **español**.

4. **Regla de Migraciones:**
   - Nunca edites migraciones ya aplicadas. Para renombrar tablas o columnas existentes, crea migraciones nuevas reversibles (`Schema::rename`, `$table->renameColumn`) verificando compatibilidad tanto en MySQL como en SQLite.
