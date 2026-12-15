import { useState, type FormEvent } from 'react';
import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    ClipboardList,
    Download,
    FileText,
    Loader2,
    Paperclip,
    Search,
    ShieldCheck,
} from 'lucide-react';
import { PageHeader } from '@/components/portal/page-header';
import { ToneBadge, type Tone } from '@/components/portal/tone-badge';
import { ConfirmDialog } from '@/components/ui/confirm-dialog';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
} from '@/components/ui/dialog';
import { ToastBanner } from '@/components/ui/toast-banner';
import { index as proceduresIndex } from '@/routes/admin/procedures';

type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

type Procedure = {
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
    has_attachment: boolean;
    attachment_url: string | null;
    response_url: string | null;
    update_url: string;
};

type Option = { value: string; label: string };

type Props = {
    procedures: {
        data: Procedure[];
        links: PaginationLink[];
        total: number;
    };
    filters: {
        status: string | null;
        type: string | null;
        search: string | null;
        campus_id: number | null;
    };
    statuses: Option[];
    all_statuses: Option[];
    types: { value: string; label: string; suggests_attachment: boolean }[];
    campuses: { id: number; label: string }[];
    can_manage: boolean;
    stats: {
        pending: number;
        in_process: number;
        resolved: number;
    };
};

/**
 * Control de Estudios inbox for student procedures.
 * Bandeja de Control de Estudios para los trámites estudiantiles.
 */
