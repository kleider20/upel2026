# Regla de Control de Versiones (Git)

1. **Commit automático en español al finalizar cada tarea:**
   - Al completar cualquier cambio o petición, y **únicamente después** de verificar que `vendor/bin/pint --dirty --format agent`, `npm run types:check` (si hubo cambios frontend/TS) y `php artisan test --compact` pasen en verde, ejecuta obligatoriamente:
     ```bash
     git add .
     git commit -m "tipo: descripción clara y concisa de los cambios realizados en español"
     ```
   - Usa un prefijo convencional cuando aplique (`feat`, `fix`, `refactor`, `test`, `docs`, `chore`).
   - **Nunca ejecutes `git push` sin autorización explícita del usuario.**
   - Si detectas un problema concreto (marcadores de conflicto, credenciales/secretos en el diff, estado roto), detente y repórtalo en lugar de hacer commit.
