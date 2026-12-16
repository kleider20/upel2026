import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { ArrowLeft, ImagePlus, Mail, RotateCcw, Save, Type } from 'lucide-react';
import { ColorPicker } from 'primereact/colorpicker';
import { Editor } from 'primereact/editor';
import type { EditorTextChangeEvent } from 'primereact/editor';
import { type FormEvent, useMemo, useRef, useState } from 'react';
import { PageHeader } from '@/components/portal/page-header';
import { ToastBanner } from '@/components/ui/toast-banner';
import { cn } from '@/lib/utils';
import { dashboard as adminDashboard } from '@/routes/admin';

type EmailTemplate = {
    id: number;
    key: string;
    name: string;
    subject: string;
    title: string;
    body: string;
    button_text: string | null;
    available_variables: Record<string, string>;
    is_active: boolean;
    updated_at: string | null;
};

type MailLayout = {
    mail_header_title: string;
    mail_header_subtitle: string;
    mail_header_bg: string;
    mail_accent_color: string;
    mail_button_color: string;
    mail_footer_text: string;
    mail_footer_copyright: string;
    mail_logo_left_path: string;
    mail_logo_right_path: string;
    mail_logo_left_url: string;
    mail_logo_right_url: string;
};

type Props = {
    templates: EmailTemplate[];
    layout: MailLayout;
};

type FocusedField = 'subject' | 'title' | 'body' | 'button_text';
type DesignerMode = 'edit' | 'preview';

/**
 * EN: Sample values used to render the live preview.
 * ES: Valores de ejemplo usados para renderizar la vista previa en vivo.
 */
const SAMPLE_VALUES: Record<string, string> = {
    estudiante: 'María Pérez',
    usuario: 'María Pérez',
    codigo: 'ADM-2026-001',
    tramite: 'Constancia de estudios',
    carrera: 'Maestría en Gerencia Educacional',
    modalidad: 'Presencial',
    estado: 'Aprobado',
    estado_anterior: 'En revisión',
    estado_nuevo: 'Aprobado',
    linea_estado: 'Tu solicitud pasó de En revisión a Aprobado.',
    descripcion_estado: 'Tu solicitud fue aprobada. Pronto recibirás instrucciones para completar tu ingreso.',
    accion: 'aprobó',
    observacion: 'Documentación verificada correctamente.',
    detalle_extra: 'Ya está disponible el documento oficial emitido por Control de Estudios.',
    documentos_pendientes: 'Ninguno.',
    correo: 'maria.perez@ejemplo.com',
    contrasena: 'ClaveTemporal123',
    codigo_estudiante: 'EST-2026-001',
    periodo_ingreso: '2026-I',
    url_seguimiento: '#',
    url_ingreso: '#',
    url_restablecer: '#',
    url_tramites: '#',
    minutos_expiracion: '60',
};

const DEFAULT_HEADER_BG = '#0B2C5F';
const DEFAULT_ACCENT = '#F59E0B';
const DEFAULT_BUTTON = '#0B2C5F';

function renderPreview(template: string, values: Record<string, string>): string {
    return template.replace(/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/g, (_match, key: string) => values[key] ?? `{{${key}}}`);
}