export default function AdminProceduresIndex({
    procedures,
    filters,
    statuses,
    all_statuses,
    types,
    campuses,
    can_manage,
    stats,
}: Props) {
    const [status, setStatus] = useState(filters.status ?? '');
    const [type, setType] = useState(filters.type ?? '');
    const [campusId, setCampusId] = useState(
        filters.campus_id ? String(filters.campus_id) : '',
    );
    const [search, setSearch] = useState(filters.search ?? '');
    const [selected, setSelected] = useState<Procedure | null>(null);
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

    const openResolution = (procedure: Procedure) => {
        form.reset();
        form.setData('status', statuses[0]?.value ?? 'en_proceso');
        setLocalError(null);
        setSelected(procedure);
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

    return (
        <>
            <Head title="Trámites estudiantiles" />

            <ToastBanner
                message={localError}
                tone="error"
                onClose={() => setLocalError(null)}
            />

            <div className="space-y-6">
                <PageHeader
                    eyebrow="Control de Estudios"
                    title="Trámites estudiantiles"
                    description="Atiende las solicitudes del portal estudiantil, emite el documento oficial y deja constancia de cada decisión."
                />

                <div className="grid gap-3 sm:grid-cols-3">
                    <StatCard
                        label="Pendientes"
                        value={stats.pending}
                        tone="amber"
                    />
                    <StatCard
                        label="En proceso"
                        value={stats.in_process}
                        tone="blue"
                    />
                    <StatCard
                        label="Resueltos"
                        value={stats.resolved}
                        tone="green"
                    />
                </div>

                <section className="overflow-hidden rounded-2xl border border-border/70 bg-white shadow-sm dark:bg-card">
                    <form
                        onSubmit={applyFilters}
                        className="flex flex-wrap items-end gap-3 border-b border-border px-5 py-4"
                    >
                        <div>
                            <label
                                htmlFor="procedure-status-filter"
                                className="mb-1.5 block text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase"
                            >
                                Estado
                            </label>
                            <select
                                id="procedure-status-filter"
                                value={status}
                                onChange={(event) =>
                                    setStatus(event.target.value)
                                }
                                className="h-10 rounded-xl border border-border bg-white px-3 text-xs font-semibold text-foreground dark:bg-muted"
                            >
                                <option value="">Todos</option>
                                {all_statuses.map((option) => (
                                    <option
                                        key={option.value}
                                        value={option.value}
                                    >
                                        {option.label}
                                    </option>
                                ))}
                            </select>
                        </div>

                        <div>
                            <label
                                htmlFor="procedure-type-filter"
                                className="mb-1.5 block text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase"
                            >
                                Tipo
                            </label>
                            <select
                                id="procedure-type-filter"
                                value={type}
                                onChange={(event) =>
                                    setType(event.target.value)
                                }
                                className="h-10 max-w-[220px] rounded-xl border border-border bg-white px-3 text-xs font-semibold text-foreground dark:bg-muted"
                            >
                                <option value="">Todos</option>
                                {types.map((option) => (
                                    <option
                                        key={option.value}
                                        value={option.value}
                                    >
                                        {option.label}
                                    </option>
                                ))}
                            </select>
                        </div>

                        {campuses.length > 0 ? (
                            <div>
                                <label
                                    htmlFor="procedure-campus-filter"
                                    className="mb-1.5 block text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase"
                                >
                                    Sede
                                </label>
                                <select
                                    id="procedure-campus-filter"
                                    value={campusId}
                                    onChange={(event) =>
                                        setCampusId(event.target.value)
                                    }
                                    className="h-10 rounded-xl border border-border bg-white px-3 text-xs font-semibold text-foreground dark:bg-muted"
                                >
                                    <option value="">Todas</option>
                                    {campuses.map((campus) => (
                                        <option
                                            key={campus.id}
                                            value={campus.id}
                                        >
                                            {campus.label}
                                        </option>
                                    ))}
                                </select>
                            </div>
                        ) : null}

                        <div className="min-w-[220px] flex-1">
                            <label
                                htmlFor="procedure-search"
                                className="mb-1.5 block text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase"
                            >
                                Buscar
                            </label>
                            <div className="relative">
                                <Search className="pointer-events-none absolute top-3 left-3 h-4 w-4 text-muted-foreground" />
                                <input
                                    id="procedure-search"
                                    value={search}
                                    onChange={(event) =>
                                        setSearch(event.target.value)
                                    }
                                    placeholder="Código TRA, cédula, nombre o correo"
                                    className="h-10 w-full rounded-xl border border-border bg-white pl-9 text-xs font-semibold text-foreground dark:bg-muted"
                                />
                            </div>
                        </div>

                        <button
                            type="submit"
                            className="inline-flex h-10 items-center rounded-xl bg-upel-navy px-4 text-xs font-bold text-white hover:bg-upel-navy/90"
                        >
                            Filtrar
                        </button>

                        <p className="ml-auto self-center text-xs font-semibold text-muted-foreground">
                            {procedures.total} trámite(s)
                        </p>
                    </form>

                    {procedures.data.length === 0 ? (
                        <div className="p-10 text-center">
                            <ClipboardList className="mx-auto h-10 w-10 text-muted-foreground/50" />
                            <p className="mt-3 text-sm font-bold text-foreground">
                                No hay trámites para este filtro
                            </p>
                            <p className="mt-1 text-xs text-muted-foreground">
                                Las solicitudes registradas por los estudiantes
                                aparecerán aquí.
                            </p>
                        </div>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[1080px] border-collapse text-left text-sm">
                                <thead>
                                    <tr className="bg-upel-cloud/70 dark:bg-muted/50">
                                        {[
                                            'Estudiante',
                                            'Trámite',
                                            'Motivo',
                                            'Solicitado',
                                            'Estado',
                                            'Acciones',
                                        ].map((label) => (
                                            <th
                                                key={label}
                                                className="px-5 py-3 text-[0.62rem] font-bold tracking-[0.14em] whitespace-nowrap text-muted-foreground uppercase"
                                            >
                                                {label}
                                            </th>
                                        ))}
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-border">
                                    {procedures.data.map((procedure) => (
                                        <tr
                                            key={procedure.id}
                                            className="align-top hover:bg-upel-cloud/40 dark:hover:bg-muted/30"
                                        >
                                            <td className="px-5 py-4">
                                                <p className="text-xs font-bold text-foreground">
                                                    {procedure.student_name ??
                                                        'Estudiante'}
                                                </p>
                                                <p className="mt-0.5 text-[0.68rem] text-muted-foreground">
                                                    {procedure.identity_document ??
                                                        'Sin cédula'}{' '}
                                                    · {procedure.student_code ?? 'Sin código'}
                                                </p>
                                                <p className="text-[0.66rem] text-muted-foreground">
                                                    {procedure.career ??
                                                        'Sin carrera'}
                                                </p>
                                            </td>
                                            <td className="px-5 py-4">
                                                <p className="text-xs font-bold text-foreground">
                                                    {procedure.type_label}
                                                </p>
                                                <span className="mt-1 inline-block rounded-md bg-upel-cloud px-1.5 py-0.5 font-mono text-[0.62rem] font-bold text-upel-blue dark:bg-muted">
                                                    {procedure.tracking_code}
                                                </span>
                                                {procedure.campus ? (
                                                    <p className="mt-1 text-[0.66rem] text-muted-foreground">
                                                        {procedure.campus}
                                                    </p>
                                                ) : null}
                                            </td>
                                            <td className="max-w-[280px] px-5 py-4 text-[0.7rem] leading-relaxed text-muted-foreground">
                                                {procedure.reason}
                                                {procedure.admin_notes ? (
                                                    <p className="mt-2 rounded-lg bg-amber-50 px-2 py-1.5 text-[0.66rem] font-semibold text-amber-800 dark:bg-amber-500/10 dark:text-amber-300">
                                                        {procedure.admin_notes}
                                                    </p>
                                                ) : null}
                                            </td>
                                            <td className="px-5 py-4 text-[0.68rem] text-muted-foreground">
                                                {procedure.requested_at ?? '—'}
                                            </td>
                                            <td className="px-5 py-4">
                                                <div className="flex items-center gap-2">
                                                    <span
                                                        className={`h-2.5 w-2.5 shrink-0 rounded-full ${
                                                            procedure.status_tone ===
                                                            'green'
                                                                ? 'bg-emerald-500'
                                                                : procedure.status_tone ===
                                                                    'red'
                                                                  ? 'bg-red-500'
                                                                  : 'bg-amber-400'
                                                        }`}
                                                        aria-hidden="true"
                                                    />
                                                    <ToneBadge
                                                        tone={
                                                            procedure.status_tone as Tone
                                                        }
                                                    >
                                                        {
                                                            procedure.status_label
                                                        }
                                                    </ToneBadge>
                                                </div>
                                                {procedure.reviewer ? (
                                                    <p className="mt-1 text-[0.64rem] text-muted-foreground">
                                                        {procedure.reviewer}
                                                    </p>
                                                ) : null}
                                            </td>
                                            <td className="px-5 py-4">
                                                <div className="flex flex-wrap gap-1.5">
                                                    {procedure.attachment_url ? (
                                                        <a
                                                            href={
                                                                procedure.attachment_url
                                                            }
                                                            className="inline-flex items-center gap-1 rounded-lg border border-border px-2 py-1.5 text-[0.64rem] font-bold text-upel-navy hover:bg-upel-cloud dark:text-foreground dark:hover:bg-muted"
                                                        >
                                                            <Paperclip className="h-3 w-3" />
                                                            Soporte
                                                        </a>
                                                    ) : null}

                                                    {procedure.response_url ? (
                                                        <a
                                                            href={
                                                                procedure.response_url
                                                            }
                                                            className="inline-flex items-center gap-1 rounded-lg border border-emerald-200 bg-emerald-50 px-2 py-1.5 text-[0.64rem] font-bold text-emerald-700 hover:bg-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300"
                                                        >
                                                            <Download className="h-3 w-3" />
                                                            Documento
                                                        </a>
                                                    ) : null}

                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            openResolution(
                                                                procedure,
                                                            )
                                                        }
                                                        disabled={!can_manage}
                                                        className="inline-flex items-center gap-1 rounded-lg bg-upel-navy px-2 py-1.5 text-[0.64rem] font-bold text-white hover:bg-upel-navy/90 disabled:opacity-50"
                                                    >
                                                        <ShieldCheck className="h-3 w-3" />
                                                        Atender
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}

                    {procedures.links.length > 3 ? (
                        <div className="flex flex-wrap items-center gap-1 border-t border-border px-5 py-3">
                            {procedures.links.map((link, index) =>
                                link.url ? (
                                    <Link
                                        key={`${link.label}-${index}`}
                                        href={link.url}
                                        preserveScroll
                                        className={`rounded-lg px-2.5 py-1.5 text-[0.68rem] font-bold ${
                                            link.active
                                                ? 'bg-upel-navy text-white'
                                                : 'border border-border text-foreground hover:bg-upel-cloud dark:hover:bg-muted'
                                        }`}
                                        dangerouslySetInnerHTML={{
                                            __html: link.label,
                                        }}
                                    />
                                ) : (
                                    <span
                                        key={`${link.label}-${index}`}
                                        className="rounded-lg px-2.5 py-1.5 text-[0.68rem] font-bold text-muted-foreground opacity-60"
                                        dangerouslySetInnerHTML={{
                                            __html: link.label,
                                        }}
                                    />
                                ),
                            )}
                        </div>
                    ) : null}
                </section>
            </div>

            <Dialog
                open={selected !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setSelected(null);
                        setLocalError(null);
                    }
                }}
            >
                <DialogContent>
                    <DialogTitle>Atender trámite</DialogTitle>
                    <DialogDescription>
                        {selected
                            ? `${selected.tracking_code} · ${selected.type_label} · ${selected.student_name ?? 'Estudiante'}`
                            : ''}
                    </DialogDescription>

                    <form
                        onSubmit={prepareConfirmation}
                        className="space-y-4"
                    >
                        <div>
                            <label
                                htmlFor="resolution-status"
                                className="mb-1 block text-xs font-bold text-foreground"
                            >
                                Nuevo estado
                            </label>
                            <select
                                id="resolution-status"
                                value={form.data.status}
                                onChange={(event) =>
                                    form.setData('status', event.target.value)
                                }
                                className="h-10 w-full rounded-xl border border-border bg-white px-3 text-xs font-semibold dark:bg-muted"
                            >
                                {statuses.map((option) => (
                                    <option
                                        key={option.value}
                                        value={option.value}
                                    >
                                        {option.label}
                                    </option>
                                ))}
                            </select>
                            {form.errors.status ? (
                                <p className="mt-1 text-xs font-semibold text-red-600">
                                    {form.errors.status}
                                </p>
                            ) : null}
                        </div>

                        <div>
                            <label
                                htmlFor="resolution-notes"
                                className="mb-1 block text-xs font-bold text-foreground"
                            >
                                Observaciones
                                {form.data.status === 'rechazado' ? (
                                    <span className="text-red-600"> *</span>
                                ) : null}
                            </label>
                            <textarea
                                id="resolution-notes"
                                rows={3}
                                maxLength={2000}
                                value={form.data.admin_notes}
                                onChange={(event) =>
                                    form.setData(
                                        'admin_notes',
                                        event.target.value,
                                    )
                                }
                                placeholder="Respuesta u observación oficial para el estudiante."
                                className="w-full rounded-xl border border-border bg-white px-3 py-2 text-xs dark:bg-muted"
                            />
                            {form.errors.admin_notes ? (
                                <p className="mt-1 text-xs font-semibold text-red-600">
                                    {form.errors.admin_notes}
                                </p>
                            ) : null}
                        </div>

                        <div>
                            <label
                                htmlFor="resolution-document"
                                className="mb-1 block text-xs font-bold text-foreground"
                            >
                                Documento oficial emitido (PDF, opcional)
                            </label>
                            <input
                                id="resolution-document"
                                type="file"
                                accept=".pdf"
                                onChange={(event) =>
                                    form.setData(
                                        'document',
                                        event.target.files?.[0] ?? null,
                                    )
                                }
                                className="block w-full rounded-xl border border-border bg-white px-3 py-2 text-xs file:mr-3 file:rounded-lg file:border-0 file:bg-upel-navy file:px-3 file:py-1.5 file:text-[0.68rem] file:font-bold file:text-white dark:bg-muted"
                            />
                            <p className="mt-1 text-[0.66rem] text-muted-foreground">
                                Se guarda en la carpeta de constancias del
                                estudiante y queda disponible en el directorio
                                documental.
                            </p>
                            {form.errors.document ? (
                                <p className="mt-1 text-xs font-semibold text-red-600">
                                    {form.errors.document}
                                </p>
                            ) : null}
                        </div>

                        <DialogFooter className="gap-2">
                            <button
                                type="button"
                                onClick={() => setSelected(null)}
                                className="rounded-xl border border-border px-4 py-2.5 text-xs font-bold hover:bg-upel-cloud dark:hover:bg-muted"
                            >
                                Cancelar
                            </button>
                            <button
                                type="submit"
                                disabled={form.processing}
                                className="inline-flex items-center gap-2 rounded-xl bg-upel-navy px-4 py-2.5 text-xs font-bold text-white disabled:opacity-50"
                            >
                                {form.processing ? (
                                    <Loader2 className="h-3.5 w-3.5 animate-spin" />
                                ) : (
                                    <FileText className="h-3.5 w-3.5" />
                                )}
                                Guardar decisión
                            </button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <ConfirmDialog
                open={confirming}
                onOpenChange={setConfirming}
                title="Confirmar decisión del trámite"
                description={
                    selected ? (
                        <>
                            El trámite <strong>{selected.tracking_code}</strong>{' '}
                            quedará como{' '}
                            <strong>
                                {statuses.find(
                                    (option) =>
                                        option.value === form.data.status,
                                )?.label ?? form.data.status}
                            </strong>
                            . Se notificará al estudiante por correo.
                        </>
                    ) : null
                }
                confirmLabel="Confirmar y notificar"
                variant={
                    form.data.status === 'rechazado'
                        ? 'destructive'
                        : 'primary'
                }
                processing={form.processing}
                onConfirm={submitResolution}
            />
        </>
    );
}

function StatCard({
    label,
    value,
    tone,
}: {
    label: string;
    value: number;
    tone: 'amber' | 'blue' | 'green';
}) {
    const classes = {
        amber: 'bg-amber-50 text-amber-800 ring-amber-200 dark:bg-amber-500/10 dark:text-amber-300',
        blue: 'bg-upel-blue/10 text-upel-blue ring-upel-blue/20',
        green: 'bg-emerald-50 text-emerald-800 ring-emerald-200 dark:bg-emerald-500/10 dark:text-emerald-300',
    } as const;

    return (
        <div
            className={`flex items-center justify-between rounded-2xl px-5 py-4 ring-1 ${classes[tone]}`}
        >
            <span className="text-[0.68rem] font-extrabold tracking-wide uppercase">
                {label}
            </span>
            <span className="font-display text-2xl font-extrabold">{value}</span>
        </div>
    );
}
