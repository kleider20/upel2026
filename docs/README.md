# Documentación del proyecto UPEL 2026

Esta carpeta reúne la documentación funcional y técnica de la plataforma académica de la
Universidad Pedagógica Experimental Libertador (UPEL).

## Índice

| Archivo                                                              | Contenido                                                                          |
| -------------------------------------------------------------------- | ---------------------------------------------------------------------------------- |
| [`01-informacion-del-proyecto.md`](./01-informacion-del-proyecto.md) | Contexto, alcance, stack, estructura, instalación, credenciales y modelo de datos. |
| [`02-modulos-actuales.md`](./02-modulos-actuales.md)                 | Módulos implementados y funcionalidades disponibles hoy.                           |
| [`03-modulos-pendientes.md`](./03-modulos-pendientes.md)             | Módulos y funcionalidades que aún no se han construido.                            |
| [`04-correcciones-pendientes.md`](./04-correcciones-pendientes.md)   | Errores, deudas técnicas e inconsistencias detectadas y aún abiertas.              |
| [`05-correcciones-realizadas.md`](./05-correcciones-realizadas.md)   | Historial de correcciones ya aplicadas y verificadas.                              |
| [`06-auditoria.md`](./06-auditoria.md)                               | Auditoría de seguridad, funcionalidad, CRUD, infraestructura y documentación.       |
| [`07-plan-multinucleo.md`](./07-plan-multinucleo.md)                 | Brief, decisiones y fases del aislamiento por núcleo y del superadministrador.       |

## Respaldos y multi-núcleo

La base principal es `database/upel2026.db`. Los otros archivos son copias en frío;
**no se cambia la conexión dentro de un request**.

```bash
php artisan db:backup                 # VACUUM INTO a database/upel2026backup.db
php artisan db:backup --target=ruta   # respaldo en otra ruta (otro disco)
php artisan db:health-check           # PRAGMA de integridad de las 3 conexiones
php artisan db:restore ruta.db        # restaurar en modo mantenimiento
php artisan setup:reset --force       # volver a mostrar el asistente de configuración
```

El scheduler ejecuta `db:health-check` cada 5 minutos y `db:backup` cada hora (solo SQLite).
El panel **Sistema → Bases de Datos** permite crear respaldos y descargar una copia
ZIP protegida; el correo de la contraseña es opcional.

Los respaldos cifrados de la base se suben a Backblaze B2 con
`php artisan backup:run --only-db` (programado a diario) y se consultan en
**Sistema → Respaldos**, disponible solo para el superadministrador. Requieren las
variables `B2_*` y `BACKUP_PASSWORD` descritas en `.env.example`.

## Estado verificado

- `php artisan test --compact` → **592 pruebas aprobadas, 5699 aserciones**.
- `npm run types:check` → sin errores.
- `vendor/bin/pint --dirty --format agent` → sin cambios pendientes.
- `npm run build` → correcto.
- Última verificación: **5 de diciembre de 2026** (suite completa: 605 pruebas, 5741 aserciones).

## Cómo mantener esta documentación

1. Al cerrar un módulo nuevo, mover su descripción de `03-modulos-pendientes.md` a
   `02-modulos-actuales.md`.
2. Al corregir un fallo, mover su ficha de `04-correcciones-pendientes.md` a
   `05-correcciones-realizadas.md` indicando la fecha y los archivos tocados.
3. Si cambia el stack o los comandos de arranque, actualizar
   `01-informacion-del-proyecto.md`.

Los pasos 1 y 2 los aplica el asistente automáticamente al terminar y verificar el
trabajo, sin necesidad de pedirlo (ver regla _documentation backlog rules_ en
`AGENTS.md`). Un pendiente nunca debe seguir listado en `03`/`04` después de completarse,
ni duplicarse en `02`/`05`.
