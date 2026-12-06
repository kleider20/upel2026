import { Fragment, useEffect, useState, type FormEvent } from 'react';
import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    ArrowLeftRight,
    Check,
    ChevronDown,
    ChevronRight,
    ChevronsUpDown,
    ChevronUp,
    Download,
    Eye,
    FileText,
    FolderOpen,
    ListTree,
    Loader2,
    MoveRight,
    RotateCcw,
    Search,
    ShieldAlert,
    Trash2,
    X,
} from 'lucide-react';
import { PageHeader } from '@/components/portal/page-header';
import { Pagination, type PaginationLink } from '@/components/pagination';
import { ToneBadge, type Tone } from '@/components/portal/tone-badge';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { cn } from '@/lib/utils';
import { orphans as orphansIndex } from '@/routes/admin/document-directory';

type SortKey = 'code' | 'applicant' | 'id_number' | 'campus' | 'documents' | 'created_at';

type DocumentRow = {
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

type RevisionRow = {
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

type AdmissionRow = {
    id: number;
    code: string;
    applicant: string;
    id_number: string;
    formatted_id_number: string;
    is_duplicated: boolean;
    campus: string;
    campus_id: number;
    documents_count: number;
    documents: DocumentRow[];
    revisions: RevisionRow[];
    move_campus_url: string;
    correct_url: string;
    trash_url: string;
};

type DestinationResult = {
    id: number;
    code: string;
    id_number: string;
    formatted_id_number: string;
    applicant: string;
    campus_id: number;
    campus_label: string;
};

type Props = {
    admissions: {
        data: AdmissionRow[];
        links: PaginationLink[];
        from: number | null;
        to: number | null;
        total: number;
        current_page: number;
        last_page: number;
    };
    filters: {
        search: string;
        campus_id: number | null;
        sort: SortKey;
        direction: 'asc' | 'desc';
    };
    campuses: { id: number; label: string }[];
    can_view_all: boolean;
    can_move_campus: boolean;
    types: { value: string; label: string }[];
    move_url: string;
    move_document_url: string;
    destinations_url: string;
    papelera_url: string;
    orphans_url: string | null;
};

const documentStatusMeta: Record<string, { label: string; tone: Tone }> = {
    pendiente: { label: 'Pendiente', tone: 'amber' },
    validado: { label: 'Validado', tone: 'green' },
    rechazado: { label: 'Rechazado', tone: 'red' },
};

/**
 * Directorio documental como árbol de expedientes y documentos.
 *
 * La paginación, la búsqueda, el filtro de núcleo y el orden se resuelven en
 * servidor. El cliente solo expande y contrae las filas.
 */
export default function AdminDocumentDirectoryIndex({
    admissions,
    filters,
    campuses,
    can_view_all,
    can_move_campus,
    move_url,
    move_document_url,
    destinations_url,
    papelera_url,
    orphans_url,
}: Props) {
    const [search, setSearch] = useState(filters.search);
    const [campusId, setCampusId] = useState(String(filters.campus_id ?? ''));
    const [expanded, setExpanded] = useState<number[]>([]);
    const [correcting, setCorrecting] = useState<AdmissionRow | null>(null);
    const [moving, setMoving] = useState<AdmissionRow | null>(null);
    const [movingCampus, setMovingNucleo] = useState<AdmissionRow | null>(null);
    const [trashing, setTrashing] = useState<AdmissionRow | null>(null);
    const [movingDocument, setMovingDocument] = useState<{
        admission: AdmissionRow;
        document: DocumentRow;
    } | null>(null);
    const [destinationSearch, setDestinationSearch] = useState('');
    const [destinationResults, setDestinationResults] = useState<DestinationResult[]>([]);
    const [destinationLoading, setDestinationLoading] = useState(false);
    const [destinationError, setDestinationError] = useState<string | null>(null);
    const [selectedDestination, setSelectedDestination] = useState<DestinationResult | null>(null);
    const [movingDocumentProcessing, setMovingDocumentProcessing] = useState(false);
    const [rejectingRevision, setRejectingRevision] = useState<RevisionRow | null>(null);

    const correctForm = useForm({ id_number: '', reason: '' });
    const moveForm = useForm({ source_id: 0, target_id: 0, target_cedula: '' });
    const moveCampusForm = useForm({ campus_id: 0 });
    const rejectForm = useForm({ notes: '' });

    const activeFilters = (): Record<string, string | number> => ({
        ...(search.trim() ? { search: search.trim() } : {}),
        ...(campusId ? { campus_id: Number(campusId) } : {}),
        ...(filters.sort !== 'created_at' ? { sort: filters.sort } : {}),
        ...(filters.direction !== 'desc' ? { direction: filters.direction } : {}),
    });

    const visit = (params: Record<string, string | number>) => {
        setExpanded([]);
        router.get('/administracion/panel/document-directory', params, {
            preserveScroll: true,
            replace: true,
        });
    };

    const submitSearch = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        visit(activeFilters());
    };

    const sortBy = (key: SortKey) => {
        const direction = filters.sort === key && filters.direction === 'asc' ? 'desc' : 'asc';

        visit({
            ...activeFilters(),
            sort: key,
            direction,
        });
    };

    const renderSortHeader = (label: string, key: SortKey) => {
        const active = filters.sort === key;
        const Icon = !active ? ChevronsUpDown : filters.direction === 'asc' ? ChevronUp : ChevronDown;

        return (
            <button
                type="button"
                onClick={() => sortBy(key)}
                className={cn(
                    'inline-flex items-center gap-1 text-[0.62rem] font-bold tracking-[0.14em] uppercase transition-colors',
                    active
                        ? 'text-upel-navy dark:text-foreground'
                        : 'text-muted-foreground hover:text-foreground',
                )}
            >
                {label}
                <Icon className="size-3" />
            </button>
        );
    };

    const isExpanded = (id: number) => expanded.includes(id);

    const toggleRow = (id: number) => {
        setExpanded((current) =>
            current.includes(id) ? current.filter((item) => item !== id) : [...current, id],
        );
    };

    const allExpanded =
        admissions.data.length > 0 &&
        admissions.data.every((admission) => expanded.includes(admission.id));

    const toggleAll = () => {
        setExpanded(allExpanded ? [] : admissions.data.map((admission) => admission.id));
    };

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
        moveForm.post(move_url, {
            preserveScroll: true,
            onSuccess: () => {
                setMoving(null);
                moveForm.reset();
            },
        });
    };

    const openDocumentMove = (admission: AdmissionRow, document: DocumentRow) => {
        setSelectedDestination(null);
        setDestinationSearch('');
        setDestinationResults([]);
        setDestinationError(null);
        setDestinationLoading(false);
        setMovingDocument({ admission, document });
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
                `${destinations_url}?search=${encodeURIComponent(query)}&exclude_id=${movingDocument.admission.id}`,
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
                    if (!(error instanceof DOMException && error.name === 'AbortError')) {
                        setDestinationError('No se pudo buscar el expediente destino.');
                    }
                })
                .finally(() => setDestinationLoading(false));
        }, 300);

        return () => {
            window.clearTimeout(timer);
            controller.abort();
        };
    }, [destinationSearch, destinations_url, movingDocument]);

    const submitDocumentMove = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (!movingDocument || !selectedDestination) {
            return;
        }

        setMovingDocumentProcessing(true);

        router.post(
            move_document_url,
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

    const submitMoveCampus = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (!movingCampus || moveCampusForm.data.campus_id === 0) {
            return;
        }

        moveCampusForm.post(movingCampus.move_campus_url, {
            preserveScroll: true,
            onSuccess: () => {
                setMovingNucleo(null);
                moveCampusForm.reset();
            },
        });
    };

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

    return (
        <>
            <Head title="Directorio documental" />

            <div className="space-y-6">
                <PageHeader
                    eyebrow="Control de estudios"
                    title="Directorio documental"
                    description="Explora la carpeta de cada expediente por cédula. Corrige cédulas, mueve contenido y conserva los archivos en cuarentena cuando hay colisiones."
                    actions={
                        <div className="flex flex-wrap gap-2">
                            {orphans_url ? (
                                <Link
                                    href={orphansIndex.url()}
                                    className="inline-flex items-center gap-2 rounded-xl border border-border bg-white px-4 py-2.5 text-xs font-bold text-upel-navy shadow-sm hover:bg-upel-cloud dark:bg-card dark:text-foreground"
                                >
                                    <FolderOpen className="size-3.5" />
                                    Archivos huérfanos
                                </Link>
                            ) : null}
                            <Link
                                href={papelera_url}
                                className="inline-flex items-center gap-2 rounded-xl border border-border bg-white px-4 py-2.5 text-xs font-bold text-upel-navy shadow-sm hover:bg-upel-cloud dark:bg-card dark:text-foreground"
                            >
                                <Trash2 className="size-3.5" />
                                Ver papelera
                            </Link>
                        </div>
                    }
                />

                <section className="overflow-hidden rounded-2xl border border-border/70 bg-white shadow-sm dark:bg-card">
                    <form onSubmit={submitSearch} className="flex flex-wrap items-end gap-3 border-b border-border px-5 py-4">
                        <div className="min-w-[260px] flex-1">
                            <label htmlFor="directory-search" className="mb-1.5 block text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase">
                                Buscar expediente
                            </label>
                            <div className="relative">
                                <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                                <input
                                    id="directory-search"
                                    type="search"
                                    value={search}
                                    onChange={(event) => setSearch(event.target.value)}
                                    placeholder="Cédula, código o nombre del aspirante"
                                    className="h-10 w-full rounded-xl border border-border bg-upel-cloud/50 pr-3 pl-9 text-xs font-medium text-foreground placeholder:text-muted-foreground focus:border-upel-blue focus:bg-white focus:outline-none dark:bg-muted/40 dark:focus:bg-card"
                                />
                            </div>
                        </div>
                        {can_view_all ? (
                            <div>
                                <label htmlFor="directory-campus" className="mb-1.5 block text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase">
                                    Núcleo
                                </label>
                                <select
                                    id="directory-campus"
                                    value={campusId}
                                    onChange={(event) => setCampusId(event.target.value)}
                                    className="h-10 rounded-xl border border-border bg-white px-3 text-xs font-semibold text-foreground dark:bg-muted"
                                >
                                    <option value="">Todos los núcleos</option>
                                    {campuses.map((nucleo) => (
                                        <option key={nucleo.id} value={nucleo.id}>{nucleo.label}</option>
                                    ))}
                                </select>
                            </div>
                        ) : null}
                        <button type="submit" className="inline-flex h-10 items-center rounded-xl bg-upel-navy px-4 text-xs font-bold text-white hover:bg-upel-navy/90">
                            Buscar
                        </button>
                        <div className="ml-auto flex items-center gap-3 self-center">
                            <p className="text-xs font-semibold text-muted-foreground">
                                {admissions.from !== null && admissions.to !== null
                                    ? `Mostrando ${admissions.from}–${admissions.to} de ${admissions.total}`
                                    : `${admissions.total} expediente(s)`}
                            </p>
                            <button
                                type="button"
                                onClick={toggleAll}
                                className="inline-flex items-center gap-1.5 rounded-lg border border-border px-2.5 py-2 text-[0.66rem] font-bold text-upel-navy hover:bg-upel-cloud dark:text-foreground dark:hover:bg-muted"
                            >
                                <ListTree className="size-3.5" />
                                {allExpanded ? 'Contraer todo' : 'Expandir todo'}
                            </button>
                        </div>
                    </form>

                    {admissions.data.length === 0 ? (
                        <div className="p-8 text-center text-xs font-semibold text-muted-foreground">No hay expedientes para este filtro.</div>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[1040px] border-collapse text-left">
                                <thead>
                                    <tr className="bg-upel-cloud/70 dark:bg-muted/50">
                                        <th scope="col" className="w-10 px-3 py-3" />
                                        <th scope="col" className="px-4 py-3">
                                            {renderSortHeader('Expediente', 'applicant')}
                                        </th>
                                        <th scope="col" className="px-4 py-3">
                                            {renderSortHeader('Cédula', 'id_number')}
                                        </th>
                                        <th scope="col" className="px-4 py-3">
                                            {renderSortHeader('Núcleo', 'campus')}
                                        </th>
                                        <th scope="col" className="px-4 py-3">
                                            {renderSortHeader('N.º docs', 'documents')}
                                        </th>
                                        <th scope="col" className="px-4 py-3 text-[0.62rem] font-bold tracking-[0.14em] text-muted-foreground uppercase">
                                            Acciones
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-border">
                                    {admissions.data.map((admission) => {
                                        const open = isExpanded(admission.id);

                                        return (
                                            <Fragment key={admission.id}>
                                                <tr className="group hover:bg-upel-cloud/40 dark:hover:bg-muted/30">
                                                    <td className="px-3 py-3.5 align-middle">
                                                        <button
                                                            type="button"
                                                            onClick={() => toggleRow(admission.id)}
                                                            aria-expanded={open}
                                                            aria-label={open ? 'Contraer expediente' : 'Expandir expediente'}
                                                            className="grid size-7 place-items-center rounded-lg border border-border text-muted-foreground transition-colors hover:bg-white hover:text-upel-navy dark:hover:bg-muted dark:hover:text-foreground"
                                                        >
                                                            {open ? <ChevronDown className="size-3.5" /> : <ChevronRight className="size-3.5" />}
                                                        </button>
                                                    </td>
                                                    <td className="px-4 py-3.5">
                                                        <div className="flex items-center gap-3">
                                                            <span className="grid size-9 shrink-0 place-items-center rounded-xl bg-upel-navy/8 text-upel-navy dark:bg-upel-blue-300/10 dark:text-upel-blue-300">
                                                                <FolderOpen className="size-4" />
                                                            </span>
                                                            <div className="min-w-0">
                                                                <p className="truncate text-xs font-extrabold text-foreground">{admission.applicant}</p>
                                                                <p className="mt-0.5 text-[0.66rem] font-semibold text-muted-foreground">{admission.code}</p>
                                                                {admission.is_duplicated ? (
                                                                    <ToneBadge tone="amber">duplicado</ToneBadge>
                                                                ) : null}
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td className="px-4 py-3.5 font-mono text-[0.68rem] font-semibold text-foreground">
                                                        {admission.formatted_id_number}
                                                    </td>
                                                    <td className="px-4 py-3.5 text-[0.68rem] font-semibold text-muted-foreground">
                                                        {admission.campus}
                                                    </td>
                                                    <td className="px-4 py-3.5">
                                                        <ToneBadge tone={admission.documents_count > 0 ? 'navy' : 'slate'}>
                                                            {admission.documents_count}
                                                        </ToneBadge>
                                                    </td>
                                                    <td className="px-4 py-3.5">
                                                        <div className="flex flex-wrap gap-1.5">
                                                            <Dialog
                                                                open={correcting?.id === admission.id}
                                                                onOpenChange={(isOpen) => { if (!isOpen) setCorrecting(null); }}
                                                            >
                                                                <DialogTrigger asChild>
                                                                    <button
                                                                        type="button"
                                                                        onClick={() => { correctForm.reset(); setCorrecting(admission); }}
                                                                        className="rounded-lg border border-border px-2.5 py-2 text-[0.66rem] font-bold text-upel-navy hover:bg-upel-cloud dark:text-foreground dark:hover:bg-muted"
                                                                    >
                                                                        Corregir cédula
                                                                    </button>
                                                                </DialogTrigger>
                                                                <DialogContent>
                                                                    <DialogTitle>Corregir cédula</DialogTitle>
                                                                    <DialogDescription>
                                                                        Se renombrará la carpeta y se actualizarán el expediente, el perfil del estudiante y las rutas de sus documentos.
                                                                    </DialogDescription>
                                                                    <form onSubmit={submitCorrection} className="space-y-4">
                                                                        <div>
                                                                            <label htmlFor={`cedula-${admission.id}`} className="mb-1 block text-xs font-bold text-foreground">Nueva cédula</label>
                                                                            <input
                                                                                id={`cedula-${admission.id}`}
                                                                                value={correctForm.data.id_number}
                                                                                onChange={(event) => correctForm.setData('id_number', event.target.value)}
                                                                                className="h-10 w-full rounded-xl border border-border bg-white px-3 text-xs dark:bg-muted"
                                                                            />
                                                                            {correctForm.errors.id_number ? (
                                                                                <p className="mt-1 text-xs font-semibold text-red-600">{correctForm.errors.id_number}</p>
                                                                            ) : null}
                                                                        </div>
                                                                        <div>
                                                                            <label htmlFor={`reason-${admission.id}`} className="mb-1 block text-xs font-bold text-foreground">Motivo de la corrección</label>
                                                                            <input
                                                                                id={`reason-${admission.id}`}
                                                                                value={correctForm.data.reason}
                                                                                onChange={(event) => correctForm.setData('reason', event.target.value)}
                                                                                className="h-10 w-full rounded-xl border border-border bg-white px-3 text-xs dark:bg-muted"
                                                                            />
                                                                            {correctForm.errors.reason ? (
                                                                                <p className="mt-1 text-xs font-semibold text-red-600">{correctForm.errors.reason}</p>
                                                                            ) : null}
                                                                        </div>
                                                                        <DialogFooter className="gap-2">
                                                                            <button type="button" onClick={() => setCorrecting(null)} className="rounded-xl border border-border px-4 py-2.5 text-xs font-bold hover:bg-upel-cloud dark:hover:bg-muted">Cancelar</button>
                                                                            <button type="submit" disabled={correctForm.processing} className="rounded-xl bg-upel-navy px-4 py-2.5 text-xs font-bold text-white disabled:opacity-50">Corregir</button>
                                                                        </DialogFooter>
                                                                    </form>
                                                                </DialogContent>
                                                            </Dialog>

                                                            <Dialog
                                                                open={moving?.id === admission.id}
                                                                onOpenChange={(isOpen) => { if (!isOpen) setMoving(null); }}
                                                            >
                                                                <DialogTrigger asChild>
                                                                    <button
                                                                        type="button"
                                                                        onClick={() => {
                                                                            moveForm.setData({ source_id: admission.id, target_id: 0, target_cedula: '' });
                                                                            setMoving(admission);
                                                                        }}
                                                                        className="inline-flex items-center gap-1.5 rounded-lg border border-border px-2.5 py-2 text-[0.66rem] font-bold text-upel-navy hover:bg-upel-cloud dark:text-foreground dark:hover:bg-muted"
                                                                    >
                                                                        <MoveRight className="size-3.5" />
                                                                        Mover
                                                                    </button>
                                                                </DialogTrigger>
                                                                <DialogContent>
                                                                    <DialogTitle>Mover contenido a otro expediente</DialogTitle>
                                                                    <DialogDescription>
                                                                        Los archivos que ya existan en el destino no se sobrescriben: quedan en revisión para que decidas después.
                                                                    </DialogDescription>
                                                                    <form onSubmit={submitMove} className="space-y-4">
                                                                        <div>
                                                                            <label htmlFor={`target-${admission.id}`} className="mb-1 block text-xs font-bold text-foreground">Expediente destino</label>
                                                                            <select
                                                                                id={`target-${admission.id}`}
                                                                                value={moveForm.data.target_id}
                                                                                onChange={(event) => {
                                                                                    const target = admissions.data.find((row) => row.id === Number(event.target.value));
                                                                                    moveForm.setData('target_id', Number(event.target.value));
                                                                                    moveForm.setData('target_cedula', target?.id_number ?? '');
                                                                                }}
                                                                                className="h-10 w-full rounded-xl border border-border bg-white px-3 text-xs dark:bg-muted"
                                                                            >
                                                                                <option value={0}>Selecciona un expediente</option>
                                                                                {admissions.data
                                                                                    .filter((row) => row.id !== admission.id && row.campus_id === admission.campus_id)
                                                                                    .map((row) => (
                                                                                        <option key={row.id} value={row.id}>{row.code} · {row.formatted_id_number} · {row.applicant}</option>
                                                                                    ))}
                                                                            </select>
                                                                        </div>
                                                                        <DialogFooter className="gap-2">
                                                                            <button type="button" onClick={() => setMoving(null)} className="rounded-xl border border-border px-4 py-2.5 text-xs font-bold hover:bg-upel-cloud dark:hover:bg-muted">Cancelar</button>
                                                                            <button type="submit" disabled={moveForm.processing || moveForm.data.target_id === 0} className="rounded-xl bg-upel-navy px-4 py-2.5 text-xs font-bold text-white disabled:opacity-50">Mover</button>
                                                                        </DialogFooter>
                                                                    </form>
                                                                </DialogContent>
                                                            </Dialog>

                                                            {can_move_campus ? (
                                                                <Dialog
                                                                    open={movingCampus?.id === admission.id}
                                                                    onOpenChange={(isOpen) => { if (!isOpen) setMovingNucleo(null); }}
                                                                >
                                                                    <DialogTrigger asChild>
                                                                        <button
                                                                            type="button"
                                                                            onClick={() => {
                                                                                moveCampusForm.reset();
                                                                                moveCampusForm.clearErrors();
                                                                                setMovingNucleo(admission);
                                                                            }}
                                                                            className="inline-flex items-center gap-1.5 rounded-lg border border-border px-2.5 py-2 text-[0.66rem] font-bold text-upel-navy hover:bg-upel-cloud dark:text-foreground dark:hover:bg-muted"
                                                                        >
                                                                            <ArrowLeftRight className="size-3.5" />
                                                                            Cambiar de núcleo
                                                                        </button>
                                                                    </DialogTrigger>
                                                                    <DialogContent>
                                                                        <DialogTitle>Cambiar expediente de núcleo</DialogTitle>
                                                                        <DialogDescription>
                                                                            Se moverán la carpeta, los documentos y el estudiante al núcleo destino. Las inscripciones, calificaciones y el historial académico conservan el núcleo donde se cursaron.
                                                                        </DialogDescription>
                                                                        <form onSubmit={submitMoveCampus} className="space-y-4">
                                                                            <div>
                                                                                <label htmlFor={`nucleo-target-${admission.id}`} className="mb-1 block text-xs font-bold text-foreground">Núcleo destino</label>
                                                                                <select
                                                                                    id={`nucleo-target-${admission.id}`}
                                                                                    value={moveCampusForm.data.campus_id}
                                                                                    onChange={(event) => moveCampusForm.setData('campus_id', Number(event.target.value))}
                                                                                    className="h-10 w-full rounded-xl border border-border bg-white px-3 text-xs dark:bg-muted"
                                                                                >
                                                                                    <option value={0}>Selecciona el núcleo destino</option>
                                                                                    {campuses
                                                                                        .filter((nucleo) => nucleo.id !== admission.campus_id)
                                                                                        .map((nucleo) => (
                                                                                            <option key={nucleo.id} value={nucleo.id}>{nucleo.label}</option>
                                                                                        ))}
                                                                                </select>
                                                                                {moveCampusForm.errors.campus_id ? (
                                                                                    <p className="mt-1 text-xs font-semibold text-red-600">{moveCampusForm.errors.campus_id}</p>
                                                                                ) : null}
                                                                            </div>
                                                                            <DialogFooter className="gap-2">
                                                                                <button type="button" onClick={() => setMovingNucleo(null)} className="rounded-xl border border-border px-4 py-2.5 text-xs font-bold hover:bg-upel-cloud dark:hover:bg-muted">Cancelar</button>
                                                                                <button type="submit" disabled={moveCampusForm.processing || moveCampusForm.data.campus_id === 0} className="rounded-xl bg-upel-navy px-4 py-2.5 text-xs font-bold text-white disabled:opacity-50">Cambiar de núcleo</button>
                                                                            </DialogFooter>
                                                                        </form>
                                                                    </DialogContent>
                                                                </Dialog>
                                                            ) : null}

                                                            <Dialog
                                                                open={trashing?.id === admission.id}
                                                                onOpenChange={(isOpen) => { if (!isOpen) setTrashing(null); }}
                                                            >
                                                                <DialogTrigger asChild>
                                                                    <button
                                                                        type="button"
                                                                        onClick={() => setTrashing(admission)}
                                                                        className="inline-flex items-center gap-1.5 rounded-lg border border-red-200 px-2.5 py-2 text-[0.66rem] font-bold text-red-700 hover:bg-red-50 dark:border-red-900/50 dark:text-red-400 dark:hover:bg-red-950/40"
                                                                    >
                                                                        <Trash2 className="size-3.5" />
                                                                        Papelera
                                                                    </button>
                                                                </DialogTrigger>
                                                                <DialogContent>
                                                                    <DialogTitle>Mover carpeta a la papelera</DialogTitle>
                                                                    <DialogDescription>
                                                                        La carpeta de {admission.formatted_id_number} y sus {admission.documents.length} documento(s) se moverán a la papelera. No se borrarán físicamente.
                                                                    </DialogDescription>
                                                                    <DialogFooter className="gap-2">
                                                                        <button type="button" onClick={() => setTrashing(null)} className="rounded-xl border border-border px-4 py-2.5 text-xs font-bold hover:bg-upel-cloud dark:hover:bg-muted">Cancelar</button>
                                                                        <button
                                                                            type="button"
                                                                            onClick={() => {
                                                                                router.post(admission.trash_url, {}, { preserveScroll: true, onSuccess: () => setTrashing(null) });
                                                                            }}
                                                                            className="rounded-xl bg-red-700 px-4 py-2.5 text-xs font-bold text-white hover:bg-red-800"
                                                                        >
                                                                            Mover a papelera
                                                                        </button>
                                                                    </DialogFooter>
                                                                </DialogContent>
                                                            </Dialog>
                                                        </div>
                                                    </td>
                                                </tr>

                                                {open ? (
                                                    <>
                                                    {admission.documents.length === 0 ? (
                                                        <tr className="bg-upel-cloud/25 dark:bg-muted/20">
                                                            <td className="px-3 py-2.5" />
                                                            <td colSpan={5} className="px-4 py-2.5 text-[0.68rem] font-semibold text-muted-foreground">
                                                                Sin documentos registrados en la BD.
                                                            </td>
                                                        </tr>
                                                    ) : (
                                                        admission.documents.map((document) => {
                                                            const status = documentStatusMeta[document.status] ?? {
                                                                label: document.status,
                                                                tone: 'slate' as Tone,
                                                            };

                                                            return (
                                                                <tr key={document.id} className="bg-upel-cloud/25 hover:bg-upel-cloud/50 dark:bg-muted/20 dark:hover:bg-muted/30">
                                                                    <td className="relative px-3 py-2.5">
                                                                        <span className="absolute top-0 left-1/2 h-full w-px bg-border" />
                                                                        <span className="absolute top-1/2 left-1/2 h-px w-4 bg-border" />
                                                                    </td>
                                                                    <td className="px-4 py-2.5">
                                                                        <div className="flex items-center gap-2 pl-3">
                                                                            <FileText className="size-3.5 shrink-0 text-muted-foreground" />
                                                                            <span className="truncate text-[0.68rem] font-bold text-foreground">{document.type_label}</span>
                                                                        </div>
                                                                    </td>
                                                                    <td className="max-w-[280px] truncate px-4 py-2.5 text-[0.68rem] font-semibold text-muted-foreground" title={document.original_name}>
                                                                        {document.original_name}
                                                                    </td>
                                                                    <td className="px-4 py-2.5 text-[0.68rem] font-semibold text-muted-foreground">{document.size}</td>
                                                                    <td className="px-4 py-2.5">
                                                                        <ToneBadge tone={status.tone}>{status.label}</ToneBadge>
                                                                    </td>
                                                                    <td className="px-4 py-2.5">
                                                                        <div className="flex flex-wrap gap-1.5">
                                                                            {document.is_previewable ? (
                                                                                <a
                                                                                    href={document.preview_url}
                                                                                    target="_blank"
                                                                                    rel="noreferrer"
                                                                                    className="inline-flex items-center gap-1.5 rounded-lg border border-border px-2.5 py-2 text-[0.66rem] font-bold text-upel-navy hover:bg-white dark:text-foreground dark:hover:bg-muted"
                                                                                >
                                                                                    <Eye className="size-3.5" />
                                                                                    Ver
                                                                                </a>
                                                                            ) : null}
                                                                            <a
                                                                                href={document.download_url}
                                                                                className="inline-flex items-center gap-1.5 rounded-lg border border-border px-2.5 py-2 text-[0.66rem] font-bold text-upel-navy hover:bg-white dark:text-foreground dark:hover:bg-muted"
                                                                            >
                                                                                <Download className="size-3.5" />
                                                                                Descargar
                                                                            </a>
                                                                            <button
                                                                                type="button"
                                                                                onClick={() => openDocumentMove(admission, document)}
                                                                                className="inline-flex items-center gap-1.5 rounded-lg border border-border px-2.5 py-2 text-[0.66rem] font-bold text-upel-navy hover:bg-white dark:text-foreground dark:hover:bg-muted"
                                                                            >
                                                                                <MoveRight className="size-3.5" />
                                                                                Mover
                                                                            </button>
                                                                        </div>
                                                                    </td>
                                                                </tr>
                                                            );
                                                        })
                                                    )}
                                                    {admission.revisions.length > 0 ? (
                                                        <tr className="bg-amber-50/40 dark:bg-amber-950/10">
                                                            <td className="relative px-3 py-3">
                                                                <span className="absolute top-0 left-1/2 h-full w-px bg-border" />
                                                                <span className="absolute top-1/2 left-1/2 h-px w-4 bg-border" />
                                                            </td>
                                                            <td colSpan={5} className="px-4 py-3">
                                                                <div className="rounded-xl border border-amber-200 bg-white/80 p-3 dark:border-amber-900/50 dark:bg-card/60">
                                                                    <div className="mb-2 flex items-center gap-2">
                                                                        <ShieldAlert className="size-4 text-amber-600" />
                                                                        <p className="text-[0.66rem] font-bold tracking-[0.12em] text-amber-700 uppercase dark:text-amber-300">
                                                                            Revisión
                                                                        </p>
                                                                        <ToneBadge tone="amber">{admission.revisions.length}</ToneBadge>
                                                                    </div>
                                                                    <div className="space-y-2">
                                                                        {admission.revisions.map((revision) => {
                                                                            const status = documentStatusMeta[revision.status] ?? {
                                                                                label: revision.status_label,
                                                                                tone: 'slate' as Tone,
                                                                            };

                                                                            return (
                                                                                <div
                                                                                    key={revision.id}
                                                                                    className="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-border/70 bg-white px-3 py-2 dark:bg-muted/30"
                                                                                >
                                                                                    <div className="min-w-0">
                                                                                        <p className="text-[0.68rem] font-bold text-foreground">
                                                                                            Revisión de {revision.type_label}
                                                                                        </p>
                                                                                        <p className="truncate text-[0.66rem] font-semibold text-muted-foreground" title={revision.original_name}>
                                                                                            {revision.original_name} · {revision.size}
                                                                                        </p>
                                                                                        {revision.notes ? (
                                                                                            <p className="mt-1 text-[0.66rem] font-semibold text-red-600">{revision.notes}</p>
                                                                                        ) : null}
                                                                                    </div>
                                                                                    <div className="flex flex-wrap items-center gap-1.5">
                                                                                        <ToneBadge tone={status.tone}>{status.label}</ToneBadge>
                                                                                        {revision.is_previewable ? (
                                                                                            <a
                                                                                                href={revision.preview_url}
                                                                                                target="_blank"
                                                                                                rel="noreferrer"
                                                                                                className="inline-flex items-center gap-1.5 rounded-lg border border-border px-2.5 py-1.5 text-[0.64rem] font-bold text-upel-navy hover:bg-upel-cloud dark:text-foreground dark:hover:bg-muted"
                                                                                            >
                                                                                                <Eye className="size-3" />
                                                                                                Ver
                                                                                            </a>
                                                                                        ) : null}
                                                                                        {revision.status === 'pendiente' ? (
                                                                                            <>
                                                                                                <button
                                                                                                    type="button"
                                                                                                    onClick={() => router.post(revision.approve_url, {}, { preserveScroll: true })}
                                                                                                    className="inline-flex items-center gap-1.5 rounded-lg border border-green-200 px-2.5 py-1.5 text-[0.64rem] font-bold text-green-700 hover:bg-green-50 dark:border-green-900/50 dark:text-green-400 dark:hover:bg-green-950/40"
                                                                                                >
                                                                                                    <Check className="size-3" />
                                                                                                    Aprobar
                                                                                                </button>
                                                                                                <button
                                                                                                    type="button"
                                                                                                    onClick={() => {
                                                                                                        rejectForm.reset();
                                                                                                        rejectForm.clearErrors();
                                                                                                        setRejectingRevision(revision);
                                                                                                    }}
                                                                                                    className="inline-flex items-center gap-1.5 rounded-lg border border-red-200 px-2.5 py-1.5 text-[0.64rem] font-bold text-red-700 hover:bg-red-50 dark:border-red-900/50 dark:text-red-400 dark:hover:bg-red-950/40"
                                                                                                >
                                                                                                    <X className="size-3" />
                                                                                                    Rechazar
                                                                                                </button>
                                                                                            </>
                                                                                        ) : null}
                                                                                        {revision.status === 'rechazado' ? (
                                                                                            <button
                                                                                                type="button"
                                                                                                onClick={() => router.post(revision.retry_url, {}, { preserveScroll: true })}
                                                                                                className="inline-flex items-center gap-1.5 rounded-lg border border-border px-2.5 py-1.5 text-[0.64rem] font-bold text-upel-navy hover:bg-upel-cloud dark:text-foreground dark:hover:bg-muted"
                                                                                            >
                                                                                                <RotateCcw className="size-3" />
                                                                                                Reintentar
                                                                                            </button>
                                                                                        ) : null}
                                                                                    </div>
                                                                                </div>
                                                                            );
                                                                        })}
                                                                    </div>
                                                                </div>
                                                            </td>
                                                        </tr>
                                                    ) : null}
                                                    </>
                                                ) : null}
                                            </Fragment>
                                        );
                                    })}
                                </tbody>
                            </table>
                        </div>
                    )}

                    {admissions.links.length > 3 ? (
                        <div className="flex flex-wrap items-center justify-between gap-3 border-t border-border px-5 py-4">
                            <p className="text-[0.68rem] font-semibold text-muted-foreground">
                                Página {admissions.current_page} de {admissions.last_page}
                            </p>
                            <Pagination links={admissions.links} ariaLabel="Paginación del directorio documental" />
                        </div>
                    ) : null}
                </section>

                {can_view_all ? (
                    <p className="flex items-center gap-2 text-xs font-semibold text-muted-foreground">
                        <ShieldAlert className="size-4" />
                        Solo el superadministrador puede ver archivos huérfanos y todos los núcleos.
                    </p>
                ) : null}

                <Dialog
                    open={movingDocument !== null}
                    onOpenChange={(isOpen) => { if (!isOpen) setMovingDocument(null); }}
                >
                    <DialogContent>
                        <DialogTitle>Mover documento</DialogTitle>
                        <DialogDescription>
                            Mueve {movingDocument?.document.type_label ?? 'el documento'} a otro expediente. Si el destino ya tiene ese tipo, se creará una revisión pendiente para que decidas después.
                        </DialogDescription>
                        <form onSubmit={submitDocumentMove} className="space-y-4">
                            <div>
                                <label htmlFor="document-target-search" className="mb-1 block text-xs font-bold text-foreground">
                                    Buscar expediente destino
                                </label>
                                <div className="relative">
                                    <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                                    <input
                                        id="document-target-search"
                                        value={destinationSearch}
                                        onChange={(event) => setDestinationSearch(event.target.value)}
                                        placeholder="Código, cédula o nombre (mín. 2 caracteres)"
                                        className="h-10 w-full rounded-xl border border-border bg-white pr-3 pl-9 text-xs dark:bg-muted"
                                        autoComplete="off"
                                    />
                                </div>
                                {destinationLoading ? (
                                    <p className="mt-2 flex items-center gap-2 text-xs font-semibold text-muted-foreground">
                                        <Loader2 className="size-3.5 animate-spin" /> Buscando…
                                    </p>
                                ) : null}
                                {destinationError ? (
                                    <p className="mt-2 text-xs font-semibold text-red-600">{destinationError}</p>
                                ) : null}
                                {destinationResults.length > 0 ? (
                                    <ul className="mt-2 max-h-56 overflow-y-auto rounded-xl border border-border divide-y divide-border">
                                        {destinationResults.map((destination) => {
                                            const selected = selectedDestination?.id === destination.id;

                                            return (
                                                <li key={destination.id}>
                                                    <button
                                                        type="button"
                                                        onClick={() => setSelectedDestination(destination)}
                                                        className={cn(
                                                            'flex w-full flex-col items-start px-3 py-2 text-left transition-colors',
                                                            selected
                                                                ? 'bg-upel-navy/8 dark:bg-upel-blue-300/10'
                                                                : 'bg-white hover:bg-upel-cloud/60 dark:bg-card dark:hover:bg-muted',
                                                        )}
                                                    >
                                                        <span className="text-[0.68rem] font-bold text-foreground">{destination.applicant}</span>
                                                        <span className="text-[0.64rem] font-semibold text-muted-foreground">
                                                            {destination.code} · {destination.formatted_id_number} · {destination.campus_label}
                                                        </span>
                                                    </button>
                                                </li>
                                            );
                                        })}
                                    </ul>
                                ) : destinationSearch.trim().length >= 2 && !destinationLoading ? (
                                    <p className="mt-2 text-xs font-semibold text-muted-foreground">Sin resultados para ese término.</p>
                                ) : null}
                            </div>
                            <DialogFooter className="gap-2">
                                <button type="button" onClick={() => setMovingDocument(null)} className="rounded-xl border border-border px-4 py-2.5 text-xs font-bold hover:bg-upel-cloud dark:hover:bg-muted">Cancelar</button>
                                <button
                                    type="submit"
                                    disabled={!selectedDestination || movingDocumentProcessing}
                                    className="rounded-xl bg-upel-navy px-4 py-2.5 text-xs font-bold text-white disabled:opacity-50"
                                >
                                    {movingDocumentProcessing ? 'Moviendo…' : 'Mover documento'}
                                </button>
                            </DialogFooter>
                        </form>
                    </DialogContent>
                </Dialog>

                <Dialog
                    open={rejectingRevision !== null}
                    onOpenChange={(isOpen) => { if (!isOpen) setRejectingRevision(null); }}
                >
                    <DialogContent>
                        <DialogTitle>Rechazar revisión</DialogTitle>
                        <DialogDescription>
                            La revisión de {rejectingRevision?.type_label ?? 'documento'} quedará rechazada y su archivo se conservará. Podrás reintentarlo después.
                        </DialogDescription>
                        <form onSubmit={submitReject} className="space-y-4">
                            <div>
                                <label htmlFor="reject-notes" className="mb-1 block text-xs font-bold text-foreground">Motivo del rechazo (opcional)</label>
                                <textarea
                                    id="reject-notes"
                                    value={rejectForm.data.notes}
                                    onChange={(event) => rejectForm.setData('notes', event.target.value)}
                                    rows={3}
                                    maxLength={500}
                                    className="w-full rounded-xl border border-border bg-white px-3 py-2 text-xs dark:bg-muted"
                                />
                                {rejectForm.errors.notes ? (
                                    <p className="mt-1 text-xs font-semibold text-red-600">{rejectForm.errors.notes}</p>
                                ) : null}
                            </div>
                            <DialogFooter className="gap-2">
                                <button type="button" onClick={() => setRejectingRevision(null)} className="rounded-xl border border-border px-4 py-2.5 text-xs font-bold hover:bg-upel-cloud dark:hover:bg-muted">Cancelar</button>
                                <button type="submit" disabled={rejectForm.processing} className="rounded-xl bg-red-700 px-4 py-2.5 text-xs font-bold text-white disabled:opacity-50 hover:bg-red-800">Rechazar</button>
                            </DialogFooter>
                        </form>
                    </DialogContent>
                </Dialog>
            </div>
        </>
    );
}