function escapeHtml(value: string): string {
    return value
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function renderHtmlPreview(template: string, values: Record<string, string>): string {
    const rendered = template.replace(/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/g, (_match, key: string) =>
        escapeHtml(values[key] ?? `{{${key}}}`),
    );

    // EN: Legacy plain text support. / ES: Soporte para texto plano legado.
    if (rendered === rendered.replace(/<[^>]+>/g, '')) {
        return escapeHtml(rendered).replace(/\n/g, '<br />');
    }

    return rendered;
}

function normalizeHex(value: string, fallback: string): string {
    const v = value.startsWith('#') ? value : `#${value}`;
    return /^#[0-9A-Fa-f]{6}$/.test(v) ? v.toUpperCase() : fallback;
}

export default function AdminEmailTemplatesIndex({ templates, layout }: Props) {
    const page = usePage<{ flash?: { success?: string; error?: string } }>();
    const success = page.props.flash?.success ?? null;
    const [toast, setToast] = useState<string | null>(null);
    const [selectedId, setSelectedId] = useState<number>(templates[0]?.id ?? 0);
    const [focusedField, setFocusedField] = useState<FocusedField>('body');
    const [mode, setMode] = useState<DesignerMode>('edit');
    // EN: Quill instance for cursor insertion. / ES: Instancia de Quill para insertar en el cursor.
    const quillRef = useRef<{ getSelection: (focus?: boolean) => { index: number; length: number } | null; insertText: (index: number, text: string, source?: string) => void; setSelection: (index: number, length?: number, source?: string) => void; focus: () => void } | null>(null);

    const selected = useMemo(
        () => templates.find((template) => template.id === selectedId) ?? templates[0] ?? null,
        [templates, selectedId],
    );

    const templateForm = useForm({
        subject: selected?.subject ?? '',
        title: selected?.title ?? '',
        body: selected?.body ?? '',
        button_text: selected?.button_text ?? '',
        is_active: selected?.is_active ?? true,
    });

    const layoutForm = useForm({
        mail_header_title: layout.mail_header_title,
        mail_header_subtitle: layout.mail_header_subtitle,
        mail_header_bg: layout.mail_header_bg,
        mail_accent_color: layout.mail_accent_color || DEFAULT_ACCENT,
        mail_button_color: layout.mail_button_color || DEFAULT_BUTTON,
        mail_footer_text: layout.mail_footer_text,
        mail_footer_copyright: layout.mail_footer_copyright,
        mail_logo_left: null as File | null,
        mail_logo_right: null as File | null,
        restore_logo_left: false as boolean,
        restore_logo_right: false as boolean,
    });

    const [leftPreview, setLeftPreview] = useState<string>(layout.mail_logo_left_url);
    const [rightPreview, setRightPreview] = useState<string>(layout.mail_logo_right_url);

    const selectTemplate = (template: EmailTemplate) => {
        setSelectedId(template.id);
        templateForm.setData({
            subject: template.subject,
            title: template.title,
            body: template.body,
            button_text: template.button_text ?? '',
            is_active: template.is_active,
        });
        templateForm.clearErrors();
    };

    const subjectRef = useRef<HTMLInputElement>(null);
    const titleRef = useRef<HTMLInputElement>(null);
    const buttonRef = useRef<HTMLInputElement>(null);

    const insertVariable = (variable: string) => {
        const token = `{{${variable}}}`;

        if (focusedField === 'body') {
            if (quillRef.current) {
                const quill = quillRef.current;
                const selection = quill.getSelection(true);
                const index = selection?.index ?? 0;
                quill.insertText(index, token, 'user');
                quill.setSelection(index + token.length, 0, 'user');
                quill.focus();
            }

            return;
        }

        const field = focusedField;
        const map = {
            subject: { ref: subjectRef, value: templateForm.data.subject },
            title: { ref: titleRef, value: templateForm.data.title },
            button_text: { ref: buttonRef, value: templateForm.data.button_text },
        } as const;
        const target = map[field].ref.current;
        const current = map[field].value ?? '';
        if (!target) {
            templateForm.setData(field, current + token);
            return;
        }
        const start = target.selectionStart ?? current.length;
        const end = target.selectionEnd ?? current.length;
        const next = current.slice(0, start) + token + current.slice(end);
        templateForm.setData(field, next);
        requestAnimationFrame(() => {
            target.focus();
            const pos = start + token.length;
            target.setSelectionRange(pos, pos);
        });
    };

    const submitTemplate = (event: FormEvent) => {
        event.preventDefault();
        if (!selected) return;
        templateForm.put(`/administracion/panel/plantillas-correo/${selected.id}`, {
            preserveScroll: true,
            onSuccess: () => setToast('Plantilla de correo actualizada.'),
        });
    };

    const submitLayout = (event: FormEvent) => {
        event.preventDefault();
        layoutForm.post('/administracion/panel/plantillas-correo/marco', {
            preserveScroll: true,
            forceFormData: true,
            onSuccess: () => {
                setToast('Marco institucional actualizado.');
                layoutForm.setData('mail_logo_left', null);
                layoutForm.setData('mail_logo_right', null);
                layoutForm.setData('restore_logo_left', false);
                layoutForm.setData('restore_logo_right', false);
            },
        });
    };

    const onLogoChange = (side: 'left' | 'right', file: File | null) => {
        if (side === 'left') {
            layoutForm.setData('mail_logo_left', file);
            layoutForm.setData('restore_logo_left', false);
            if (file) setLeftPreview(URL.createObjectURL(file));
        } else {
            layoutForm.setData('mail_logo_right', file);
            layoutForm.setData('restore_logo_right', false);
            if (file) setRightPreview(URL.createObjectURL(file));
        }
    };

    const restoreLogo = (side: 'left' | 'right') => {
        if (side === 'left') {
            layoutForm.setData('mail_logo_left', null);
            layoutForm.setData('restore_logo_left', true);
            setLeftPreview('/images/logos/upel-logo.png');
        } else {
            layoutForm.setData('mail_logo_right', null);
            layoutForm.setData('restore_logo_right', true);
            setRightPreview('/images/logos/impm-logo.png');
        }
    };

    const resetOfficialColors = () => {
        layoutForm.setData('mail_header_bg', DEFAULT_HEADER_BG);
        layoutForm.setData('mail_accent_color', DEFAULT_ACCENT);
        layoutForm.setData('mail_button_color', DEFAULT_BUTTON);
    };

    const previewSubject = renderPreview(templateForm.data.subject, SAMPLE_VALUES);
    const previewTitle = renderPreview(templateForm.data.title, SAMPLE_VALUES);
    const previewBody = renderHtmlPreview(templateForm.data.body, SAMPLE_VALUES);
    const previewButton = renderPreview(templateForm.data.button_text || '', SAMPLE_VALUES);
    const previewSubtitleLines = layoutForm.data.mail_header_subtitle.split(/\r?\n/).filter(Boolean);

    const editorHeader = (
        <span className="ql-formats">
            <button type="button" className="ql-bold" aria-label="Negrita" />
            <button type="button" className="ql-italic" aria-label="Cursiva" />
            <button type="button" className="ql-underline" aria-label="Subrayado" />
            <select className="ql-header" defaultValue="" aria-label="Encabezado">
                <option value="1">Encabezado 1</option>
                <option value="2">Encabezado 2</option>
                <option value="3">Encabezado 3</option>
                <option value="">Normal</option>
            </select>
            <button type="button" className="ql-list" value="ordered" aria-label="Lista numerada" />
            <button type="button" className="ql-list" value="bullet" aria-label="Lista con viñetas" />
            <button type="button" className="ql-clean" aria-label="Limpiar formato" />
        </span>
    );

    const ColorField = ({ label, value, onChange }: { label: string; value: string; onChange: (v: string) => void }) => (
        <div>
            <label className="mb-1.5 block text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase">{label}</label>
            <div className="flex items-center gap-2">
                <ColorPicker format="hex" value={value.replace('#', '')} onChange={(e) => onChange(normalizeHex(String(e.value ?? value.replace('#', '')), value))} className="shrink-0" />
                <input value={value} onChange={(e) => onChange(e.target.value)} className="h-10 w-full rounded-xl border border-border bg-card px-3 text-sm uppercase text-foreground focus:border-upel-blue focus:outline-none focus:ring-2 focus:ring-upel-blue/20" />
            </div>
        </div>
    );

    return (
        <div className="mx-auto flex w-full max-w-7xl flex-col gap-6">
            <Head title="Plantillas de correo" />
            <ToastBanner message={toast ?? success} onClose={() => setToast(null)} />

            <PageHeader
                eyebrow="Configuración"
                title="Plantillas de correo"
                description="Diseña visualmente el marco institucional y el contenido de los correos automáticos. Los cambios se aplican a los próximos envíos."
                actions={
                    <Link href={adminDashboard().url} className="inline-flex h-10 items-center gap-2 rounded-xl border border-border bg-card px-4 text-sm font-medium text-foreground shadow-sm transition-colors hover:bg-muted">
                        <ArrowLeft className="size-4" />
                        Volver al panel
                    </Link>
                }
            />

            <div className="grid gap-6 xl:grid-cols-[320px_minmax(0,1fr)]">
                <aside className="rounded-2xl border border-border/70 bg-white p-4 shadow-sm dark:bg-card">
                    <p className="px-2 text-[0.66rem] font-bold tracking-[0.14em] text-muted-foreground uppercase">Plantillas</p>
                    <div className="mt-3 space-y-1">
                        {templates.map((template) => (
                            <button key={template.id} type="button" onClick={() => selectTemplate(template)} className={cn('flex w-full items-start gap-3 rounded-xl px-3 py-3 text-left transition-colors', selected?.id === template.id ? 'bg-[#0B2C5F] text-white' : 'hover:bg-muted')}>
                                <Mail className={cn('mt-0.5 size-4 shrink-0', selected?.id === template.id ? 'text-white/80' : 'text-muted-foreground')} />
                                <span className="min-w-0">
                                    <span className="block text-sm font-semibold">{template.name}</span>
                                    <span className={cn('mt-0.5 block truncate text-[11px]', selected?.id === template.id ? 'text-white/70' : 'text-muted-foreground')}>{template.key}</span>
                                </span>
                            </button>
                        ))}
                    </div>
                </aside>

                <div className="space-y-6">
                    <form onSubmit={submitLayout} className="rounded-2xl border border-border/70 bg-white p-6 shadow-sm dark:bg-card">
                        <div className="flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <h2 className="font-display text-xl font-bold text-upel-navy dark:text-foreground">Marco institucional</h2>
                                <p className="mt-1 text-sm text-muted-foreground">Personaliza colores, logos y textos del encabezado/pie para todos los correos.</p>
                            </div>
                            <button type="button" onClick={resetOfficialColors} className="inline-flex h-9 items-center gap-2 rounded-xl border border-border px-3 text-xs font-semibold text-foreground hover:bg-muted">
                                <RotateCcw className="size-3.5" /> Restaurar colores oficiales UPEL
                            </button>
                        </div>

                        <div className="mt-5 grid gap-4 md:grid-cols-3">
                            <ColorField label="Color de encabezado" value={layoutForm.data.mail_header_bg} onChange={(v) => layoutForm.setData('mail_header_bg', v)} />
                            <ColorField label="Color de franja / acento" value={layoutForm.data.mail_accent_color} onChange={(v) => layoutForm.setData('mail_accent_color', v)} />
                            <ColorField label="Color del botón principal" value={layoutForm.data.mail_button_color} onChange={(v) => layoutForm.setData('mail_button_color', v)} />
                        </div>

                        <div className="mt-5 grid gap-4 md:grid-cols-2">
                            <div className="rounded-xl border border-border bg-muted/20 p-4">
                                <p className="text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase">Logo izquierdo (UPEL)</p>
                                <div className="mt-3 flex items-center gap-4">
                                    <div className="flex size-16 items-center justify-center rounded-full bg-white p-2 ring-1 ring-border">
                                        <img src={leftPreview} alt="Logo izquierdo" className="h-12 w-12 object-contain" />
                                    </div>
                                    <div className="flex flex-wrap gap-2">
                                        <label className="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-border bg-card px-3 py-2 text-xs font-semibold text-foreground hover:bg-muted">
                                            <ImagePlus className="size-3.5" /> Reemplazar
                                            <input type="file" accept="image/png,image/jpeg,image/webp" className="hidden" onChange={(e) => onLogoChange('left', e.target.files?.[0] ?? null)} />
                                        </label>
                                        <button type="button" onClick={() => restoreLogo('left')} className="inline-flex items-center gap-2 rounded-xl border border-border px-3 py-2 text-xs font-semibold text-foreground hover:bg-muted">Restaurar original</button>
                                    </div>
                                </div>
                            </div>
                            <div className="rounded-xl border border-border bg-muted/20 p-4">
                                <p className="text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase">Logo derecho (IMPM)</p>
                                <div className="mt-3 flex items-center gap-4">
                                    <div className="flex size-16 items-center justify-center rounded-full bg-white p-2 ring-1 ring-border">
                                        <img src={rightPreview} alt="Logo derecho" className="h-12 w-12 object-contain" />
                                    </div>
                                    <div className="flex flex-wrap gap-2">
                                        <label className="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-border bg-card px-3 py-2 text-xs font-semibold text-foreground hover:bg-muted">
                                            <ImagePlus className="size-3.5" /> Reemplazar
                                            <input type="file" accept="image/png,image/jpeg,image/webp" className="hidden" onChange={(e) => onLogoChange('right', e.target.files?.[0] ?? null)} />
                                        </label>
                                        <button type="button" onClick={() => restoreLogo('right')} className="inline-flex items-center gap-2 rounded-xl border border-border px-3 py-2 text-xs font-semibold text-foreground hover:bg-muted">Restaurar original</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div className="mt-5 grid gap-4 md:grid-cols-2">
                            <div>
                                <label className="mb-1.5 block text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase">Título del encabezado</label>
                                <input value={layoutForm.data.mail_header_title} onChange={(e) => layoutForm.setData('mail_header_title', e.target.value)} className="h-10 w-full rounded-xl border border-border bg-card px-3 text-sm focus:border-upel-blue focus:outline-none focus:ring-2 focus:ring-upel-blue/20" />
                            </div>
                            <div>
                                <label className="mb-1.5 block text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase">Copyright</label>
                                <input value={layoutForm.data.mail_footer_copyright} onChange={(e) => layoutForm.setData('mail_footer_copyright', e.target.value)} className="h-10 w-full rounded-xl border border-border bg-card px-3 text-sm focus:border-upel-blue focus:outline-none focus:ring-2 focus:ring-upel-blue/20" />
                            </div>
                            <div className="md:col-span-2">
                                <label className="mb-1.5 block text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase">Subtítulo del encabezado (una línea por fila)</label>
                                <textarea value={layoutForm.data.mail_header_subtitle} onChange={(e) => layoutForm.setData('mail_header_subtitle', e.target.value)} rows={2} className="w-full rounded-xl border border-border bg-card px-3 py-2 text-sm focus:border-upel-blue focus:outline-none focus:ring-2 focus:ring-upel-blue/20" />
                            </div>
                            <div className="md:col-span-2">
                                <label className="mb-1.5 block text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase">Texto del pie</label>
                                <textarea value={layoutForm.data.mail_footer_text} onChange={(e) => layoutForm.setData('mail_footer_text', e.target.value)} rows={2} className="w-full rounded-xl border border-border bg-card px-3 py-2 text-sm focus:border-upel-blue focus:outline-none focus:ring-2 focus:ring-upel-blue/20" />
                            </div>
                        </div>

                        <div className="mt-6 flex justify-end">
                            <button type="submit" disabled={layoutForm.processing} className="inline-flex h-10 items-center gap-2 rounded-xl bg-[#0B2C5F] px-4 text-sm font-medium text-white shadow-sm transition-colors hover:bg-[#09224B] disabled:opacity-60">
                                <Save className="size-4" />
                                {layoutForm.processing ? 'Guardando...' : 'Guardar marco institucional'}
                            </button>
                        </div>
                    </form>

                    {selected && (
                        <form onSubmit={submitTemplate} className="rounded-2xl border border-border/70 bg-white p-6 shadow-sm dark:bg-card">
                            <div className="flex flex-wrap items-start justify-between gap-4">
                                <div>
                                    <h2 className="font-display text-xl font-bold text-upel-navy dark:text-foreground">{selected.name}</h2>
                                    <p className="mt-1 text-sm text-muted-foreground">Clave: <code className="rounded bg-muted px-1.5 py-0.5 text-xs">{selected.key}</code></p>
                                </div>
                                <div className="flex items-center gap-3">
                                    <div className="inline-flex rounded-xl border border-border bg-muted/30 p-1 text-xs font-semibold">
                                        <button type="button" onClick={() => setMode('edit')} className={cn('rounded-lg px-3 py-1.5', mode === 'edit' ? 'bg-white text-upel-navy shadow-sm dark:bg-card' : 'text-muted-foreground')}>Editar plantilla</button>
                                        <button type="button" onClick={() => setMode('preview')} className={cn('rounded-lg px-3 py-1.5', mode === 'preview' ? 'bg-white text-upel-navy shadow-sm dark:bg-card' : 'text-muted-foreground')}>Vista previa</button>
                                    </div>
                                    <label className="inline-flex items-center gap-2 text-sm font-medium text-foreground">
                                        <input type="checkbox" checked={templateForm.data.is_active} onChange={(e) => templateForm.setData('is_active', e.target.checked)} className="size-4 rounded border-border text-[#0B2C5F] focus:ring-[#0B2C5F]" />
                                        Plantilla activa
                                    </label>
                                </div>
                            </div>

                            <div className={cn('mt-5 grid gap-4', mode === 'preview' && 'hidden')}>
                                <div>
                                    <label className="mb-1.5 block text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase">Asunto del correo</label>
                                    <input ref={subjectRef} value={templateForm.data.subject} onFocus={() => setFocusedField('subject')} onChange={(e) => templateForm.setData('subject', e.target.value)} className="h-10 w-full rounded-xl border border-border bg-card px-3 text-sm text-foreground focus:border-upel-blue focus:outline-none focus:ring-2 focus:ring-upel-blue/20" />
                                </div>
                                <div>
                                    <label className="mb-1.5 block text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase">Título principal del correo</label>
                                    <input ref={titleRef} value={templateForm.data.title} onFocus={() => setFocusedField('title')} onChange={(e) => templateForm.setData('title', e.target.value)} className="h-10 w-full rounded-xl border border-border bg-card px-3 text-sm text-foreground focus:border-upel-blue focus:outline-none focus:ring-2 focus:ring-upel-blue/20" />
                                </div>
                                <div>
                                    <label className="mb-1.5 block text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase">Mensaje</label>
                                    <div className="upel-email-editor" onFocusCapture={() => setFocusedField('body')}>
                                        <Editor
                                            value={templateForm.data.body}
                                            onTextChange={(event: EditorTextChangeEvent) => templateForm.setData('body', event.htmlValue ?? '')}
                                            onLoad={(quill) => {
                                                quillRef.current = quill as unknown as typeof quillRef.current;
                                            }}
                                            headerTemplate={editorHeader}
                                            style={{ minHeight: '260px' }}
                                            className="w-full"
                                        />
                                    </div>
                                </div>
                                <div>
                                    <label className="mb-1.5 block text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase">Texto del botón (opcional)</label>
                                    <input ref={buttonRef} value={templateForm.data.button_text} onFocus={() => setFocusedField('button_text')} onChange={(e) => templateForm.setData('button_text', e.target.value)} className="h-10 w-full rounded-xl border border-border bg-card px-3 text-sm text-foreground focus:border-upel-blue focus:outline-none focus:ring-2 focus:ring-upel-blue/20" />
                                </div>
                            </div>

                            <div className="mt-4">
                                <p className="mb-2 flex items-center gap-2 text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase">
                                    <Type className="size-3.5" /> Variables disponibles (clic para insertar)
                                </p>
                                <div className="flex flex-wrap gap-2">
                                    {Object.entries(selected.available_variables ?? {}).map(([key, label]) => (
                                        <button key={key} type="button" onClick={() => insertVariable(key)} title={`Insertar {{${key}}}`} className="inline-flex items-center gap-2 rounded-full border border-upel-blue/20 bg-upel-blue/5 px-3 py-1.5 text-[11px] font-semibold text-upel-blue transition-colors hover:bg-upel-blue/10 dark:text-blue-300">
                                            <span>{label}</span>
                                            <code className="rounded bg-white/70 px-1.5 py-0.5 text-[10px] text-upel-navy dark:bg-black/20 dark:text-blue-200">{`{{${key}}}`}</code>
                                        </button>
                                    ))}
                                </div>
                            </div>

                            <div className="mt-6 flex justify-end">
                                <button type="submit" disabled={templateForm.processing} className="inline-flex h-10 items-center gap-2 rounded-xl bg-[#0B2C5F] px-4 text-sm font-medium text-white shadow-sm transition-colors hover:bg-[#09224B] disabled:opacity-60">
                                    <Save className="size-4" />
                                    {templateForm.processing ? 'Guardando...' : 'Guardar plantilla'}
                                </button>
                            </div>
                        </form>
                    )}

                    <section className="rounded-2xl border border-border/70 bg-white p-6 shadow-sm dark:bg-card">
                        <div className="flex items-center justify-between gap-3">
                            <div>
                                <h2 className="font-display text-xl font-bold text-upel-navy dark:text-foreground">Vista previa en vivo</h2>
                                <p className="mt-1 text-sm text-muted-foreground">Así se verá el correo con el marco institucional y datos de ejemplo.</p>
                            </div>
                            <span className="rounded-full bg-emerald-50 px-3 py-1 text-[11px] font-bold text-emerald-700 ring-1 ring-emerald-200">Datos de ejemplo</span>
                        </div>

                        <div className="mt-5 overflow-hidden rounded-2xl border border-slate-200 bg-[#f3f6fb]">
                            <div style={{ backgroundColor: layoutForm.data.mail_header_bg, borderBottomColor: layoutForm.data.mail_accent_color }} className="border-b-4 px-6 py-6 text-center">
                                <div className="mx-auto flex max-w-xl items-center justify-center gap-4">
                                    <div className="flex size-14 items-center justify-center rounded-full bg-white p-1.5 shadow-sm">
                                        <img src={leftPreview} alt="UPEL" className="h-10 w-10 object-contain" />
                                    </div>
                                    <div className="text-center">
                                        <div className="text-2xl font-extrabold tracking-wide text-white">{layoutForm.data.mail_header_title || 'UPEL - IMPM'}</div>
                                        <div className="mt-2 text-[10px] font-semibold uppercase leading-relaxed tracking-[0.04em] text-[#D7E4F5]">
                                            {previewSubtitleLines.map((line, index) => (
                                                <div key={index}>{line}</div>
                                            ))}
                                        </div>
                                    </div>
                                    <div className="flex size-14 items-center justify-center rounded-full bg-white p-1.5 shadow-sm">
                                        <img src={rightPreview} alt="IMPM" className="h-10 w-10 object-contain" />
                                    </div>
                                </div>
                            </div>

                            <div className="px-4 py-6 sm:px-8">
                                <div className="mx-auto max-w-xl rounded-md bg-white px-8 py-8 shadow-sm ring-1 ring-slate-200">
                                    <p className="text-[11px] font-bold uppercase tracking-wider text-muted-foreground">Asunto: {previewSubject || '—'}</p>
                                    <h3 className="mt-3 text-2xl font-extrabold" style={{ color: layoutForm.data.mail_header_bg }}>{previewTitle || 'Título del correo'}</h3>
                                    <div
                                        className="mt-4 text-[15px] leading-7 text-slate-700 [&_a]:text-upel-blue [&_a]:underline [&_blockquote]:border-l-4 [&_blockquote]:border-slate-300 [&_blockquote]:pl-4 [&_h1]:text-2xl [&_h1]:font-bold [&_h2]:text-xl [&_h2]:font-bold [&_h3]:text-lg [&_h3]:font-bold [&_li]:ml-5 [&_ol]:list-decimal [&_p]:mb-3 [&_ul]:list-disc"
                                        dangerouslySetInnerHTML={{ __html: previewBody || '<p>Escribe el mensaje para ver la vista previa.</p>' }}
                                    />
                                    {previewButton.trim() !== '' && (
                                        <div className="mt-6">
                                            <span className="inline-flex rounded-md px-5 py-3 text-sm font-bold text-white" style={{ backgroundColor: layoutForm.data.mail_button_color }}>
                                                {previewButton}
                                            </span>
                                        </div>
                                    )}
                                </div>

                                <div className="mx-auto mt-6 max-w-xl px-4 text-center">
                                    <p className="text-xs leading-6 text-slate-500">{layoutForm.data.mail_footer_text}</p>
                                    <p className="mt-2 text-xs leading-6 text-slate-500">{layoutForm.data.mail_footer_copyright}</p>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    );
}
