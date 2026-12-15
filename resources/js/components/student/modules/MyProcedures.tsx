import { useRef, useState, type FormEvent } from 'react';
import { useForm } from '@inertiajs/react';
import {
    CheckCircle2,
    Clock,
    Download,
    FileText,
    Inbox,
    Loader2,
    Paperclip,
    Send,
} from 'lucide-react';
import { ConfirmDialog } from '@/components/ui/confirm-dialog';
import { ToastBanner } from '@/components/ui/toast-banner';
import { ToneBadge, type Tone } from '@/components/portal/tone-badge';
import type { StudentProcedure, StudentProceduresPageProps } from '@/types/student';

const MAX_FILE_BYTES = 5 * 1024 * 1024;

/**
 * Traffic-light dot used by the procedure timeline.
 * Punto de semáforo usado por la línea de tiempo de trámites.
 */
function procedureDotClass(tone: string): string {
    return tone === 'green'
        ? 'bg-emerald-500'
        : tone === 'red'
          ? 'bg-red-500'
          : 'bg-amber-400';
}

/**
 * Student procedures module: request form, tracking and official downloads.
 * Módulo de trámites del estudiante: formulario, seguimiento y descargas oficiales.
 */
export function MyProcedures({
    procedures,
    procedure_types,
    store_url,
}: StudentProceduresPageProps) {
    const fileInput = useRef<HTMLInputElement>(null);
    const [confirming, setConfirming] = useState(false);
    const [localError, setLocalError] = useState<string | null>(null);

    const form = useForm<{
        type: string;
        reason: string;
        attachment: File | null;
    }>({
        type: procedure_types[0]?.value ?? 'constancia_estudios',
        reason: '',
        attachment: null,
    });

    const selectedType = procedure_types.find(
        (option) => option.value === form.data.type,
    );

    const pendingCount = procedures.filter(
        (procedure) =>
            procedure.status === 'pendiente' ||
            procedure.status === 'en_proceso',
    ).length;
    const resolvedCount = procedures.filter(
        (procedure) =>
            procedure.status === 'aprobado' ||
            procedure.status === 'entregado',
    ).length;

    const prepareConfirmation = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (form.data.reason.trim().length < 10) {
            setLocalError('El motivo debe tener al menos 10 caracteres.');
            return;
        }

        if (
            form.data.attachment !== null &&
            form.data.attachment.size > MAX_FILE_BYTES
        ) {
            setLocalError('El archivo adjunto supera el límite de 5 MB.');
            return;
        }

        setLocalError(null);
        setConfirming(true);
    };

    const submit = () => {
        form.post(store_url, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                if (fileInput.current) {
                    fileInput.current.value = '';
                }
            },
            onFinish: () => setConfirming(false),
        });
    };

    const handleFile = (file: File | null) => {
        if (file !== null && file.size > MAX_FILE_BYTES) {
            setLocalError('El archivo adjunto supera el límite de 5 MB.');
            form.setData('attachment', null);

            if (fileInput.current) {
                fileInput.current.value = '';
            }

            return;
        }

        setLocalError(null);
        form.setData('attachment', file);
    };

    return (
        <div className="space-y-6">
            <ToastBanner
                message={localError}
                tone="error"
                onClose={() => setLocalError(null)}
            />

            <div className="rounded-2xl border border-border/80 bg-white p-6 shadow-sm dark:bg-card">
                <p className="text-[0.66rem] font-extrabold tracking-[0.16em] text-upel-blue uppercase">
                    Servicios estudiantiles
                </p>
                <div className="mt-1 flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h2 className="font-display text-xl font-bold text-upel-navy dark:text-foreground">
                            Mis Trámites y Constancias Académicas
                        </h2>
                        <p className="mt-1 text-xs text-muted-foreground">
                            Solicita documentos oficiales y sigue el estado de
                            cada trámite atendido por Control de Estudios.
                        </p>
                    </div>
                    <div className="flex gap-2">
                        <span className="inline-flex items-center gap-1.5 rounded-xl bg-amber-50 px-3 py-2 text-[0.68rem] font-bold text-amber-800 ring-1 ring-amber-200 dark:bg-amber-500/10 dark:text-amber-300">
                            <Clock className="h-3.5 w-3.5" />
                            {pendingCount} en curso
                        </span>
                        <span className="inline-flex items-center gap-1.5 rounded-xl bg-emerald-50 px-3 py-2 text-[0.68rem] font-bold text-emerald-800 ring-1 ring-emerald-200 dark:bg-emerald-500/10 dark:text-emerald-300">
                            <CheckCircle2 className="h-3.5 w-3.5" />
                            {resolvedCount} resueltos
                        </span>
                    </div>
                </div>
            </div>

            <div className="grid gap-6 lg:grid-cols-3">
                <div className="rounded-2xl border border-border/80 bg-white p-6 shadow-sm dark:bg-card">
                    <h3 className="font-display text-base font-bold text-upel-navy dark:text-foreground">
                        Solicitar nuevo trámite
                    </h3>
                    <p className="mt-1 text-xs text-muted-foreground">
                        Indica qué necesitas y adjunta soportes si aplica.
                    </p>

                    <form
                        onSubmit={prepareConfirmation}
                        className="mt-5 space-y-4"
                    >
                        <div>
                            <label
                                htmlFor="procedure-type"
                                className="mb-1 block text-xs font-bold text-upel-navy dark:text-foreground"
                            >
                                Tipo de trámite
                            </label>
                            <select
                                id="procedure-type"
                                value={form.data.type}
                                onChange={(event) =>
                                    form.setData('type', event.target.value)
                                }
                                className="h-10 w-full rounded-xl border border-border bg-upel-cloud/50 px-3 text-xs font-bold text-upel-navy focus:border-upel-blue focus:outline-none dark:bg-muted dark:text-foreground"
                            >
                                {procedure_types.map((option) => (
                                    <option
                                        key={option.value}
                                        value={option.value}
                                    >
                                        {option.label}
                                    </option>
                                ))}
                            </select>
                            {form.errors.type ? (
                                <p className="mt-1 text-[0.68rem] font-semibold text-red-600">
                                    {form.errors.type}
                                </p>
                            ) : null}
                        </div>

                        <div>
                            <label
                                htmlFor="procedure-reason"
                                className="mb-1 block text-xs font-bold text-upel-navy dark:text-foreground"
                            >
                                Motivo o detalles
                            </label>
                            <textarea
                                id="procedure-reason"
                                rows={4}
                                maxLength={2000}
                                value={form.data.reason}
                                onChange={(event) =>
                                    form.setData('reason', event.target.value)
                                }
                                placeholder="Explica brevemente tu solicitud (mínimo 10 caracteres)."
                                className="w-full rounded-xl border border-border bg-upel-cloud/50 px-3 py-2 text-xs font-medium text-upel-navy focus:border-upel-blue focus:outline-none dark:bg-muted dark:text-foreground"
                            />
                            <div className="mt-1 flex items-center justify-between text-[0.66rem] text-muted-foreground">
                                <span>
                                    {selectedType?.suggests_attachment
                                        ? 'Este trámite normalmente requiere un soporte adjunto.'
                                        : 'Adjunto opcional.'}
                                </span>
                                <span>{form.data.reason.length}/2000</span>
                            </div>
                            {form.errors.reason ? (
                                <p className="mt-1 text-[0.68rem] font-semibold text-red-600">
                                    {form.errors.reason}
                                </p>
                            ) : null}
                        </div>

                        <div>
                            <label
                                htmlFor="procedure-attachment"
                                className="mb-1 block text-xs font-bold text-upel-navy dark:text-foreground"
                            >
                                Documento de soporte (opcional)
                            </label>
                            <label
                                htmlFor="procedure-attachment"
                                className="flex cursor-pointer items-center gap-2 rounded-xl border border-dashed border-border bg-upel-cloud/40 px-3 py-2.5 text-[0.7rem] font-semibold text-muted-foreground transition-colors hover:border-upel-blue hover:text-upel-blue dark:bg-muted/40"
                            >
                                <Paperclip className="h-4 w-4 shrink-0" />
                                <span className="truncate">
                                    {form.data.attachment?.name ??
                                        'PDF, JPG o PNG · máximo 5 MB'}
                                </span>
                            </label>
                            <input
                                ref={fileInput}
                                id="procedure-attachment"
                                type="file"
                                accept=".pdf,.jpg,.jpeg,.png"
                                className="sr-only"
                                onChange={(event) =>
                                    handleFile(event.target.files?.[0] ?? null)
                                }
                            />
                            {form.errors.attachment ? (
                                <p className="mt-1 text-[0.68rem] font-semibold text-red-600">
                                    {form.errors.attachment}
                                </p>
                            ) : null}
                        </div>

                        <button
                            type="submit"
                            disabled={form.processing}
                            className="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-upel-navy px-4 py-3 text-xs font-extrabold text-white transition-colors hover:bg-upel-navy-800 disabled:opacity-50"
                        >
                            {form.processing ? (
                                <Loader2 className="h-4 w-4 animate-spin" />
                            ) : (
                                <Send className="h-4 w-4" />
                            )}
                            {form.processing
                                ? 'Enviando solicitud...'
                                : 'Enviar solicitud'}
                        </button>
                    </form>
                </div>

                <div className="overflow-hidden rounded-2xl border border-border/80 bg-white shadow-sm lg:col-span-2 dark:bg-card">
                    <div className="flex items-center justify-between border-b border-border px-6 py-4">
                        <div>
                            <h3 className="font-display text-base font-bold text-upel-navy dark:text-foreground">
                                Historial de trámites
                            </h3>
                            <p className="text-xs text-muted-foreground">
                                Seguimiento en tiempo real del estatus de tus
                                solicitudes.
                            </p>
                        </div>
                        <span className="text-[0.68rem] font-bold text-muted-foreground">
                            {procedures.length} solicitud(es)
                        </span>
                    </div>

                    {procedures.length === 0 ? (
                        <div className="p-12 text-center">
                            <Inbox className="mx-auto h-10 w-10 text-muted-foreground/50" />
                            <p className="mt-3 text-sm font-bold text-upel-navy dark:text-foreground">
                                No tienes trámites solicitados
                            </p>
                            <p className="mt-1 text-xs text-muted-foreground">
                                Usa el formulario para registrar tu primera
                                solicitud.
                            </p>
                        </div>
                    ) : (
                        <ul className="divide-y divide-border">
                            {procedures.map((procedure) => (
                                <ProcedureRow
                                    key={procedure.id}
                                    procedure={procedure}
                                />
                            ))}
                        </ul>
                    )}
                </div>
            </div>

            <ConfirmDialog
                open={confirming}
                onOpenChange={setConfirming}
                title="Confirmar solicitud de trámite"
                description={
                    <>
                        Vas a registrar <strong>{selectedType?.label}</strong>.
                        Control de Estudios recibirá tu solicitud con el código
                        de seguimiento correspondiente.
                    </>
                }
                confirmLabel="Registrar solicitud"
                processing={form.processing}
                onConfirm={submit}
            />
        </div>
    );
}

