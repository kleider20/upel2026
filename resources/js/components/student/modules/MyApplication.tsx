import { useForm } from '@inertiajs/react';
import {
    AlertCircle,
    CheckCircle2,
    Download,
    ExternalLink,
    Eye,
    FileSearch,
    FileText,
    GraduationCap,
    History,
    School,
    Upload,
    UserRound,
} from 'lucide-react';
import { type FormEvent, useMemo, useState } from 'react';
import { ToneBadge, type Tone } from '@/components/portal/tone-badge';
import type { StudentAdmissionDocument, StudentDashboardProps } from '@/types/student';

type DisplayDocument = StudentAdmissionDocument & {
    is_missing?: boolean;
};

const NON_CONSIGNABLE_TYPES = new Set(['constancia_admision']);

function historyDotClass(title: string): string {
    const t = title.toLowerCase();

    if (
        t.includes('rechazad') ||
        t.includes('rechazo') ||
        t.includes('observación bloqueante')
    ) {
        return 'bg-red-500';
    }

    if (
        t.includes('validado') ||
        t.includes('se ha validado') ||
        t.includes('aprobada') ||
        t.includes('convertida en estudiante') ||
        t.includes('recibida')
    ) {
        return 'bg-emerald-500';
    }

    if (
        t.includes('cargaste') ||
        t.includes('actualizaste') ||
        t.includes('solicitó una actualización') ||
        t.includes('en revisión') ||
        t.includes('pendiente')
    ) {
        return 'bg-amber-400';
    }

    return 'bg-amber-400';
}

/**
 * Expediente de admisión del estudiante: datos personales, récord de
 * bachillerato, documentos e historial de la solicitud que originó su cuenta.
 */
