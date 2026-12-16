import { useState } from 'react';
import type { FormEvent } from 'react';
import { router, useForm } from '@inertiajs/react';
import {
    convert as convertAdmission,
    status as updateAdmissionStatus,
} from '@/routes/admin/admissions';
import { index as admissionsIndex } from '@/routes/admin/admissions';

/**
 * EN: Row shape of the paginated admissions inbox as serialized by the
 * backend. UI-only: authorization flags (`can_edit` / `can_delete`) are
 * computed server-side and only control link/button visibility.
 * ES: Forma de la fila de la bandeja paginada de admisiones tal como la
 * serializa el backend. Solo UI: las banderas de autorización (`can_edit` /
 * `can_delete`) se calculan en el servidor y solo controlan la visibilidad de
 * enlaces y botones.
 */
export type AdmissionRow = {
    id: number;
    code: string;
    applicant: string;
    id_number: string;
    email: string;
    career: string;
    modality: string;
    average: string;
    status: string;
    status_label: string;
    status_tone: string;
    submitted_at: string | null;
    url: string;
    edit_url: string;
    delete_url: string;
    can_edit: boolean;
    can_delete: boolean;
};

/**
 * EN: Filters + search + pagination state of the admissions inbox, resolved
 * server-side via `router.get`. UI filtering only; the backend re-authorizes
 * every visit.
 * ES: Estado de filtros, búsqueda y paginación de la bandeja de admisiones,
 * resuelto en servidor mediante `router.get`. Filtrado solo de UI; el backend
 * reautoriza cada visita.
 */
export function useAdmissionFilters(filters: {
    status: string | null;
    search: string | null;
}) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [status, setStatus] = useState(filters.status ?? '');

    const hasFilters = search.trim() !== '' || status !== '';

    const applyFilters = (nextStatus: string, nextSearch: string) => {
        const params: Record<string, string> = {};

        if (nextSearch.trim() !== '') {
            params.search = nextSearch.trim();
        }

        if (nextStatus !== '') {
            params.status = nextStatus;
        }

        router.get(admissionsIndex.url(), params, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const submitSearch = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        applyFilters(status, search);
    };

    const clearFilters = () => {
        setSearch('');
        setStatus('');
        applyFilters('', '');
    };

    return {
        search,
        setSearch,
        status,
        setStatus,
        hasFilters,
        applyFilters,
        submitSearch,
        clearFilters,
    };
}

/**
 * EN: Deletion flow of the admissions inbox (confirmation state + router
 * call). The real authorization lives in the backend `delete` route.
 * ES: Flujo de eliminación de la bandeja de admisiones (estado de confirmación
 * + llamada router). La autorización real vive en la ruta `delete` del
 * backend.
 */
export function useAdmissionDelete() {
    const [admissionToDelete, setAdmissionToDelete] =
        useState<AdmissionRow | null>(null);
    const [deleting, setDeleting] = useState(false);

    const confirmDeleteAdmission = () => {
        if (!admissionToDelete) {
            return;
        }

        setDeleting(true);
        router.delete(admissionToDelete.delete_url, {
            preserveScroll: true,
            onSuccess: () => setAdmissionToDelete(null),
            onFinish: () => setDeleting(false),
        });
    };

    return {
        admissionToDelete,
        setAdmissionToDelete,
        deleting,
        confirmDeleteAdmission,
    };
}

/**
 * EN: Status transition form of the admission detail page. The allowed
 * transitions come from the backend; the PATCH target is the Wayfinder
 * `status` route.
 * ES: Formulario de transición de estado del expediente de admisión. Las
 * transiciones permitidas provienen del backend; el destino del PATCH es la
 * ruta `status` de Wayfinder.
 */
export function useAdmissionStatusForm(
    admission: { code: string },
    transitions: { value: string; label: string }[],
) {
    const statusForm = useForm({
        status: transitions[0]?.value ?? '',
        note: '',
    });

    const submitStatus = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        statusForm.patch(
            updateAdmissionStatus.url({ admission: admission.code }),
            {
                preserveScroll: true,
                onSuccess: () => statusForm.reset('note'),
            },
        );
    };

    return { statusForm, submitStatus };
}

/**
 * EN: Convert-to-student and delete actions of the admission detail page,
 * including their confirmation state. Authorization was already resolved by
 * the backend (`can_convert`, `can_delete`).
 * ES: Acciones de conversión a estudiante y eliminación del expediente de
 * admisión, incluido su estado de confirmación. La autorización ya fue
 * resuelta por el backend (`can_convert`, `can_delete`).
 */