function ProcedureRow({ procedure }: { procedure: StudentProcedure }) {
    return (
        <li className="relative flex flex-col gap-4 p-5 sm:flex-row sm:items-start">
            <span
                className="mt-1 flex shrink-0 items-center justify-center"
                aria-hidden="true"
            >
                <span
                    className={`block h-3 w-3 rounded-full ring-4 ring-white dark:ring-card ${procedureDotClass(procedure.status_tone)}`}
                />
            </span>

            <div className="min-w-0 flex-1">
                <div className="flex flex-wrap items-center gap-2">
                    <p className="text-xs font-bold text-upel-navy dark:text-foreground">
                        {procedure.type_label}
                    </p>
                    <span className="rounded-md bg-upel-cloud px-1.5 py-0.5 font-mono text-[0.62rem] font-bold text-upel-blue dark:bg-muted">
                        {procedure.tracking_code}
                    </span>
                    <ToneBadge tone={procedure.status_tone as Tone}>
                        {procedure.status_label}
                    </ToneBadge>
                </div>

                <p className="mt-1.5 text-[0.72rem] leading-relaxed text-muted-foreground">
                    {procedure.reason}
                </p>

                <div className="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-[0.66rem] text-muted-foreground">
                    {procedure.requested_at ? (
                        <span>Solicitado el {procedure.requested_at}</span>
                    ) : null}
                    {procedure.reviewed_at ? (
                        <span>Atendido el {procedure.reviewed_at}</span>
                    ) : null}
                    {procedure.completed_at ? (
                        <span>Finalizado el {procedure.completed_at}</span>
                    ) : null}
                </div>

                {procedure.admin_notes ? (
                    <div className="mt-3 rounded-xl bg-amber-50 p-3 text-[0.7rem] font-semibold text-amber-800 ring-1 ring-amber-200 dark:bg-amber-500/10 dark:text-amber-300">
                        <span className="font-extrabold">
                            Observación de Control de Estudios:
                        </span>{' '}
                        {procedure.admin_notes}
                    </div>
                ) : null}
            </div>

            <div className="flex shrink-0 flex-wrap items-center gap-2">
                {procedure.attachment_url ? (
                    <a
                        href={procedure.attachment_url}
                        className="inline-flex items-center gap-1.5 rounded-lg border border-border px-2.5 py-1.5 text-[0.66rem] font-bold text-upel-navy hover:bg-upel-cloud dark:text-foreground dark:hover:bg-muted"
                    >
                        <Paperclip className="h-3.5 w-3.5" />
                        Soporte
                    </a>
                ) : null}

                {procedure.response_url ? (
                    <a
                        href={procedure.response_url}
                        className="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-2.5 py-1.5 text-[0.66rem] font-bold text-white hover:bg-emerald-700"
                    >
                        <Download className="h-3.5 w-3.5" />
                        Documento oficial
                    </a>
                ) : (
                    <span className="inline-flex items-center gap-1.5 rounded-lg border border-border px-2.5 py-1.5 text-[0.64rem] font-semibold text-muted-foreground">
                        <FileText className="h-3.5 w-3.5" />
                        Sin documento emitido
                    </span>
                )}
            </div>
        </li>
    );
}
