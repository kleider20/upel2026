import { useState, type FormEvent } from 'react';
import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    Eye,
    FolderOpen,
    MoveRight,
    Search,
    ShieldAlert,
    Trash2,
} from 'lucide-react';
import { PageHeader } from '@/components/portal/page-header';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import {
    correctCedula,
    move as moveDocuments,
    orphans as orphansIndex,
    trash as trashFolder,
} from '@/routes/admin/document-directory';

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

type AdmissionRow = {
    id: number;
    code: string;
    applicant: string;
    id_number: string;
    formatted_id_number: string;
    nucleo: string;
    nucleo_id: number;
    documents: DocumentRow[];
    correct_url: string;
    trash_url: string;
};

type Props = {
    admissions: {
        data: AdmissionRow[];
        links: { url: string | null; label: string; active: boolean }[];
        total: number;
    };
    filters: { search: string; nucleo_id: number | null };
    nucleos: { id: number; label: string }[];
    can_view_all: boolean;
    types: { value: string; label: string }[];
    move_url: string;
    orphans_url: string | null;
};

/**
 * Directorio documental: los expedientes vienen de la BD, nunca del disco.
 */
export default function AdminDocumentDirectoryIndex({
    admissions,
    filters,
    nucleos,
    can_view_all,
    move_url,
    orphans_url,
}: Props) {
    const [search, setSearch] = useState(filters.search);
    const [nucleoId, setNucleoId] = useState(String(filters.nucleo_id ?? ''));
    const [correcting, setCorrecting] = useState<AdmissionRow | null>(null);
    const [moving, setMoving] = useState<AdmissionRow | null>(null);
    const [trashing, setTrashing] = useState<AdmissionRow | null>(null);

    const correctForm = useForm({ id_number: '', reason: '' });
    const moveForm = useForm({ source_id: 0, target_id: 0, target_cedula: '' });

    const submitSearch = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        router.get(
            '/admin/dashboard/document-directory',
            {
                ...(search.trim() ? { search: search.trim() } : {}),
                ...(nucleoId ? { nucleo_id: Number(nucleoId) } : {}),
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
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

    return (
        <>
            <Head title="Directorio documental" />

            <div className="space-y-6">
                <PageHeader
                    eyebrow="Control de estudios"
                    title="Directorio documental"
                    description="Explora la carpeta de cada expediente por cédula. Corrige cédulas, mueve contenido y conserva los archivos en cuarentena cuando hay colisiones."
                    actions={
                        orphans_url ? (
                            <Link
                                href={orphansIndex.url()}
                                className="inline-flex items-center gap-2 rounded-xl border border-border bg-white px-4 py-2.5 text-xs font-bold text-upel-navy shadow-sm hover:bg-upel-cloud dark:bg-card dark:text-foreground"
                            >
                                <FolderOpen className="size-3.5" />
                                Archivos huérfanos
                            </Link>
                        ) : undefined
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
                                <label htmlFor="directory-nucleo" className="mb-1.5 block text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase">
                                    Núcleo
                                </label>
                                <select
                                    id="directory-nucleo"
                                    value={nucleoId}
                                    onChange={(event) => setNucleoId(event.target.value)}
                                    className="h-10 rounded-xl border border-border bg-white px-3 text-xs font-semibold text-foreground dark:bg-muted"
                                >
                                    <option value="">Todos los núcleos</option>
                                    {nucleos.map((nucleo) => (
                                        <option key={nucleo.id} value={nucleo.id}>{nucleo.label}</option>
                                    ))}
                                </select>
                            </div>
                        ) : null}
                        <button type="submit" className="inline-flex h-10 items-center rounded-xl bg-upel-navy px-4 text-xs font-bold text-white hover:bg-upel-navy/90">
                            Buscar
                        </button>
                        <p className="ml-auto self-center text-xs font-semibold text-muted-foreground">{admissions.total} expediente(s)</p>
                    </form>

                    {admissions.data.length === 0 ? (
                        <div className="p-8 text-center text-xs font-semibold text-muted-foreground">No hay expedientes para este filtro.</div>
                    ) : (
                        <div className="divide-y divide-border">
                            {admissions.data.map((admission) => (
                                <div key={admission.id} className="p-5">
                                    <div className="flex flex-wrap items-start justify-between gap-3">
                                        <div>
                                            <p className="text-sm font-extrabold text-foreground">{admission.applicant}</p>
                                            <p className="mt-0.5 text-[0.68rem] font-semibold text-muted-foreground">
                                                {admission.code} · {admission.formatted_id_number} · {admission.nucleo}
                                            </p>
                                        </div>
                                        <div className="flex flex-wrap gap-1.5">
                                            <Dialog
                                                open={correcting?.id === admission.id}
                                                onOpenChange={(open) => { if (!open) setCorrecting(null); }}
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
                                                onOpenChange={(open) => { if (!open) setMoving(null); }}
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
                                                        Mover contenido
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
                                                                    .filter((row) => row.id !== admission.id && row.nucleo_id === admission.nucleo_id)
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

                                            <Dialog
                                                open={trashing?.id === admission.id}
                                                onOpenChange={(open) => { if (!open) setTrashing(null); }}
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
                                    </div>

                                    {admission.documents.length === 0 ? (
                                        <p className="mt-4 text-xs font-semibold text-muted-foreground">Sin documentos registrados en la BD.</p>
                                    ) : (
                                        <ul className="mt-4 grid gap-2 sm:grid-cols-2 xl:grid-cols-3">
                                            {admission.documents.map((document) => (
                                                <li key={document.id} className="flex items-center justify-between gap-3 rounded-xl border border-border bg-upel-cloud/40 px-3 py-2 dark:bg-muted/30">
                                                    <div className="min-w-0">
                                                        <p className="truncate text-xs font-bold text-foreground">{document.type_label}</p>
                                                        <p className="truncate text-[0.66rem] text-muted-foreground">{document.original_name} · {document.size}</p>
                                                    </div>
                                                    <div className="flex shrink-0 gap-1.5">
                                                        {document.is_previewable ? (
                                                            <a
                                                                href={document.preview_url}
                                                                target="_blank"
                                                                rel="noreferrer"
                                                                title="Ver documento"
                                                                className="rounded-lg border border-border p-1.5 text-upel-navy hover:bg-white dark:text-foreground dark:hover:bg-muted"
                                                            >
                                                                <Eye className="size-3.5" />
                                                            </a>
                                                        ) : null}
                                                        <a
                                                            href={document.download_url}
                                                            className="rounded-lg border border-border px-2 py-1.5 text-[0.66rem] font-bold text-upel-navy hover:bg-white dark:text-foreground dark:hover:bg-muted"
                                                        >
                                                            Descargar
                                                        </a>
                                                    </div>
                                                </li>
                                            ))}
                                        </ul>
                                    )}
                                </div>
                            ))}
                        </div>
                    )}
                </section>

                {can_view_all ? (
                    <p className="flex items-center gap-2 text-xs font-semibold text-muted-foreground">
                        <ShieldAlert className="size-4" />
                        Solo el superadministrador puede ver archivos huérfanos y todos los núcleos.
                    </p>
                ) : null}
            </div>
        </>
    );
}
