import { ShieldCheck, UserRound } from 'lucide-react';
import type { NavSection } from '@/hooks/use-nav-filter';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';

/**
 * EN: Shared "Cuenta y Servicios" section used by every portal. Each portal
 * passes its own profile route (professors keep their dedicated one).
 * ES: Sección compartida de «Cuenta y Servicios» usada por todos los portales.
 * Cada portal pasa su propia ruta de perfil (el docente conserva la suya).
 */
export function accountSection(profileHref: string): NavSection {
    return {
        key: 'account',
        label: 'Cuenta y Servicios',
        items: [
            {
                key: profileHref,
                label: 'Mi perfil',
                href: profileHref,
                icon: UserRound,
            },
            {
                key: editSecurity.url(),
                label: 'Seguridad',
                href: editSecurity.url(),
                icon: ShieldCheck,
            },
        ],
    };
}
