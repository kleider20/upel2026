import { useCallback, useEffect, useMemo, useState } from 'react';
import type { CampusOption } from '@/data/campuses';

/**
 * EN: Storage keys and lifetime for the visitor's campus selection.
 * ES: Claves de almacenamiento y vigencia de la sede elegida por el visitante.
 */
export const SELECTED_CAMPUS_STORAGE_KEY = 'upel_selected_campus';
const SELECTED_CAMPUS_COOKIE_MAX_AGE = 60 * 60 * 24 * 365;

/**
 * EN: Read the persisted campus id from local storage, falling back to the cookie.
 * ES: Lee el id de sede guardado en localStorage y, si no existe, desde la cookie.
 */
export function readStoredCampusId(campuses: CampusOption[]): number | null {
    if (typeof window === 'undefined') {
        return null;
    }

    const cookieValue = document.cookie
        .split('; ')
        .find((entry) =>
            entry.startsWith(`${SELECTED_CAMPUS_STORAGE_KEY}=`),
        )
        ?.split('=')[1];
    const storedValue = window.localStorage.getItem(
        SELECTED_CAMPUS_STORAGE_KEY,
    );
    const rawValue = storedValue ?? cookieValue;

    if (!rawValue) {
        return null;
    }

    const campus = campuses.find(
        (candidate) =>
            String(candidate.id) === rawValue ||
            candidate.slug === rawValue ||
            candidate.code === rawValue,
    );

    return campus?.id ?? null;
}

/**
 * EN: Persist the selection in local storage + cookie. The URL is never touched,
 * so choosing a campus keeps the address clean (no `?sede=` query string).
 * ES: Guarda la selección en localStorage + cookie. La URL nunca se modifica,
 * de modo que elegir una sede mantiene la dirección limpia (sin `?sede=`).
 */
export function persistSelectedCampus(campus: CampusOption | null): void {
    if (typeof window === 'undefined') {
        return;
    }

    if (campus === null) {
        window.localStorage.removeItem(SELECTED_CAMPUS_STORAGE_KEY);
        document.cookie = `${SELECTED_CAMPUS_STORAGE_KEY}=; path=/; max-age=0; samesite=lax`;

        return;
    }

    window.localStorage.setItem(
        SELECTED_CAMPUS_STORAGE_KEY,
        String(campus.id),
    );
    document.cookie = `${SELECTED_CAMPUS_STORAGE_KEY}=${campus.id}; path=/; max-age=${SELECTED_CAMPUS_COOKIE_MAX_AGE}; samesite=lax`;
}

/**
 * EN: Accept the server-provided id only when it matches a selectable campus.
 * ES: Acepta el id enviado por el servidor solo si corresponde a una sede elegible.
 */
function normalizeInitialCampusId(
    campuses: CampusOption[],
    initialCampusId: number | null,
): number | null {
    if (initialCampusId === null) {
        return null;
    }

    return campuses.some((campus) => campus.id === initialCampusId)
        ? initialCampusId
        : null;
}

export type UseSelectedCampusResult = {
    selectedCampusId: number | null;
    selectedCampus: CampusOption | null;
    selectCampus: (campus: CampusOption | null) => void;
};

/**
 * EN: React state + persistent storage for the landing campus selector.
 * ES: Estado de React + persistencia para el selector de sedes de la landing.
 *
 * The server may hydrate `initialCampusId` from the `upel_selected_campus`
 * cookie; any later change stays in memory and in storage without navigating.
 * El servidor puede hidratar `initialCampusId` desde la cookie
 * `upel_selected_campus`; los cambios posteriores quedan en memoria y en el
 * almacenamiento sin navegar.
 */
export function useSelectedCampus(
    campuses: CampusOption[],
    initialCampusId: number | null = null,
): UseSelectedCampusResult {
    const [selectedCampusId, setSelectedCampusId] = useState<number | null>(
        () => normalizeInitialCampusId(campuses, initialCampusId),
    );

    useEffect(() => {
        setSelectedCampusId(
            (current) => current ?? readStoredCampusId(campuses),
        );
    }, [campuses]);

    const selectedCampus = useMemo(
        () => campuses.find((campus) => campus.id === selectedCampusId) ?? null,
        [campuses, selectedCampusId],
    );

    const selectCampus = useCallback((campus: CampusOption | null) => {
        setSelectedCampusId(campus?.id ?? null);
        persistSelectedCampus(campus);
    }, []);

    return { selectedCampusId, selectedCampus, selectCampus };
}
