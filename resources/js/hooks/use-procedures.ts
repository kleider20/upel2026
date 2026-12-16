import { useState } from 'react';
import type { FormEvent } from 'react';
import { router, useForm } from '@inertiajs/react';
import { index as proceduresIndex } from '@/routes/admin/procedures';

/**
 * EN: Row shape of the student-procedures inbox as serialized by the backend.
 * UI-only: `update_url` and the download links are server-generated.
 * ES: Forma de la fila de la bandeja de trámites estudiantiles tal como la
 * serializa el backend. Solo UI: `update_url` y los enlaces de descarga los
 * genera el servidor.
 */
export type ProcedureRow = {
    id: number;
    tracking_code: string;
    type: string;
    type_label: string;
    reason: string;
    status: string;
    status_label: string;
    status_tone: string;
    admin_notes: string | null;
    student_name: string | null;
    student_email: string | null;
    student_code: string | null;
    identity_document: string | null;
    career: string | null;
    campus: string | null;
    reviewer: string | null;
    requested_at: string | null;
    reviewed_at: string | null;
    completed_at: string | null;
    payment_verified_at?: string | null;
    signed_at?: string | null;
    verification_code?: string | null;
    has_attachment: boolean;
    attachment_url: string | null;
    has_payment_receipt?: boolean;
    payment_receipt_url?: string | null;
    response_url: string | null;
    update_url: string;
    sign_url?: string;
    can_sign?: boolean;
    can_manage?: boolean;
};

export type ProcedureOption = { value: string; label: string };

/**
 * EN: Filter state of the procedures inbox (status, type, campus, search),
 * resolved server-side via `router.get`. UI filtering only; every visit is
 * re-authorized by the backend.
 * ES: Estado de filtros de la bandeja de trámites (estado, tipo, sede,
 * búsqueda), resuelto en servidor mediante `router.get`. Filtrado solo de UI;
 * el backend reautoriza cada visita.
 */
export function useProcedureFilters(filters: {
    status: string | null;
    type: string | null;
    search: string | null;
    campus_id: number | null;
}) {
    const [status, setStatus] = useState(filters.status ?? '');
    const [type, setType] = useState(filters.type ?? '');
    const [campusId, setCampusId] = useState(
        filters.campus_id ? String(filters.campus_id) : '',
    );
    const [search, setSearch] = useState(filters.search ?? '');

    const applyFilters = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        router.get(
            proceduresIndex.url(),
            {
                ...(status !== '' ? { status } : {}),
                ...(type !== '' ? { type } : {}),
                ...(search.trim() !== '' ? { search: search.trim() } : {}),
                ...(campusId !== '' ? { campus_id: campusId } : {}),
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    return {
        status,
        setStatus,
        type,
        setType,
        campusId,
        setCampusId,
        search,
        setSearch,
        applyFilters,
    };
}

/**
 * EN: Resolution flow of a single procedure: the resolution dialog state, the
 * client-side validation hints (rejection reason, 5 MB attachment limit) and
 * the final PATCH. The real authorization and validation live in the backend
 * `update` route.
 * ES: Flujo de resolución de un trámite: el estado del diálogo de resolución,
 * las validaciones de apoyo en cliente (motivo del rechazo, límite de 5 MB del
 * adjunto) y el PATCH final. La autorización y validación reales viven en la
 * ruta `update` del backend.
 */
export function useProcedureResolution(statuses: ProcedureOption[]) {
    const [selected, setSelected] = useState<ProcedureRow | null>(null);
    const [confirming, setConfirming] = useState(false);
    const [localError, setLocalError] = useState<string | null>(null);

    const form = useForm<{
        status: string;
        admin_notes: string;
        document: File | null;
    }>({
        status: statuses[0]?.value ?? 'en_proceso',
        admin_notes: '',
        document: null,
    });

    const openResolution = (procedure: ProcedureRow) => {
        form.reset();
        form.setData('status', statuses.find((s) => s.value === 'por_firma_decano')?.value ?? statuses[0]?.value ?? 'en_proceso');
        setLocalError(null);
        setSelected(procedure);
    };

    const closeResolution = () => {
        setSelected(null);
        setLocalError(null);
    };

    const prepareConfirmation = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (
            form.data.status === 'rechazado' &&
            form.data.admin_notes.trim().length < 5
        ) {
            setLocalError(
                'Debes explicar el motivo del rechazo (mínimo 5 caracteres).',
            );
            return;
        }

        if (
            form.data.document !== null &&
            form.data.document.size > 5 * 1024 * 1024
        ) {
            setLocalError('El documento oficial supera el límite de 5 MB.');
            return;
        }

        setLocalError(null);
        setConfirming(true);
    };

    const submitResolution = () => {
        if (!selected) {
            return;
        }

        form.patch(selected.update_url, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                setConfirming(false);
                setSelected(null);
                form.reset();
            },
            onFinish: () => setConfirming(false),
        });
    };

    return {
        selected,
        confirming,
        setConfirming,
        localError,
        setLocalError,
        form,
        openResolution,
        closeResolution,
        prepareConfirmation,
        submitResolution,
    };
}