export function useAdmissionActions(admission: {
    code: string;
    delete_url: string;
}) {
    const [confirmConvertOpen, setConfirmConvertOpen] = useState(false);
    const [confirmDeleteOpen, setConfirmDeleteOpen] = useState(false);
    const [converting, setConverting] = useState(false);
    const [deleting, setDeleting] = useState(false);

    const handleConvert = () => {
        setConverting(true);
        router.post(
            convertAdmission.url({ admission: admission.code }),
            {},
            {
                preserveScroll: true,
                onSuccess: () => setConfirmConvertOpen(false),
                onFinish: () => setConverting(false),
            },
        );
    };

    const handleDelete = () => {
        setDeleting(true);
        router.delete(admission.delete_url, {
            onFinish: () => setDeleting(false),
        });
    };

    return {
        confirmConvertOpen,
        setConfirmConvertOpen,
        confirmDeleteOpen,
        setConfirmDeleteOpen,
        converting,
        deleting,
        handleConvert,
        handleDelete,
    };
}

export type AdmissionOption = { value: string; label: string };

export type AdmissionCareer = {
    id: number;
    name: string;
    offerings: { modality: string; schedule: string; shift: string }[];
};

export type AdmissionFormData = {
    first_name: string;
    last_name: string;
    nationality: string;
    id_number: string;
    birth_date: string;
    gender: string;
    marital_status: string;
    email: string;
    phone: string;
    address: string;
    career_id: number;
    modality: string;
    schedule: string;
    shift: string;
    high_school: string;
    high_school_year: number;
    high_school_average: number;
};

/**
 * EN: Edit form of an admission, including the career → modality → schedule →
 * shift cascade. Purely presentational state; validation and persistence stay
 * in the backend `update` route.
 * ES: Formulario de edición de una admisión, incluida la cascada
 * carrera → modalidad → horario → turno. Estado puramente presentacional; la
 * validación y la persistencia quedan en la ruta `update` del backend.
 */
export function useAdmissionEditForm(
    admission: AdmissionFormData,
    careers: AdmissionCareer[],
    modalities: AdmissionOption[],
    schedules: AdmissionOption[],
    shifts: AdmissionOption[],
    updateUrl: string,
) {
    const form = useForm<AdmissionFormData>({
        first_name: admission.first_name,
        last_name: admission.last_name,
        nationality: admission.nationality,
        id_number: admission.id_number,
        birth_date: admission.birth_date,
        gender: admission.gender,
        marital_status: admission.marital_status,
        email: admission.email,
        phone: admission.phone,
        address: admission.address,
        career_id: admission.career_id,
        modality: admission.modality,
        schedule: admission.schedule,
        shift: admission.shift,
        high_school: admission.high_school,
        high_school_year: admission.high_school_year,
        high_school_average: admission.high_school_average,
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.put(updateUrl, { preserveScroll: true });
    };

    const selectedCareer = careers.find(
        (career) => career.id === Number(form.data.career_id),
    );
    const offerings = selectedCareer?.offerings ?? [];
    const careerOptions = careers.map((career) => ({
        value: String(career.id),
        label: career.name,
    }));

    const optionLabel = (options: AdmissionOption[], value: string): string =>
        options.find((option) => option.value === value)?.label ?? value;

    const offeringOptions = (
        available: string[],
        current: string,
        options: AdmissionOption[],
    ): AdmissionOption[] => {
        const values = [...new Set([...available, current])].filter(Boolean);

        return values.map((value) => ({
            value,
            label: optionLabel(options, value),
        }));
    };

    const availableModalities = offeringOptions(
        offerings.map((offering) => offering.modality),
        form.data.modality,
        modalities,
    );
    const matchingSchedules = offerings
        .filter((offering) => offering.modality === form.data.modality)
        .map((offering) => offering.schedule);
    const availableSchedules = offeringOptions(
        matchingSchedules,
        form.data.schedule,
        schedules,
    );
    const matchingShifts = offerings
        .filter(
            (offering) =>
                offering.modality === form.data.modality &&
                offering.schedule === form.data.schedule,
        )
        .map((offering) => offering.shift);
    const availableShifts = offeringOptions(
        matchingShifts,
        form.data.shift,
        shifts,
    );

    const changeCareer = (value: string) => {
        const careerId = Number(value);
        const firstOffering = careers
            .find((career) => career.id === careerId)
            ?.offerings.at(0);

        form.setData({
            ...form.data,
            career_id: careerId,
            ...(firstOffering
                ? {
                      modality: firstOffering.modality,
                      schedule: firstOffering.schedule,
                      shift: firstOffering.shift,
                  }
                : {}),
        });
    };

    const changeModality = (value: string) => {
        const firstOffering = offerings.find(
            (offering) => offering.modality === value,
        );

        form.setData({
            ...form.data,
            modality: value,
            ...(firstOffering
                ? {
                      schedule: firstOffering.schedule,
                      shift: firstOffering.shift,
                  }
                : {}),
        });
    };

    const changeSchedule = (value: string) => {
        const firstOffering = offerings.find(
            (offering) =>
                offering.modality === form.data.modality &&
                offering.schedule === value,
        );

        form.setData({
            ...form.data,
            schedule: value,
            ...(firstOffering ? { shift: firstOffering.shift } : {}),
        });
    };

    return {
        form,
        submit,
        careerOptions,
        availableModalities,
        availableSchedules,
        availableShifts,
        changeCareer,
        changeModality,
        changeSchedule,
    };
}
