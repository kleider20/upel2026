# 07 · Plan multi-núcleo (brief acordado)

> Fecha de acuerdo: 27 de noviembre de 2026.
> Este archivo sigue el avance por fases. Se actualiza al terminar cada fase.

> **Actualización del 4 de diciembre de 2026.** Las decisiones de jerarquía de núcleos
> (`tipo`, `nucleo_padre_id`, principal/secundario/independiente) quedan sustituidas por
> el esquema de sede única por estado (`estados.principal_nucleo_id`) descrito en el
> módulo pendiente 23 de [`03-modulos-pendientes.md`](./03-modulos-pendientes.md). Los
> respaldos de la base ya no usan un disco local: se cifran y suben a Backblaze B2; los
> documentos viven en un bucket S3 aparte con versionado y Object Lock (sección 22 de
> [`02-modulos-actuales.md`](./02-modulos-actuales.md)).

## Decisiones acordadas

- El problema real es **aislar datos por núcleo**, no cambiar de BD en caliente.
- **Una sola BD de verdad.** Los otros archivos son snapshots en frío con
  `VACUUM INTO` cada 1 hora, retención 48 horarias + 30 diarias y restauración
  explícita con `php artisan db:restore` en modo mantenimiento. Health check con
  `PRAGMA integrity_check`.
- Respaldos: disco configurable en `config/filesystems.php` (local por defecto en
  Wasmer, remoto cuando se contrate). Descarga en ZIP con contraseña aleatoria
  mostrada en pantalla y enviada por correo si está configurado; si el correo
  falla se muestra «copia lista; no se pudo enviar el correo».
- Wizard de instalación real solo para instalaciones nuevas. La instancia actual
  se marca configurada por migración de datos; para probarlo se usa
  `setup:reset` sobre una BD limpia. Datos de desarrollo descartables.
- Migraciones `add_*_to_*_table` y `grant_*` se fusionan en su migración de
  creación / seeder correspondiente con `migrate:fresh`.
- Núcleos con jerarquía principal / secundario / independiente. Administrador
  elige el sucesor cuando el principal cierra (nada de promociones automáticas).
- `nucleo_id = null` hereda del núcleo principal (`COALESCE`); no significa
  "global". Si se necesita contenido global se usa un flag explícito.
- Landing matriz `/` con menú **Núcleos** → listado por ciudad/estado →
  `/nucleos/{slug}` con carreras, profesores y noticias de ese núcleo.
- Login sin núcleo en la URL: búsqueda de usuario sin scope, núcleo fijado en
  sesión al autenticar. Una sola cuenta por persona; `users.nucleo_id` mutable.
- Traslados con tabla de historial (cierre, archivado, recepción, lectura,
  actor, razón). Modal informativo con `transferencia_leida_at`; el admin puede
  forzar la asignación y el aviso queda como banner persistente. Historial
  antiguo visible solo para el afectado y el admin. Docentes: solicitud,
  aprobación admin, materias se llevan, horarios viejos se archivan y se crean
  nuevos. Graduados: mismo esquema que estudiantes.
- Fuera de HTTP no hay núcleo implícito (fail-closed). Comandos globales usan
  `withoutGlobalScope('nucleo')` explícitamente. Factories con `nucleo_id = 1`
  y tests con `actingAs` heredan el contexto del usuario.
- Un único superadministrador con todos los permisos y `sees_all_nucleos`. Es la
  excepción del aislamiento por núcleo y la única cuenta que puede socorrer a roles
  administrativos. Su rescate es exclusivamente por Artisan; el panel no puede
  asignar el rol ni cambiar su contraseña.

## Extensión del 29 de noviembre de 2026

Se cerró el diseño de rescate de contraseñas descrito en
[`02-modulos-actuales.md`](./02-modulos-actuales.md#19-superadministrador-y-rescate-de-contraseñas-29-de-noviembre-de-2026):
permiso `users.password.reset`, botón en estudiantes/profesores/admisiones, modal de
revelación única reutilizado y comando `users:reset-password`. Admin, decano y
coordinador siguen limitados a su núcleo aunque tengan `sees_all_nucleos`; el
superadministrador queda fuera de ese límite y fuera del panel para rescates.

## Fases y estado

| Fase | Descripción | Estado |
| ---- | ----------- | ------ |
| 1 | Esquema: núcleos, jerarquía, `nucleo_id`, settings, traslados, seeders y aplanado de migraciones | ✅ Listo · `migrate:fresh --seed` y 488 pruebas aprobadas |
| 2 | Modelos, trait `BelongsToNucleo` y servicios de contexto | ✅ Listo · trait en 15 modelos, 4 servicios singletons y 488 pruebas aprobadas |
| 3 | Middleware: contexto, configuración y health check; comandos | ✅ Listo · 4 middlewares, 4 comandos, scheduler y 488 pruebas aprobadas |
| 4 | Controladores, requests y rutas admin | ✅ Listo · database-manager y rutas bajo `/admin/dashboard` (la pantalla `system-settings` fue eliminada luego por obsoleta) |
| 5 | UI React: setup wizard, hub/nodos, panel de núcleos y respaldos | ✅ Listo · 3 pasos, `/nucleos`, menú Núcleos y panel Sistema |
| 6 | Documentos: entidad académica y código de verificación | ✅ Listo · planilla y PDF de horario con núcleo activo |
| 7 | Pruebas Pest y verificación final | ✅ Listo · 492 pruebas aprobadas, types:check, Pint, build y Larastan |

## Criterios de aceptación

- [ ] Admin cambia el núcleo activo desde el panel sin tocar `.env`.
- [ ] Al cambiar el contexto, el panel muestra solo datos de ese núcleo.
- [ ] Planilla y PDF de horario muestran la Entidad Académica del núcleo.
- [ ] Respaldo manual y restauración documentados; ZIP protegido descargable.
- [ ] `php artisan test --compact` con ≥ 488 pruebas aprobadas.
- [ ] `npm run types:check`, Pint y Larastan sin errores nuevos.

## Fuera de alcance

- No cambiar Fortify ni eliminar módulos actuales.
- No crear carpetas raíz nuevas sin aprobación.
- No modificar el diseño visual salvo el menú Núcleos autorizado.
