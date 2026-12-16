import { usePage } from '@inertiajs/react';
import type { StudentEnrollmentNotice } from '@/types/student';

/**
 * EN: Shape of the enrollment window helpers exposed by the hook. All values
 * are read-only mirrors of the backend-computed `studentEnrollment` prop —
 * UI filtering only. The backend keeps enforcing the enrollment window and
 * the academic suspension on every route.
 * ES: Forma de los helpers de ventana de inscripción que expone el hook.
 * Todos los valores son espejos de solo lectura de la prop `studentEnrollment`
 * calculada en backend — filtrado solo de UI. El backend sigue validando la
 * ventana de inscripción y la suspensión académica en cada ruta.
 */
export type EnrollmentWindow = {
    /** EN: True when the window is open and the student is not suspended. | ES: Verdadero con la ventana abierta y sin suspensión. */
    canEnroll: boolean;
    /** EN: True when the enrollment window is open (suspension aside). | ES: Verdadero con la ventana de inscripción abierta (sin considerar suspensión). */
    isOpen: boolean;
    /** EN: True when the student has an academic suspension. | ES: Verdadero cuando el estudiante tiene suspensión académica. */
    isSuspended: boolean;
    /** EN: True when the enrollment sheet was already submitted. | ES: Verdadero cuando la planilla de inscripción ya fue enviada. */
    submitted: boolean;
    /** EN: Backend-computed suspension message (null when not suspended). | ES: Mensaje de suspensión calculado en backend (nulo sin suspensión). */
    suspensionMessage: string | null;
    /** EN: Resolution label of the suspension (null when not suspended). | ES: Etiqueta de resolución de la suspensión (nula sin suspensión). */
    suspensionResolution: string | null;
    /** EN: Closure reason: 'manual' | 'before' | 'after'. | ES: Motivo del cierre: 'manual' | 'before' | 'after'. */
    reason: string;
    /** EN: Window start date formatted as d/m/Y. | ES: Fecha de inicio de la ventana formateada d/m/Y. */
    startsAt: string;
    /** EN: Window end date formatted as d/m/Y. | ES: Fecha de cierre de la ventana formateada d/m/Y. */
    endsAt: string;
    /** EN: Enrollment module URL (empty outside the student portal). | ES: URL del módulo de inscripción (vacía fuera del portal estudiantil). */
    url: string;
};

/**
 * EN: Shared access to the student enrollment window shared by Inertia in a
 * single place, so the sidebar, the dashboard and any future view read the
 * same helpers instead of re-reading raw props.
 * ES: Acceso compartido y centralizado a la ventana de inscripción que Inertia
 * comparte, de modo que el menú lateral, el dashboard y cualquier vista futura
 * lean los mismos helpers en lugar de releer props crudas.
 */
export function useEnrollmentWindow(): EnrollmentWindow {
    const { studentEnrollment } = usePage<{
        studentEnrollment?: StudentEnrollmentNotice;
    }>().props;

    const isOpen = studentEnrollment?.is_open ?? false;
    const isSuspended = studentEnrollment?.is_suspended ?? false;

    return {
        isOpen,
        isSuspended,
        submitted: studentEnrollment?.submitted ?? false,
        suspensionMessage: studentEnrollment?.suspension_message ?? null,
        suspensionResolution: studentEnrollment?.suspension_resolution ?? null,
        reason: studentEnrollment?.reason ?? '',
        startsAt: studentEnrollment?.opens_at ?? '',
        endsAt: studentEnrollment?.closes_at ?? '',
        url: studentEnrollment?.url ?? '',
        canEnroll: isOpen && !isSuspended,
    };
}
