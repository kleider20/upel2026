# Regla de Control de Versiones (Git)

1. **Commit autom?tico en espa?ol al finalizar cada tarea:**
   - Al completar cualquier cambio o petici?n, y **?nicamente despu?s** de verificar que `vendor/bin/pint --dirty --format agent`, `npm run types:check` (si hubo cambios frontend/TS) y `php artisan test --compact` pasen en verde, ejecuta obligatoriamente:
     ```bash
     git add .
     git commit -m "tipo: descripci?n clara y concisa de los cambios realizados en espa?ol"
     ```
   - Usa un prefijo convencional cuando aplique (`feat`, `fix`, `refactor`, `test`, `docs`, `chore`).
   - **Nunca ejecutes `git push` sin autorizaci?n expl?cita del usuario.**
   - Si detectas un problema concreto (marcadores de conflicto, credenciales/secretos en el diff, estado roto), detente y rep?rtalo en lugar de hacer commit.
