/**
 * Docente del claustro publicado en la landing. Los datos salen del perfil
 * docente registrado en la base de datos; `avatar_url` es la fotografía tipo
 * carnet que el profesor carga desde su portal.
 */

import type { CampusScoped } from '@/data/campuses';

export type LandingTeacher = CampusScoped & {
    id: number;
    name: string;
    role: string;
    bio: string;
    email: string;
    avatar_url: string | null;
};
