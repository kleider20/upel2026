import { useEffect, useState } from 'react';
import type { FormEvent } from 'react';
import { router, useForm } from '@inertiajs/react';
import { index as directoryIndex } from '@/routes/admin/document-directory';

/**
 * EN: Shared row shapes of the document directory as serialized by the
 * backend. The directory tree, its folders and its physical files are built
 * server-side; the client only expands/collapses rows and posts to the
 * server-generated action URLs. UI-only: the real authorization lives in the
 * backend routes.
 * ES: Formas compartidas de las filas del directorio documental tal como las
 * serializa el backend. El árbol del directorio, sus carpetas y sus archivos
 * físicos se construyen en servidor; el cliente solo expande/contrae filas y
 * envía a las URLs de acción generadas por el servidor. Solo UI: la
 * autorización real vive en las rutas del backend.
 */
export type SortKey =
    | 'code'
    | 'applicant'
    | 'id_number'
    | 'campus'
    | 'documents'
    | 'created_at';

export type DocumentRow = {
    id: number;
    type: string;
    type_label: string;
    original_name: string;
    path: string;
    size: string;
    status: string;
    is_previewable: boolean;
    preview_url: string;
    download_url: string;
};

export type FolderFileRow = {
    id: number | null;
    document_id: number | null;
    name: string;
    original_name: string;
    path: string;
    size: number;
    human_size: string;
    type: string;
    type_label: string;
    status: string | null;
    status_label: string | null;
    is_previewable: boolean;
    view_url: string;
    preview_url: string;
    download_url: string;
    can_move: boolean;
    revision_id?: number | null;
    notes?: string | null;
    reviewed_at?: string | null;
    approve_url?: string | null;
    reject_url?: string | null;
    retry_url?: string | null;
};

export type FolderRow = {
    name: string;
    path: string;
    files: FolderFileRow[];
};

export type RevisionRow = {
    id: number;
    type: string;
    type_label: string;
    original_name: string;
    path: string;
    size: string;
    status: string;
    status_label: string;
    notes: string | null;
    reviewed_at: string | null;
    is_previewable: boolean;
    preview_url: string;
    approve_url: string;
    reject_url: string;
    retry_url: string;
};

export type AdmissionRow = {
    id: number;
    code: string;
    applicant: string;
    id_number: string;
    formatted_id_number: string;
    is_duplicated: boolean;
    campus: string;
    campus_id: number;
    documents_count: number;
    physical_files_count: number;
    documents: DocumentRow[];
    folders: FolderRow[];
    revisions: RevisionRow[];
    move_campus_url: string;
    correct_url: string;
    trash_url: string;
};

export type DestinationResult = {
    id: number;
    code: string;
    id_number: string;
    formatted_id_number: string;
    applicant: string;
    campus_id: number;
    campus_label: string;
};

export type DirectoryOption = { value: string; label: string };

/**
 * EN: Search, campus filter and sorting of the directory index, resolved
 * server-side via `router.get`. `onVisit` lets the page collapse the tree
 * between visits, mirroring the previous inline behavior.
 * ES: Búsqueda, filtro de núcleo y orden del índice del directorio, resueltos
 * en servidor mediante `router.get`. `onVisit` permite a la página contraer el
 * árbol entre visitas, replicando el comportamiento en línea anterior.
 */
export function useDirectoryFilters(
    filters: {
        search: string;
        campus_id: number | null;
        sort: SortKey;
        direction: 'asc' | 'desc';
    },
    onVisit?: () => void,
) {
    const [search, setSearch] = useState(filters.search);
    const [campusId, setCampusId] = useState(String(filters.campus_id ?? ''));

    const activeFilters = (): Record<string, string | number> => ({
        ...(search.trim() ? { search: search.trim() } : {}),
        ...(campusId ? { campus_id: Number(campusId) } : {}),
        ...(filters.sort !== 'created_at' ? { sort: filters.sort } : {}),
        ...(filters.direction !== 'desc' ? { direction: filters.direction } : {}),
    });

    const visit = (params: Record<string, string | number>) => {
        onVisit?.();
        router.get(directoryIndex.url(), params, {
            preserveScroll: true,
            replace: true,
        });
    };

    const submitSearch = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        visit(activeFilters());
    };

    const sortBy = (key: SortKey) => {
        const direction =
            filters.sort === key && filters.direction === 'asc' ? 'desc' : 'asc';

        visit({
            ...activeFilters(),
            sort: key,
            direction,
        });
    };

    return {
        search,
        setSearch,
        campusId,
        setCampusId,
        submitSearch,
        sortBy,
    };
}

