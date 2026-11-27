export type PreEnrollmentStatus = 'open' | 'before' | 'after' | 'manual';

/**
 * Días enteros que faltan para una fecha límite.
 */
export function daysUntil(target: string): number {
    const difference = new Date(target).getTime() - Date.now();

    return Math.max(0, Math.ceil(difference / 86_400_000));
}

function formatDate(value: string): string {
    return new Intl.DateTimeFormat('es-VE', {
        dateStyle: 'long',
        timeZone: 'America/Caracas',
    }).format(new Date(value));
}

function formatDateTime(value: string): string {
    return new Intl.DateTimeFormat('es-VE', {
        dateStyle: 'long',
        timeStyle: 'short',
        timeZone: 'America/Caracas',
    }).format(new Date(value));
}

/**
 * Texto del estado de la preinscripción para el tooltip del encabezado.
 */
export function preEnrollmentTooltip(
    status: PreEnrollmentStatus,
    opensAt: string,
    closesAt: string,
): string {
    if (status === 'open') {
        return 'Ya puedes iniciar tu proceso de preinscripción en línea.';
    }

    if (status === 'before') {
        return `Las preinscripciones abren el ${formatDateTime(opensAt)} (GMT-4). Faltan ${daysUntil(opensAt)} días.`;
    }

    if (status === 'after') {
        return `Las preinscripciones cerraron el ${formatDate(closesAt)}.`;
    }

    return 'Las preinscripciones están cerradas en este momento. Vuelve a intentarlo más tarde.';
}

/**
 * Texto breve del estado de la preinscripción para el menú móvil.
 */
export function preEnrollmentHint(
    status: PreEnrollmentStatus,
    opensAt: string,
    closesAt: string,
): string {
    if (status === 'open') {
        return 'Preinscripciones abiertas en línea.';
    }

    if (status === 'before') {
        return `Preinscripciones abren el ${formatDate(opensAt)}. Faltan ${daysUntil(opensAt)} días.`;
    }

    if (status === 'after') {
        return `Preinscripciones cerradas el ${formatDate(closesAt)}.`;
    }

    return 'Preinscripciones cerradas temporalmente.';
}

/**
 * Texto principal de la sección de inscripción de la landing.
 */
export function preEnrollmentCallToAction(
    status: PreEnrollmentStatus,
    opensAt: string,
    closesAt: string,
): string {
    if (status === 'open') {
        return 'Las preinscripciones están abiertas. Inicia tu proceso en línea y asegura tu cupo en la universidad de los educadores.';
    }

    if (status === 'before') {
        return `Las preinscripciones abren el ${formatDateTime(opensAt)} (GMT-4). Faltan ${daysUntil(opensAt)} días para comenzar tu camino docente.`;
    }

    if (status === 'after') {
        return `Las preinscripciones cerraron el ${formatDate(closesAt)}. Si ya registraste tu solicitud, puedes consultar su estado.`;
    }

    return 'Las preinscripciones están cerradas en este momento. Vuelve a intentarlo más tarde.';
}
