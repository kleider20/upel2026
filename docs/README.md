# Documentaci?n del proyecto UPEL 2026

Esta carpeta re?ne la documentaci?n funcional y t?cnica de la plataforma acad?mica de la
Universidad Pedag?gica Experimental Libertador (UPEL).

## ?ndice

| Archivo | Contenido |
| --- | --- |
| [`01-informacion-del-proyecto.md`](./01-informacion-del-proyecto.md) | Contexto, alcance, stack, estructura, instalaci?n, credenciales y modelo de datos. |
| [`02-modulos-actuales.md`](./02-modulos-actuales.md) | M?dulos implementados y funcionalidades disponibles hoy. |
| [`03-modulos-pendientes.md`](./03-modulos-pendientes.md) | M?dulos y funcionalidades que a?n no se han construido. |
| [`04-correcciones-pendientes.md`](./04-correcciones-pendientes.md) | Errores, deudas t?cnicas e inconsistencias detectadas y a?n abiertas. |
| [`05-correcciones-realizadas.md`](./05-correcciones-realizadas.md) | Historial de correcciones ya aplicadas y verificadas. |
| [`06-auditoria.md`](./06-auditoria.md) | Auditor?a de seguridad, funcionalidad, CRUD, infraestructura y documentaci?n. |
| [`07-plan-multinucleo.md`](./07-plan-multinucleo.md) | Brief, decisiones y fases del aislamiento por n?cleo y del superadministrador. |
| [`08-esquema-bd-y-seeders.md`](./08-esquema-bd-y-seeders.md) | Esquema real completo de BD (tablas/columnas/?ndices/FKs), modelos/relaciones, seeders, factories y traits. |
| [`09-arquitectura-archivos-y-controladores.md`](./09-arquitectura-archivos-y-controladores.md) | ?rbol completo de archivos, controladores/m?todos, requests/services/middleware/support/enums/mail/commands y mapa completo de rutas. |

## Convenciones vigentes (verificadas)

- Identificadores internos en **ingl?s** (clases, m?todos, rutas internas `->name()`, columnas/tablas de sede/geograf?a, seeders).
- Textos visibles al usuario en **espa?ol** (UI, validaciones, correos, PDFs, rutas/URIs visibles).
- Comentarios en formato biling?e **EN + ES** cuando aplique (regla de proyecto).
- Wayfinder generado en `resources/js/routes` y `resources/js/actions` (no editar a mano).

## Respaldos y multi-n?cleo

La base principal es `database/upel2026.db`. Los otros archivos son copias en fr?o;
**no se cambia la conexi?n dentro de un request**.

```bash
php artisan db:backup                 # VACUUM INTO a database/upel2026backup.db
php artisan db:backup --target=ruta   # respaldo en otra ruta (otro disco)
php artisan db:health-check           # PRAGMA de integridad de las 3 conexiones
php artisan db:restore ruta.db        # restaurar en modo mantenimiento
php artisan setup:reset --force       # volver a mostrar el asistente de configuraci?n
```

El scheduler ejecuta `db:health-check` cada 5 minutos y `db:backup` cada hora (solo SQLite).
El panel **Sistema ? Bases de Datos** permite crear respaldos y descargar una copia
ZIP protegida; el correo de la contrase?a es opcional.

Los respaldos cifrados de la base se suben a Backblaze B2 con
`php artisan backup:run --only-db` (programado a diario) y se consultan en
**Sistema ? Respaldos**, disponible solo para el superadministrador. Requieren las
variables `B2_*` y `BACKUP_PASSWORD` descritas en `.env.example`.

## Estado verificado (6 de diciembre de 2026)

- `php artisan test --compact` ? **605 pruebas aprobadas, 5744 aserciones**.
- `npm run types:check` ? sin errores.
- `vendor/bin/pint --dirty --format agent` ? sin cambios pendientes.
- `npm run build` ? correcto.
- ?ltima verificaci?n documental/c?digo: **6 de diciembre de 2026**.

## C?mo mantener esta documentaci?n

1. Al cerrar un m?dulo nuevo, mover su descripci?n de `03-modulos-pendientes.md` a
   `02-modulos-actuales.md`.
2. Al corregir un fallo, mover su ficha de `04-correcciones-pendientes.md` a
   `05-correcciones-realizadas.md` indicando la fecha y los archivos tocados.
3. Si cambia el stack o los comandos de arranque, actualizar
   `01-informacion-del-proyecto.md`.

Los pasos 1 y 2 los aplica el asistente autom?ticamente al terminar y verificar el
trabajo, sin necesidad de pedirlo (ver regla _documentation backlog rules_ en
`AGENTS.md`). Un pendiente nunca debe seguir listado en `03`/`04` despu?s de completarse,
ni duplicarse en `02`/`05`.