/**
 * EN: Expansion state of the admissions tree and its subfolders. Keys are
 * stable (`id` / `id:folderPath`), so the state survives re-renders without
 * depending on label text.
 * ES: Estado de expansión del árbol de expedientes y sus subcarpetas. Las
 * claves son estables (`id` / `id:folderPath`), de modo que el estado sobrevive
 * a los re-renderizados sin depender del texto de las etiquetas.
 */
export function useDirectoryTree(admissions: { data: AdmissionRow[] }) {
    const [expanded, setExpanded] = useState<number[]>([]);
    const [expandedFolders, setExpandedFolders] = useState<string[]>([]);

    const allExpanded =
        admissions.data.length > 0 &&
        admissions.data.every((admission) => expanded.includes(admission.id));

    const resetExpanded = () => {
        setExpanded([]);
    };

    const isExpanded = (id: number) => expanded.includes(id);

    const toggleRow = (id: number) => {
        setExpanded((current) =>
            current.includes(id)
                ? current.filter((value) => value !== id)
                : [...current, id],
        );
    };

    /**
     * Folder row key: admission + folder path.
     * Clave de subcarpeta: admisión + ruta de carpeta.
     */
    const folderKey = (admissionId: number, folderPath: string): string =>
        admissionId + ':' + folderPath;
    const isFolderExpanded = (
        admissionId: number,
        folderPath: string,
    ): boolean => expandedFolders.includes(folderKey(admissionId, folderPath));
    const toggleFolder = (admissionId: number, folderPath: string): void => {
        const key = folderKey(admissionId, folderPath);
        setExpandedFolders((current) =>
            current.includes(key)
                ? current.filter((value) => value !== key)
                : [...current, key],
        );
    };

    const toggleAll = () => {
        setExpanded(allExpanded ? [] : admissions.data.map((admission) => admission.id));
        setExpandedFolders([]);
    };

    return {
        allExpanded,
        resetExpanded,
        isExpanded,
        toggleRow,
        isFolderExpanded,
        toggleFolder,
        toggleAll,
    };
}

/**
 * EN: Record-level actions of the directory: correct the national ID, move the
 * whole folder to another admission, change campus and send to trash. Each
 * action posts to the URL the backend generated for that row.
 * ES: Acciones a nivel de expediente del directorio: corregir la cédula, mover
 * la carpeta completa a otro expediente, cambiar de núcleo y enviar a la
 * papelera. Cada acción envía a la URL que el backend generó para esa fila.
 */
export function useAdmissionActions(moveUrl: string) {
    const [correcting, setCorrecting] = useState<AdmissionRow | null>(null);
    const [moving, setMoving] = useState<AdmissionRow | null>(null);
    const [movingCampus, setMovingCampus] = useState<AdmissionRow | null>(null);
    const [trashing, setTrashing] = useState<AdmissionRow | null>(null);

    const correctForm = useForm({ id_number: '', reason: '' });
    const moveForm = useForm({ source_id: 0, target_id: 0, target_cedula: '' });
    const moveCampusForm = useForm({ campus_id: 0 });

    const submitCorrection = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        if (!correcting) {
            return;
        }

        correctForm.post(correcting.correct_url, {
            preserveScroll: true,
            onSuccess: () => {
                setCorrecting(null);
                correctForm.reset();
            },
        });
    };

    const submitMove = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        moveForm.post(moveUrl, {
            preserveScroll: true,
            onSuccess: () => {
                setMoving(null);
                moveForm.reset();
            },
        });
    };

    const submitMoveCampus = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (!movingCampus || moveCampusForm.data.campus_id === 0) {
            return;
        }

        moveCampusForm.post(movingCampus.move_campus_url, {
            preserveScroll: true,
            onSuccess: () => {
                setMovingCampus(null);
                moveCampusForm.reset();
            },
        });
    };

    const trashAdmission = (admission: AdmissionRow) => {
        router.post(
            admission.trash_url,
            {},
            { preserveScroll: true, onSuccess: () => setTrashing(null) },
        );
    };

    return {
        correcting,
        setCorrecting,
        correctForm,
        submitCorrection,
        moving,
        setMoving,
        moveForm,
        submitMove,
        movingCampus,
        setMovingCampus,
        moveCampusForm,
        submitMoveCampus,
        trashing,
        setTrashing,
        trashAdmission,
    };
}

