# Documentación del proyecto UPEL 2026

Esta carpeta reúne la documentación funcional y técnica de la plataforma académica de la
Universidad Pedagógica Experimental Libertador (UPEL).

## Índice

| Archivo | Contenido |
| --- | --- |
| [`01-informacion-del-proyecto.md`](./01-informacion-del-proyecto.md) | Contexto, alcance, stack, estructura, instalación, credenciales y modelo de datos. |
| [`02-modulos-actuales.md`](./02-modulos-actuales.md) | Módulos implementados y funcionalidades disponibles hoy. |
| [`03-modulos-pendientes.md`](./03-modulos-pendientes.md) | Módulos y funcionalidades que aún no se han construido. |
| [`04-correcciones-pendientes.md`](./04-correcciones-pendientes.md) | Errores, deudas técnicas e inconsistencias detectadas y aún abiertas. |
| [`05-correcciones-realizadas.md`](./05-correcciones-realizadas.md) | Historial de correcciones ya aplicadas y verificadas. |
| [`06-auditoria.md`](./06-auditoria.md) | Auditoría de seguridad, funcionalidad, CRUD, infraestructura y documentación. |
| [`07-plan-multinucleo.md`](./07-plan-multinucleo.md) | Brief, decisiones y fases del aislamiento por núcleo y del superadministrador. |
| [`08-esquema-bd-y-seeders.md`](./08-esquema-bd-y-seeders.md) | Esquema real completo de BD (tablas/columnas/índices/FKs), modelos/relaciones, seeders, factories y traits. |
| [`09-arquitectura-archivos-y-controladores.md`](./09-arquitectura-archivos-y-controladores.md) | Árbol completo de archivos, controladores/métodos, requests/services/middleware/support/enums/mail/commands y mapa completo de rutas. |

### Carpeta `auditoria/` — estudio de arquitectura frontend (solo análisis)

| Archivo | Contenido |
| --- | --- |
| [`auditoria/01-diagnostico-y-viabilidad-hooks.md`](./auditoria/01-diagnostico-y-viabilidad-hooks.md) | Estado actual de hooks, layouts, sidebars y permisos compartidos; duplicaciones y evaluación de viabilidad (stack real: Laravel 13, Inertia v3, React 19, Spatie Permission 8). |
| [`auditoria/02-arquitectura-access-y-sidebar-unificada.md`](./auditoria/02-arquitectura-access-y-sidebar-unificada.md) | Diseño técnico de `useAccess()` y `useNavFilter(navConfig)`: contratos, convivencia de portales y badges dinámicos. |
| [`auditoria/03-catalogo-hooks-dominio-y-plan-fases.md`](./auditoria/03-catalogo-hooks-dominio-y-plan-fases.md) | Catálogo de hooks de dominio propuestos, consolidación backend opcional y plan por fases (sin ejecutar código hasta aprobación). |

## Convenciones vigentes (verificadas)

- Identificadores internos en **inglés** (clases, métodos, rutas internas `->name()`, columnas/tablas de sede/geografía, seeders).
- Textos visibles al usuario en **español** (UI, validaciones, correos, PDFs, rutas/URIs visibles).
- Comentarios en formato bilingüe **EN + ES** cuando aplique (regla de proyecto).
- Wayfinder generado en `resources/js/routes` y `resources/js/actions` (no editar a mano).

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

## Estado verificado (16 de diciembre de 2026)

- `php artisan test --compact` → **707 pruebas aprobadas, 6748 aserciones**.
- `npm run types:check` → sin errores.
- `vendor/bin/pint --dirty --format agent` → sin cambios pendientes.
- `npm run build` → correcto.
- Última verificación documental/código: **16 de diciembre de 2026**.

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
