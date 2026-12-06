# Reglas del proyecto

Mapa de `glob` a archivo de reglas. Antes de crear/editar un archivo, abrir este ?ndice, leer todo archivo cuyo `glob` cubra la ruta, y buscar `keyword` con `grep -rin 'keyword' .ai/rules`.

| Glob | Reglas |
|------|--------|
| `routes/**`, `bootstrap/app.php`, `resources/js/routes/**`, `resources/js/actions/**`, `resources/js/**` | `routes.md` |
| `database/seeders/**` | `seeders.md` |
| `app/**`, `database/**`, `tests/**`, `routes/**`, `resources/js/**` | `database-backend-tests.md` |
| `**/*` (al finalizar cualquier tarea) | `git-workflow.md` |