/**
 * EN: Rejection flow for a pending document revision (folder collision). The
 * decision is stored by the backend; the client only collects the optional
 * note.
 * ES: Flujo de rechazo de una revisión de documento pendiente (colisión de
 * carpeta). La decisión la guarda el backend; el cliente solo recoge la nota
 * opcional.
 */
export function useRevisionRejection() {
    const [rejectingRevision, setRejectingRevision] =
        useState<RevisionRow | null>(null);
    const rejectForm = useForm({ notes: '' });

    const submitReject = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (!rejectingRevision) {
            return;
        }

        rejectForm.post(rejectingRevision.reject_url, {
            preserveScroll: true,
            onSuccess: () => {
                setRejectingRevision(null);
                rejectForm.reset();
            },
        });
    };

    return {
        rejectingRevision,
        setRejectingRevision,
        rejectForm,
        submitReject,
    };
}

/**
 * EN: Move-a-single-document modal with debounced destination search against
 * the backend `destinations` endpoint. The move POSTs to the server-provided
 * `moveDocumentUrl`; collisions become pending revisions on the backend.
 * ES: Modal de mover un documento individual con búsqueda de destino
 * debounced contra el endpoint `destinations` del backend. El movimiento se
 * envía a la `moveDocumentUrl` del servidor; las colisiones se convierten en
 * revisiones pendientes en el backend.
 */
export function useDocumentMove(destinationsUrl: string, moveDocumentUrl: string) {
    type MoveTarget = { id: number; type_label: string; original_name: string };
    const [movingDocument, setMovingDocument] = useState<{
        admission: AdmissionRow;
        document: MoveTarget;
    } | null>(null);
    const [destinationSearch, setDestinationSearch] = useState('');
    const [destinationResults, setDestinationResults] = useState<
        DestinationResult[]
    >([]);
    const [destinationLoading, setDestinationLoading] = useState(false);
    const [destinationError, setDestinationError] = useState<string | null>(null);
    const [selectedDestination, setSelectedDestination] =
        useState<DestinationResult | null>(null);
    const [movingDocumentProcessing, setMovingDocumentProcessing] =
        useState(false);

    const closeDocumentMove = () => {
        setMovingDocument(null);
    };

    /**
     * Opens the move-document modal for a physical file row.
     * Abre el modal de mover documento para una fila de archivo físico.
     */
    const openDocumentMove = (
        admission: AdmissionRow,
        document: { id: number | null; type_label: string; original_name: string },
    ) => {
        if (!document.id) {
            return;
        }

        setSelectedDestination(null);
        setDestinationSearch('');
        setDestinationResults([]);
        setDestinationError(null);
        setDestinationLoading(false);
        setMovingDocument({
            admission,
            document: {
                id: document.id,
                type_label: document.type_label,
                original_name: document.original_name,
            },
        });
    };

    useEffect(() => {
        if (!movingDocument) {
            return;
        }

        const query = destinationSearch.trim();

        if (query.length < 2) {
            setDestinationResults([]);
            setDestinationLoading(false);

            return;
        }

        const controller = new AbortController();
        setDestinationLoading(true);
        setDestinationError(null);

        const timer = window.setTimeout(() => {
            fetch(
                `${destinationsUrl}?search=${encodeURIComponent(query)}&exclude_id=${movingDocument.admission.id}`,
                {
                    headers: { Accept: 'application/json' },
                    signal: controller.signal,
                },
            )
                .then((response) =>
                    response.ok
                        ? response.json()
                        : Promise.reject(new Error('No se pudo buscar.')),
                )
                .then((data: { results?: DestinationResult[] }) =>
                    setDestinationResults(data.results ?? []),
                )
                .catch((error: unknown) => {
                    if (
                        !(
                            error instanceof DOMException &&
                            error.name === 'AbortError'
                        )
                    ) {
                        setDestinationError(
                            'No se pudo buscar el expediente destino.',
                        );
                    }
                })
                .finally(() => setDestinationLoading(false));
        }, 300);

        return () => {
            window.clearTimeout(timer);
            controller.abort();
        };
    }, [destinationSearch, destinationsUrl, movingDocument]);

    const submitDocumentMove = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (!movingDocument || !selectedDestination) {
            return;
        }

        setMovingDocumentProcessing(true);

        router.post(
            moveDocumentUrl,
            {
                document_id: movingDocument.document.id,
                target_id: selectedDestination.id,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setMovingDocument(null);
                    setSelectedDestination(null);
                    setDestinationSearch('');
                    setDestinationResults([]);
                },
                onFinish: () => setMovingDocumentProcessing(false),
            },
        );
    };

    return {
        movingDocument,
        closeDocumentMove,
        openDocumentMove,
        destinationSearch,
        setDestinationSearch,
        destinationResults,
        destinationLoading,
        destinationError,
        selectedDestination,
        setSelectedDestination,
        movingDocumentProcessing,
        submitDocumentMove,
    };
}