export function MyApplication({
    admission,
    profile,
    document_types,
    documents_upload_url,
}: StudentDashboardProps) {
    const typeOptions = useMemo(
        () => new Map(document_types.map((type) => [type.value, type])),
        [document_types],
    );
    const [selectedFiles, setSelectedFiles] = useState<Record<string, File | null>>({});
    const [fileNames, setFileNames] = useState<Record<string, string>>({});
    const [localErrors, setLocalErrors] = useState<Record<string, string | null>>({});
    const [uploadingType, setUploadingType] = useState<string | null>(null);
    const form = useForm<{ type: string; document: File | null }>({
        type: '',
        document: null,
    });

    if (admission === null) {
        return (
            <div className="rounded-2xl border border-border/80 bg-white p-8 text-center shadow-sm">
                <span className="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-upel-cloud text-upel-blue">
                    <FileSearch className="h-6 w-6" aria-hidden="true" />
                </span>
                <h3 className="mt-4 font-display text-lg font-bold text-upel-navy">
                    Sin solicitud vinculada
                </h3>
                <p className="mx-auto mt-1 max-w-md text-xs leading-relaxed text-muted-foreground">
                    Tu cuenta no tiene una solicitud de admisión asociada. Si
                    crees que es un error, contacta a control de estudios.
                </p>
            </div>
        );
    }

    const documents: DisplayDocument[] = [...admission.documents];

    for (const option of document_types) {
        if (NON_CONSIGNABLE_TYPES.has(option.value)) {
            continue;
        }

        if (documents.some((document) => document.type === option.value)) {
            continue;
        }

        documents.push({
            id: -(documents.length + 1),
            type: option.value,
            type_label: option.label,
            status: 'missing',
            status_label: 'Sin cargar',
            status_tone: 'red',
            original_name: null,
            size: '—',
            notes: null,
            uploaded_at: null,
            is_previewable: false,
            is_required_for_graduation: option.required || option.value === 'registro_sni',
            preview_url: '#',
            download_url: '#',
            is_missing: true,
        });
    }

    const orderedDocuments = documents.sort((a, b) => {
        const aConsignable = !NON_CONSIGNABLE_TYPES.has(a.type);
        const bConsignable = !NON_CONSIGNABLE_TYPES.has(b.type);
        if (aConsignable !== bConsignable) return aConsignable ? -1 : 1;
        return a.type_label.localeCompare(b.type_label, 'es');
    });

    const submitDocument = (event: FormEvent<HTMLFormElement>, type: string) => {
        event.preventDefault();
        const file = selectedFiles[type] ?? null;

        if (!file) {
            setLocalErrors((current) => ({ ...current, [type]: 'Selecciona un archivo para continuar.' }));
            return;
        }

        if (file.size > 5 * 1024 * 1024) {
            setLocalErrors((current) => ({ ...current, [type]: 'El archivo supera el tamaño máximo permitido (5 MB).' }));
            return;
        }

        setLocalErrors((current) => ({ ...current, [type]: null }));
        setUploadingType(type);
        form.transform(() => ({ type, document: file }));
        form.post(documents_upload_url, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                setSelectedFiles((current) => ({ ...current, [type]: null }));
                setFileNames((current) => ({ ...current, [type]: '' }));
            },
            onFinish: () => setUploadingType(null),
        });
    };

    return (
        <div className="space-y-6">
            {/* Encabezado de la solicitud */}
            <div className="relative overflow-hidden rounded-[24px] bg-[linear-gradient(135deg,#0a2540_0%,#113a63_50%,#1e5fa8_100%)] p-6 text-white shadow-xl sm:p-8">
                <div className="upel-grid pointer-events-none absolute inset-0 opacity-40" aria-hidden="true" />
                <div className="relative z-10 flex flex-col justify-between gap-6 md:flex-row md:items-center">
                    <div>
                        <span className="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3.5 py-1 text-[0.68rem] font-bold tracking-widest text-upel-gold-light uppercase backdrop-blur-md">
                            <FileSearch className="h-3.5 w-3.5" aria-hidden="true" />
                            Expediente de admisión
                        </span>
                        <h2 className="mt-3 font-display text-2xl font-bold tracking-tight text-white sm:text-3xl">
                            Solicitud {admission.code}
                        </h2>
                        <p className="mt-1.5 max-w-xl text-sm leading-relaxed text-white/75">
                            {admission.career ?? 'Carrera no asignada'} · {admission.modality} · Período {admission.period_year}
                        </p>
                    </div>

                    <div className="flex flex-col items-start gap-3">
                        <span className="inline-flex items-center gap-1.5 rounded-full bg-upel-gold px-4 py-1.5 text-xs font-extrabold tracking-widest text-upel-navy uppercase shadow-[0_10px_24px_-12px_rgba(201,162,39,0.9)] ring-2 ring-white/40">
                            <CheckCircle2 className="h-3.5 w-3.5" aria-hidden="true" />
                            {admission.status_label}
                        </span>
                        <a
                            href={admission.tracking_url}
                            className="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-4 py-2.5 text-xs font-bold text-white backdrop-blur-md transition-colors hover:bg-white/20"
                        >
                            <ExternalLink className="h-4 w-4" aria-hidden="true" />
                            Ver comprobante
                        </a>
                    </div>
                </div>
            </div>

            {/* Fechas clave */}
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div className="rounded-2xl border border-border bg-white p-4 shadow-sm">
                    <p className="text-[0.62rem] font-extrabold tracking-[0.14em] text-muted-foreground uppercase">Enviada</p>
                    <p className="mt-1 font-display text-sm font-bold text-upel-navy">{admission.submitted_at ?? '—'}</p>
                </div>
                <div className="rounded-2xl border border-border bg-white p-4 shadow-sm">
                    <p className="text-[0.62rem] font-extrabold tracking-[0.14em] text-muted-foreground uppercase">Revisada</p>
                    <p className="mt-1 font-display text-sm font-bold text-upel-navy">{admission.reviewed_at ?? '—'}</p>
                </div>
                <div className="rounded-2xl border border-border bg-white p-4 shadow-sm">
                    <p className="text-[0.62rem] font-extrabold tracking-[0.14em] text-muted-foreground uppercase">Estudiante desde</p>
                    <p className="mt-1 font-display text-sm font-bold text-upel-navy">{admission.converted_at ?? '—'}</p>
                </div>
                <div className="rounded-2xl border border-border bg-white p-4 shadow-sm">
                    <p className="text-[0.62rem] font-extrabold tracking-[0.14em] text-muted-foreground uppercase">Código de estudiante</p>
                    <p className="mt-1 font-display text-sm font-bold text-upel-navy">{profile?.student_code ?? '—'}</p>
                </div>
            </div>

            <div className="grid gap-6 lg:grid-cols-2">
                <div className="rounded-2xl border border-border/80 bg-white p-6 shadow-sm">
                    <h3 className="flex items-center gap-2 border-b border-border pb-4 font-display text-base font-bold text-upel-navy">
                        <UserRound className="h-4 w-4 text-upel-blue" aria-hidden="true" />
                        Datos personales
                    </h3>
                    <dl className="mt-4 space-y-3 text-xs">
                        <Row label="Nombre completo" value={admission.full_name} />
                        <Row label="Cédula de identidad" value={admission.formatted_id_number} />
                        <Row label="Fecha de nacimiento" value={`${admission.birth_date} · ${admission.age} años`} />
                        <Row label="Género" value={admission.gender} />
                        <Row label="Nacionalidad" value={admission.nationality} />
                        <Row label="Correo" value={admission.email} />
                        <Row label="Teléfono" value={admission.phone} />
                        <Row label="Dirección" value={admission.address} last />
                    </dl>
                </div>

                <div className="space-y-6">
                    <div className="rounded-2xl border border-border/80 bg-white p-6 shadow-sm">
                        <h3 className="flex items-center gap-2 border-b border-border pb-4 font-display text-base font-bold text-upel-navy">
                            <GraduationCap className="h-4 w-4 text-upel-blue" aria-hidden="true" />
                            Datos académicos
                        </h3>
                        <dl className="mt-4 space-y-3 text-xs">
                            <Row label="Carrera" value={admission.career} />
                            <Row label="Código de carrera" value={admission.career_code} />
                            <Row label="Modalidad" value={admission.modality} />
                            <Row label="Horario" value={admission.schedule} />
                            <Row label="Turno" value={admission.shift} />
                            <Row label="Período de ingreso" value={String(admission.period_year)} last />
                        </dl>
                    </div>

                    <div className="rounded-2xl border border-border/80 bg-white p-6 shadow-sm">
                        <h3 className="flex items-center gap-2 border-b border-border pb-4 font-display text-base font-bold text-upel-navy">
                            <School className="h-4 w-4 text-upel-blue" aria-hidden="true" />
                            Récord de bachillerato
                        </h3>
                        <dl className="mt-4 space-y-3 text-xs">
                            <Row label="Plantel" value={admission.high_school} />
                            <Row label="Año de graduación" value={admission.high_school_year !== null ? String(admission.high_school_year) : null} />
                            <Row label="Promedio" value={`${admission.high_school_average} pts.`} last />
                        </dl>
                    </div>
                </div>
            </div>

            {/* Documentos */}
            <div className="overflow-hidden rounded-2xl border border-border/80 bg-white shadow-sm">
                <div className="flex items-center justify-between border-b border-border px-6 py-4">
                    <h3 className="flex items-center gap-2 font-display text-base font-bold text-upel-navy">
                        <FileText className="h-4 w-4 text-upel-blue" aria-hidden="true" />
                        Documentos del expediente
                    </h3>
                    <span className="text-[0.68rem] font-bold text-muted-foreground">
                        {orderedDocuments.length} archivo{orderedDocuments.length === 1 ? '' : 's'}
                    </span>
                </div>

                {orderedDocuments.length === 0 ? (
                    <p className="px-6 py-8 text-center text-xs font-semibold text-muted-foreground">
                        La solicitud no tiene documentos cargados.
                    </p>
                ) : (
                    <ul className="divide-y divide-border">
                        {orderedDocuments.map((document) => {
                            const canUpload =
                                !NON_CONSIGNABLE_TYPES.has(document.type) &&
                                document.status !== 'validado';
                            const option = typeOptions.get(document.type);
                            const accept = option?.accept ?? '.pdf,.jpg,.jpeg,.png';
                            const isMissing = document.is_missing || document.status === 'missing' || !document.original_name;

                            return (
                                <li key={`${document.type}-${document.id}`} className="px-6 py-4">
                                    <div className="flex flex-wrap items-start justify-between gap-3">
                                        <div className="flex min-w-0 items-start gap-3">
                                            <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-upel-cloud text-upel-blue">
                                                <FileText className="h-4 w-4" aria-hidden="true" />
                                            </span>
                                            <div className="min-w-0">
                                                <p className="text-xs font-bold text-upel-navy">
                                                    {document.type_label}
                                                    {document.is_required_for_graduation ? (
                                                        <span className="ml-2 text-[0.62rem] font-extrabold text-upel-gold">Requerido para graduación</span>
                                                    ) : null}
                                                </p>
                                                <p className="mt-0.5 text-[0.68rem] text-muted-foreground">
                                                    {isMissing ? 'Aún no cargado.' : document.original_name}
                                                    {!isMissing && document.size ? ` · ${document.size}` : ''}
                                                    {document.uploaded_at ? ` · ${document.uploaded_at}` : ''}
                                                </p>
                                                {document.notes ? (
                                                    <p className="mt-1 text-[0.65rem] font-semibold text-amber-700">Observación de Control de Estudios: {document.notes}</p>
                                                ) : null}
                                            </div>
                                        </div>
                                        <div className="flex flex-wrap items-center gap-2">
                                            <ToneBadge tone={document.status_tone as Tone}>{document.status_label}</ToneBadge>
                                            {!isMissing && document.is_previewable && document.preview_url !== '#' ? (
                                                <a href={document.preview_url} target="_blank" rel="noreferrer" className="inline-flex items-center gap-1 rounded-lg border border-border px-2.5 py-1.5 text-[0.65rem] font-bold text-upel-navy hover:bg-upel-cloud">
                                                    <Eye className="h-3.5 w-3.5" aria-hidden="true" />Ver
                                                </a>
                                            ) : null}
                                            {!isMissing && document.download_url !== '#' ? (
                                                <a href={document.download_url} className="inline-flex items-center gap-1 rounded-lg border border-border px-2.5 py-1.5 text-[0.65rem] font-bold text-upel-navy hover:bg-upel-cloud">
                                                    <Download className="h-3.5 w-3.5" aria-hidden="true" />Descargar
                                                </a>
                                            ) : null}
                                        </div>
                                    </div>

                                    {canUpload ? (
                                        <form onSubmit={(event) => submitDocument(event, document.type)} className="mt-3 rounded-xl border border-border/70 bg-upel-cloud/30 p-3">
                                            <div className="flex flex-col gap-3 sm:flex-row sm:items-end">
                                                <label className="block min-w-0 flex-1">
                                                    <span className="mb-1 block text-[0.62rem] font-extrabold tracking-[0.12em] text-muted-foreground uppercase">
                                                        {isMissing ? 'Subir archivo' : 'Reemplazar archivo'}
                                                    </span>
                                                    <input
                                                        id={`document-upload-${document.type}`}
                                                        type="file"
                                                        accept={accept}
                                                        onChange={(event) => {
                                                            const file = event.target.files?.[0] ?? null;
                                                            setSelectedFiles((current) => ({ ...current, [document.type]: file }));
                                                            setFileNames((current) => ({ ...current, [document.type]: file?.name ?? '' }));
                                                            if (file && file.size > 5 * 1024 * 1024) {
                                                                setLocalErrors((current) => ({ ...current, [document.type]: 'El archivo supera el tamaño máximo permitido (5 MB).' }));
                                                            } else {
                                                                setLocalErrors((current) => ({ ...current, [document.type]: null }));
                                                            }
                                                        }}
                                                        className="block w-full rounded-lg border border-border bg-white px-3 py-2 text-xs text-upel-navy file:mr-3 file:rounded-md file:border-0 file:bg-upel-cloud file:px-3 file:py-1.5 file:text-[0.68rem] file:font-bold file:text-upel-navy"
                                                    />
                                                </label>
                                                <button
                                                    type="submit"
                                                    disabled={(uploadingType === document.type && form.processing) || !selectedFiles[document.type] || !!localErrors[document.type]}
                                                    className="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-upel-navy px-4 py-2.5 text-xs font-extrabold text-white transition-colors hover:bg-upel-navy-800 disabled:cursor-not-allowed disabled:opacity-60"
                                                >
                                                    <Upload className="h-4 w-4" aria-hidden="true" />
                                                    {uploadingType === document.type && form.processing
                                                        ? 'Cargando...'
                                                        : isMissing
                                                            ? 'Subir archivo'
                                                            : 'Reemplazar'}
                                                </button>
                                            </div>
                                            <div className="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-[0.65rem] text-muted-foreground">
                                                <span>PDF, JPG, JPEG o PNG (según el tipo). Máximo 5 MB.</span>
                                                {fileNames[document.type] ? <span className="font-semibold text-upel-slate">Seleccionado: {fileNames[document.type]}</span> : null}
                                            </div>
                                            {localErrors[document.type] ? (
                                                <p className="mt-2 flex items-center gap-1.5 text-[0.68rem] font-semibold text-red-600">
                                                    <AlertCircle className="h-3.5 w-3.5" aria-hidden="true" />
                                                    {localErrors[document.type]}
                                                </p>
                                            ) : null}
                                            {form.errors.document && uploadingType === null && selectedFiles[document.type] ? (
                                                <p className="mt-2 text-[0.68rem] font-semibold text-red-600">{form.errors.document}</p>
                                            ) : null}
                                            {!isMissing ? (
                                                <p className="mt-2 text-[0.65rem] leading-relaxed text-muted-foreground">
                                                    Al reemplazar el documento, su estado volverá a <strong>pendiente</strong> hasta que Control de Estudios lo valide.
                                                </p>
                                            ) : null}
                                        </form>
                                    ) : null}
                                </li>
                            );
                        })}
                    </ul>
                )}
            </div>

            {/* Historial */}
            <div className="rounded-2xl border border-border/80 bg-white p-6 shadow-sm">
                <h3 className="flex items-center gap-2 border-b border-border pb-4 font-display text-base font-bold text-upel-navy">
                    <History className="h-4 w-4 text-upel-blue" aria-hidden="true" />
                    Historial de la solicitud
                </h3>

                {admission.history.length === 0 ? (
                    <p className="mt-4 text-xs font-semibold text-muted-foreground">
                        Todavía no hay cambios registrados.
                    </p>
                ) : (
                    <ol className="mt-5 space-y-4 border-l-2 border-upel-mist pl-4">
                        {admission.history.map((entry) => (
                            <li key={entry.id} className="relative">
                                <span className={`absolute top-1 -left-[21px] h-3 w-3 rounded-full ring-4 ring-white ${historyDotClass(entry.title)}`} aria-hidden="true" />
                                <p className="text-xs font-bold text-upel-navy">{entry.title}</p>
                                <p className="mt-0.5 text-[0.65rem] text-muted-foreground">
                                    {entry.date ?? '—'} · {entry.changed_by}
                                </p>
                                {entry.from !== entry.to ? (
                                    <p className="mt-0.5 text-[0.65rem] font-semibold text-upel-slate">
                                        {entry.from} → {entry.to}
                                    </p>
                                ) : null}
                                {entry.note ? (
                                    <p className="mt-1 rounded-lg bg-upel-cloud px-3 py-2 text-[0.68rem] leading-relaxed text-upel-slate">
                                        {entry.note}
                                    </p>
                                ) : null}
                            </li>
                        ))}
                    </ol>
                )}
            </div>

            {admission.review_notes ? (
                <div className="rounded-2xl border border-upel-gold/30 bg-upel-gold/5 p-5">
                    <p className="text-[0.62rem] font-extrabold tracking-[0.14em] text-upel-navy uppercase">
                        Observaciones de admisión
                    </p>
                    <p className="mt-1 text-xs leading-relaxed text-upel-slate">
                        {admission.review_notes}
                    </p>
                </div>
            ) : null}
        </div>
    );
}

function Row({
    label,
    value,
    last = false,
}: {
    label: string;
    value: string | null;
    last?: boolean;
}) {
    return (
        <div
            className={
                last
                    ? 'flex justify-between gap-4'
                    : 'flex justify-between gap-4 border-b border-border/60 pb-2.5'
            }
        >
            <dt className="text-muted-foreground">{label}</dt>
            <dd className="max-w-[60%] text-right font-bold text-upel-navy">
                {value ?? '—'}
            </dd>
        </div>
    );
}
