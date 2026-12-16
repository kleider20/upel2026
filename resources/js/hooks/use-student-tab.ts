import { studentTabHrefs, type StudentTab } from '@/data/student-nav';
import { useCurrentUrl } from '@/hooks/use-current-url';

/**
 * EN: Derives the active student tab from the current URL: the tab whose
 * href is the longest prefix match of the page URL wins (e.g.
 * `/dashboard/estudiante/inscripciones/planilla` -> `inscripciones`). The
 * optional `explicit` argument is a fallback for pages outside the nav tree
 * (e.g. the confirm-password screen) and always takes precedence when given.
 * Pure UI concern: it only drives highlighting and header titles.
 * ES: Deriva la pestaña activa del portal estudiantil a partir de la URL
 * actual: gana la pestaña cuyo href coincida con el prefijo más largo de la
 * URL de la página (p. ej.
 * `/dashboard/estudiante/inscripciones/planilla` -> `inscripciones`). El
 * argumento `explicit` es un respaldo opcional para páginas fuera del árbol
 * de navegación (p. ej. confirmar contraseña) y siempre tiene prioridad.
 * Preocupación solo de UI: solo define el resaltado y los títulos del encabezado.
 */
export function useStudentActiveTab(
    explicit?: StudentTab | null,
): StudentTab | null {
    const { isCurrentOrParentUrl } = useCurrentUrl();

    let derived: { tab: StudentTab; length: number } | null = null;

    for (const tab of Object.keys(studentTabHrefs) as StudentTab[]) {
        const href = studentTabHrefs[tab];

        if (
            isCurrentOrParentUrl(href) &&
            (derived === null || href.length > derived.length)
        ) {
            derived = { tab, length: href.length };
        }
    }

    return explicit ?? derived?.tab ?? null;
}