/**
 * EN: Trash-page restore action. The backend hands over a `__ID__` URL
 * template so the page stays decoupled from route signatures.
 * ES: Acción de restauración de la página de papelera. El backend entrega una
 * plantilla de URL con `__ID__` para que la página permanezca desacoplada de
 * las firmas de rutas.
 */
export function useDirectoryTrash(restoreUrlTemplate: string) {
    const restoreUrl = (template: string, id: number): string =>
        template.replace('__ID__', String(id));

    const restore = (entry: { id: number }) => {
        router.post(
            restoreUrl(restoreUrlTemplate, entry.id),
            {},
            { preserveScroll: true },
        );
    };

    return { restore };
}

/**
 * EN: Orphan-files actions: discard permanently (with confirmation state) or
 * attach to an admission with a document type. Both POST to the
 * backend-provided URLs; only the super admin reaches this page.
 * ES: Acciones de archivos huérfanos: descartar permanentemente (con estado de
 * confirmación) o adjuntar a un expediente con un tipo de documento. Ambas
 * envían a las URLs proporcionadas por el backend; solo el superadministrador
 * llega a esta página.
 */
export function useOrphanFiles(
    discardUrl: string,
    applyUrl: string,
    types: DirectoryOption[],
) {
    type OrphanFile = {
        path: string;
        name: string;
        size: number;
        nucleo_id: number | null;
    };

    const [fileToDiscard, setFileToDiscard] = useState<OrphanFile | null>(null);
    const [discarding, setDiscarding] = useState(false);
    const [selected, setSelected] = useState<OrphanFile | null>(null);
    const applyForm = useForm({
        path: '',
        admission_id: 0,
        type: types[0]?.value ?? '',
    });

    const confirmDiscard = () => {
        if (!fileToDiscard) {
            return;
        }

        setDiscarding(true);
        router.post(
            discardUrl,
            { path: fileToDiscard.path },
            {
                preserveScroll: true,
                onSuccess: () => setFileToDiscard(null),
                onFinish: () => setDiscarding(false),
            },
        );
    };

    const submitApply = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        applyForm.post(applyUrl, {
            preserveScroll: true,
            onSuccess: () => {
                setSelected(null);
                applyForm.reset();
            },
        });
    };

    return {
        fileToDiscard,
        setFileToDiscard,
        discarding,
        confirmDiscard,
        selected,
        setSelected,
        applyForm,
        submitApply,
    };
}
