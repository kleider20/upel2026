import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { ArrowLeft, ImagePlus, Mail, Palette, RotateCcw, Save, Type } from 'lucide-react';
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

type Props = { templates: EmailTemplate[]; layout: MailLayout };
type FocusedField = 'subject' | 'title' | 'body' | 'button_text';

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
    anio: String(new Date().getFullYear()),
    year: String(new Date().getFullYear()),
};

const DEFAULT_HEADER_BG = '#0B2C5F';
const DEFAULT_ACCENT = '#F59E0B';
const DEFAULT_BUTTON = '#0B2C5F';

function renderPreview(template: string, values: Record<string, string>): string {
    return template.replace(/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/g, (_match, key: string) => values[key] ?? `{{${key}}}`);
}
function escapeHtml(value: string): string {
    return value.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
}
function resolveYearTokens(value: string): string {
    const year = String(new Date().getFullYear());
    return value.replace(/\{\{\s*(?:anio|year)\s*\}\}|©\s*\d{4}/g, `© ${year}`);
}
function renderHtmlPreview(template: string, values: Record<string, string>): string {
    const rendered = template.replace(/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/g, (_match, key: string) => escapeHtml(values[key] ?? `{{${key}}}`));
    const withYear = resolveYearTokens(rendered);
    if (withYear === withYear.replace(/<[^>]+>/g, '')) {
        return escapeHtml(withYear).replace(/\n/g, '<br />');
    }
    return withYear;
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
    const quillRef = useRef<any>(null);
    const leftLogoInputRef = useRef<HTMLInputElement>(null);
    const rightLogoInputRef = useRef<HTMLInputElement>(null);

    const selected = useMemo(() => templates.find((t) => t.id === selectedId) ?? templates[0] ?? null, [templates, selectedId]);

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
        templateForm.setData({ subject: template.subject, title: template.title, body: template.body, button_text: template.button_text ?? '', is_active: template.is_active });
        templateForm.clearErrors();
    };

    const insertVariable = (variable: string) => {
        const token = `{{${variable}}}`;
        if (focusedField === 'body' && quillRef.current) {
            const quill = quillRef.current;
            const selection = quill.getSelection(true);
            const index = selection?.index ?? 0;
            quill.insertText(index, token, 'user');
            quill.setSelection(index + token.length, 0, 'user');
            quill.focus();
            return;
        }
        const field = focusedField;
        const current = (templateForm.data as any)[field] ?? '';
        (templateForm as any).setData(field, current + token);
    };

    // EN: One button saves frame + template together. / ES: Un solo botón guarda marco + plantilla juntos.
    const submitAll = (event: FormEvent) => {
        event.preventDefault();
        if (!selected) return;
        layoutForm.post('/administracion/panel/plantillas-correo/marco', {
            preserveScroll: true,
            forceFormData: true,
            onSuccess: () => {
                templateForm.put(`/administracion/panel/plantillas-correo/${selected.id}`, {
                    preserveScroll: true,
                    onSuccess: () => setToast('Plantilla y marco institucional guardados.'),
                });
                layoutForm.setData('mail_logo_left', null);
                layoutForm.setData('mail_logo_right', null);
                layoutForm.setData('restore_logo_left', false);
                layoutForm.setData('restore_logo_right', false);
            },
        });
    };

    const onLogoChange = (side: 'left' | 'right', file: File | null) => {
        if (!file) return;
        if (side === 'left') { layoutForm.setData('mail_logo_left', file); layoutForm.setData('restore_logo_left', false); setLeftPreview(URL.createObjectURL(file)); }
        else { layoutForm.setData('mail_logo_right', file); layoutForm.setData('restore_logo_right', false); setRightPreview(URL.createObjectURL(file)); }
    };
    const restoreLogo = (side: 'left' | 'right') => {
        if (side === 'left') { layoutForm.setData('mail_logo_left', null); layoutForm.setData('restore_logo_left', true); setLeftPreview('/images/logos/upel-logo.png'); }
        else { layoutForm.setData('mail_logo_right', null); layoutForm.setData('restore_logo_right', true); setRightPreview('/images/logos/impm-logo.png'); }
    };
    const resetOfficialColors = () => { layoutForm.setData('mail_header_bg', DEFAULT_HEADER_BG); layoutForm.setData('mail_accent_color', DEFAULT_ACCENT); layoutForm.setData('mail_button_color', DEFAULT_BUTTON); };

    const previewSubject = renderPreview(templateForm.data.subject, SAMPLE_VALUES);
    const previewTitle = renderPreview(templateForm.data.title, SAMPLE_VALUES);
    const previewBody = renderHtmlPreview(templateForm.data.body, SAMPLE_VALUES);
    const previewButton = renderPreview(templateForm.data.button_text || '', SAMPLE_VALUES);
    const previewSubtitleLines = layoutForm.data.mail_header_subtitle.split(/\r?\n/).filter(Boolean);
    const previewFooter = resolveYearTokens(layoutForm.data.mail_footer_text);
    const previewCopyright = resolveYearTokens(layoutForm.data.mail_footer_copyright);

    // EN: External Quill toolbar (rendered above the blue banner). / ES: Barra Quill externa (renderizada arriba del banner azul).
    const colorPickerAppendTo = typeof document !== 'undefined' ? document.body : undefined;

    const editorToolbar = (
        <div id="email-wysiwyg-toolbar" className="ql-toolbar ql-snow rounded-t-xl border border-border bg-muted">
            <span className="ql-formats">
                <select className="ql-header" defaultValue="" aria-label="Encabezado">
                    <option value="1">Encabezado 1</option><option value="2">Encabezado 2</option><option value="3">Encabezado 3</option><option value="">Normal</option>
                </select>
                <select className="ql-font" aria-label="Fuente" />
            </span>
            <span className="ql-formats">
                <button type="button" className="ql-bold" aria-label="Negrita" />
                <button type="button" className="ql-italic" aria-label="Cursiva" />
                <button type="button" className="ql-underline" aria-label="Subrayado" />
            </span>
            <span className="ql-formats">
                <select className="ql-color" aria-label="Color de texto" />
                <select className="ql-background" aria-label="Color de fondo" />
            </span>
            <span className="ql-formats">
                <button type="button" className="ql-list" value="ordered" aria-label="Lista numerada" />
                <button type="button" className="ql-list" value="bullet" aria-label="Lista con viñetas" />
                <select className="ql-align" aria-label="Alineación" />
            </span>
            <span className="ql-formats">
                <button type="button" className="ql-link" aria-label="Enlace" />
                <button type="button" className="ql-clean" aria-label="Limpiar formato" />
            </span>
        </div>
    );

    const hiddenInput = "absolute inset-0 h-full w-full cursor-pointer opacity-0";
    const inlineText = "w-full bg-transparent outline-none ring-0 placeholder:text-white/50";

    return (
        <div className="mx-auto flex w-full max-w-7xl flex-col gap-6">
            <Head title="Plantillas de correo" />
            <ToastBanner message={toast ?? success} onClose={() => setToast(null)} />

            <PageHeader
                eyebrow="Configuración"
                title="Plantillas de correo"
                description="Diseña el correo visualmente: haz clic en logos, textos y botón para editarlos en la misma maqueta."
                actions={<Link href={adminDashboard().url} className="inline-flex h-10 items-center gap-2 rounded-xl border border-border bg-card px-4 text-sm font-medium text-foreground shadow-sm hover:bg-muted"><ArrowLeft className="size-4" />Volver al panel</Link>}
            />

            <div className="grid gap-6 xl:grid-cols-[300px_minmax(0,1fr)]">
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

                <div className="space-y-4">
                    <div className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-border/70 bg-white p-4 shadow-sm dark:bg-card">
                        <div className="flex flex-wrap items-center gap-3">
                            <label className="inline-flex items-center gap-2 text-sm font-medium text-foreground">
                                <input type="checkbox" checked={templateForm.data.is_active} onChange={(e) => templateForm.setData('is_active', e.target.checked)} className="size-4 rounded border-border text-[#0B2C5F]" />
                                Plantilla activa
                            </label>
                            {selected && <span className="text-xs text-muted-foreground">Editando: <strong className="text-foreground">{selected.name}</strong></span>}
                        </div>
                        <button type="button" onClick={submitAll as any} disabled={layoutForm.processing || templateForm.processing} className="inline-flex h-10 items-center gap-2 rounded-xl bg-[#0B2C5F] px-4 text-sm font-medium text-white shadow-sm hover:bg-[#09224B] disabled:opacity-60">
                            <Save className="size-4" /> {(layoutForm.processing || templateForm.processing) ? 'Guardando...' : 'Guardar plantilla'}
                        </button>
                    </div>

                    {selected && (
                        <div className="space-y-4">
                            <div className="rounded-2xl border border-border/70 bg-white p-4 shadow-sm dark:bg-card">
                                <p className="mb-2 flex items-center gap-2 text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase"><Type className="size-3.5" /> Variables disponibles (clic para insertar en el mensaje)</p>
                                <div className="flex flex-wrap gap-2">
                                    {Object.entries({ ...(selected.available_variables ?? {}), anio: 'Año actual' }).map(([key, label]) => (
                                        <button key={key} type="button" onClick={() => insertVariable(key)} className="inline-flex items-center gap-2 rounded-full border border-upel-blue/20 bg-upel-blue/5 px-3 py-1.5 text-[11px] font-semibold text-upel-blue hover:bg-upel-blue/10 dark:text-blue-300">
                                            <span>{label}</span>
                                            <code className="rounded bg-white/70 px-1.5 py-0.5 text-[10px] text-upel-navy dark:bg-black/20 dark:text-blue-200">{`{{${key}}}`}</code>
                                        </button>
                                    ))}
                                </div>
                            </div>

                            <div className="flex flex-wrap items-center gap-3 rounded-xl border border-border bg-muted/20 px-3 py-2">
                                <span className="inline-flex items-center gap-1.5 text-[11px] font-semibold text-foreground"><Palette className="size-3.5 text-upel-blue" />Colores del correo:</span>
                                <label className="inline-flex items-center gap-2 text-[11px] font-medium text-muted-foreground">Fondo
                                    <ColorPicker format="hex" value={layoutForm.data.mail_header_bg.replace('#', '')} onChange={(e) => layoutForm.setData('mail_header_bg', normalizeHex(String(e.value ?? ''), layoutForm.data.mail_header_bg))} appendTo={colorPickerAppendTo} />
                                    <input value={layoutForm.data.mail_header_bg} onChange={(e) => layoutForm.setData('mail_header_bg', e.target.value)} className="h-7 w-20 rounded-md border border-border bg-card px-1.5 text-[10px] uppercase text-foreground" />
                                </label>
                                <label className="inline-flex items-center gap-2 text-[11px] font-medium text-muted-foreground">Franja
                                    <ColorPicker format="hex" value={layoutForm.data.mail_accent_color.replace('#', '')} onChange={(e) => layoutForm.setData('mail_accent_color', normalizeHex(String(e.value ?? ''), layoutForm.data.mail_accent_color))} appendTo={colorPickerAppendTo} />
                                    <input value={layoutForm.data.mail_accent_color} onChange={(e) => layoutForm.setData('mail_accent_color', e.target.value)} className="h-7 w-20 rounded-md border border-border bg-card px-1.5 text-[10px] uppercase text-foreground" />
                                </label>
                                <label className="inline-flex items-center gap-2 text-[11px] font-medium text-muted-foreground">Botón
                                    <ColorPicker format="hex" value={layoutForm.data.mail_button_color.replace('#', '')} onChange={(e) => layoutForm.setData('mail_button_color', normalizeHex(String(e.value ?? ''), layoutForm.data.mail_button_color))} appendTo={colorPickerAppendTo} />
                                    <input value={layoutForm.data.mail_button_color} onChange={(e) => layoutForm.setData('mail_button_color', e.target.value)} className="h-7 w-20 rounded-md border border-border bg-card px-1.5 text-[10px] uppercase text-foreground" />
                                </label>
                                <button type="button" onClick={resetOfficialColors} className="inline-flex items-center gap-1 rounded-lg border border-border bg-white px-2.5 py-1.5 text-[11px] font-semibold text-foreground hover:bg-muted dark:bg-card"><RotateCcw className="size-3" />Oficiales</button>
                            </div>

                            <div className="rounded-2xl border border-slate-200 bg-[#f3f6fb] shadow-sm">
                                {/* EN: External toolbar above the blue banner. / ES: Barra externa arriba del banner azul. */}
                                {editorToolbar}
                                <div className="overflow-hidden rounded-b-2xl">
                                {/* EN: Editable banner / ES: Banner editable */}
                                <div style={{ backgroundColor: layoutForm.data.mail_header_bg, borderBottomColor: layoutForm.data.mail_accent_color }} className="border-b-4 px-6 py-8 text-center">
                                    <div className="mx-auto flex max-w-2xl items-center justify-center gap-4">
                                        <div className="group relative flex size-16 shrink-0 items-center justify-center rounded-full bg-white p-1.5 shadow-sm ring-2 ring-transparent hover:ring-white/70">
                                            <img src={leftPreview} alt="UPEL" className="h-11 w-11 object-contain" />
                                            <input ref={leftLogoInputRef} type="file" accept="image/png,image/jpeg,image/webp" className={hiddenInput} onChange={(e) => onLogoChange('left', e.target.files?.[0] ?? null)} title="Clic para cambiar logo UPEL" />
                                            <span className="pointer-events-none absolute -bottom-5 whitespace-nowrap text-[9px] font-semibold text-white/70 opacity-0 group-hover:opacity-100">Cambiar logo</span>
                                        </div>
                                        <div className="min-w-0 text-center">
                                            <input value={layoutForm.data.mail_header_title} onChange={(e) => layoutForm.setData('mail_header_title', e.target.value)} className={cn(inlineText, 'text-center text-2xl font-extrabold tracking-wide text-white')} placeholder="UPEL - IMPM" />
                                            <textarea value={layoutForm.data.mail_header_subtitle} onChange={(e) => layoutForm.setData('mail_header_subtitle', e.target.value)} rows={2} className={cn(inlineText, 'mt-2 resize-none text-center text-[10px] font-semibold uppercase leading-relaxed tracking-[0.04em] text-[#D7E4F5]')} placeholder="Subtítulo institucional" />
                                        </div>
                                        <div className="group relative flex size-16 shrink-0 items-center justify-center rounded-full bg-white p-1.5 shadow-sm ring-2 ring-transparent hover:ring-white/70">
                                            <img src={rightPreview} alt="IMPM" className="h-11 w-11 object-contain" />
                                            <input ref={rightLogoInputRef} type="file" accept="image/png,image/jpeg,image/webp" className={hiddenInput} onChange={(e) => onLogoChange('right', e.target.files?.[0] ?? null)} title="Clic para cambiar logo IMPM" />
                                            <span className="pointer-events-none absolute -bottom-5 whitespace-nowrap text-[9px] font-semibold text-white/70 opacity-0 group-hover:opacity-100">Cambiar logo</span>
                                        </div>
                                    </div>
                                    <div className="mt-3 flex justify-center gap-2">
                                        <button type="button" onClick={() => restoreLogo('left')} className="text-[10px] font-semibold text-white/70 underline underline-offset-2 hover:text-white">Restaurar logo UPEL</button>
                                        <span className="text-white/40">·</span>
                                        <button type="button" onClick={() => restoreLogo('right')} className="text-[10px] font-semibold text-white/70 underline underline-offset-2 hover:text-white">Restaurar logo IMPM</button>
                                    </div>
                                </div>

                                <div className="px-4 py-6 sm:px-8">
                                    <div className="mx-auto max-w-2xl rounded-md bg-white px-8 py-8 shadow-sm ring-1 ring-slate-200">
                                        <div className="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-muted-foreground">
                                            <span className="shrink-0">Asunto:</span>
                                            <input value={templateForm.data.subject} onFocus={() => setFocusedField('subject')} onChange={(e) => templateForm.setData('subject', e.target.value)} className="w-full bg-transparent text-[11px] font-bold uppercase tracking-wider text-muted-foreground outline-none placeholder:text-slate-300" placeholder="Asunto del correo" />
                                        </div>

                                        <input value={templateForm.data.title} onFocus={() => setFocusedField('title')} onChange={(e) => templateForm.setData('title', e.target.value)} className="mt-3 w-full bg-transparent text-2xl font-extrabold outline-none placeholder:text-slate-300" style={{ color: layoutForm.data.mail_header_bg }} placeholder="Título principal del correo" />

                                        <div className="upel-email-editor mt-4" onFocusCapture={() => setFocusedField('body')}>
                                            <Editor
                                                value={templateForm.data.body}
                                                onTextChange={(event: EditorTextChangeEvent) => templateForm.setData('body', event.htmlValue ?? '')}
                                                onLoad={(quill) => { quillRef.current = quill; }}
                                                showHeader={false}
                                                modules={{ toolbar: { container: '#email-wysiwyg-toolbar' } }}
                                                style={{ minHeight: '260px' }}
                                                className="w-full"
                                            />
                                        </div>

                                        <div className="mt-6 pb-4">
                                            <div className="inline-flex min-w-[180px] items-center rounded-md px-4 py-3" style={{ backgroundColor: layoutForm.data.mail_button_color }}>
                                                <input value={templateForm.data.button_text} onFocus={() => setFocusedField('button_text')} onChange={(e) => templateForm.setData('button_text', e.target.value)} className="w-full bg-transparent text-center text-sm font-bold text-white outline-none placeholder:text-white/60" placeholder="Texto del botón (opcional)" />
                                            </div>
                                            <p className="mt-2 text-[11px] text-muted-foreground">Haz clic en el botón para editar su etiqueta.</p>
                                        </div>
                                    </div>

                                    <div className="mx-auto mt-6 max-w-2xl px-4 text-center">
                                        <textarea value={layoutForm.data.mail_footer_text} onChange={(e) => layoutForm.setData('mail_footer_text', e.target.value)} rows={2} className="w-full resize-none bg-transparent text-center text-xs leading-6 text-slate-500 outline-none" placeholder="Texto del pie" />
                                        <input value={layoutForm.data.mail_footer_copyright} onChange={(e) => layoutForm.setData('mail_footer_copyright', e.target.value)} className="mt-1 w-full bg-transparent text-center text-xs leading-6 text-slate-500 outline-none" placeholder="© {{anio}} UPEL - IMPM. Todos los derechos reservados." />
                                        <p className="mt-2 text-[10px] text-slate-400">Usa <code>{'{{anio}}'}</code> para que el año se actualice automáticamente.</p>
                                    </div>
                                </div>
                                </div>
                            </div>
                        </div>
                    )}

                    <section className="rounded-2xl border border-border/70 bg-white p-4 shadow-sm dark:bg-card">
                        <div className="mb-4 flex items-center justify-between gap-3">
                            <div>
                                <h2 className="font-display text-xl font-bold text-upel-navy dark:text-foreground">Vista previa en vivo</h2>
                                <p className="mt-1 text-sm text-muted-foreground">Se actualiza al instante con los datos de ejemplo mientras editas arriba.</p>
                            </div>
                            <span className="rounded-full bg-emerald-50 px-3 py-1 text-[11px] font-bold text-emerald-700 ring-1 ring-emerald-200">Datos de ejemplo</span>
                        </div>
                        <div className="overflow-hidden rounded-2xl border border-slate-200 bg-[#f3f6fb]">
                            <div style={{ backgroundColor: layoutForm.data.mail_header_bg, borderBottomColor: layoutForm.data.mail_accent_color }} className="border-b-4 px-6 py-6 text-center">
                                <div className="mx-auto flex max-w-xl items-center justify-center gap-4">
                                    <div className="flex size-14 items-center justify-center rounded-full bg-white p-1.5 shadow-sm"><img src={leftPreview} alt="UPEL" className="h-10 w-10 object-contain" /></div>
                                    <div className="text-center">
                                        <div className="text-2xl font-extrabold tracking-wide text-white">{layoutForm.data.mail_header_title || 'UPEL - IMPM'}</div>
                                        <div className="mt-2 text-[10px] font-semibold uppercase leading-relaxed tracking-[0.04em] text-[#D7E4F5]">{previewSubtitleLines.map((line, i) => <div key={i}>{line}</div>)}</div>
                                    </div>
                                    <div className="flex size-14 items-center justify-center rounded-full bg-white p-1.5 shadow-sm"><img src={rightPreview} alt="IMPM" className="h-10 w-10 object-contain" /></div>
                                </div>
                            </div>
                            <div className="px-4 py-6 sm:px-8">
                                <div className="mx-auto max-w-xl rounded-md bg-white px-8 py-8 shadow-sm ring-1 ring-slate-200">
                                    <p className="text-[11px] font-bold uppercase tracking-wider text-muted-foreground">Asunto: {previewSubject || '—'}</p>
                                    <h3 className="mt-3 text-2xl font-extrabold" style={{ color: layoutForm.data.mail_header_bg }}>{previewTitle || 'Título del correo'}</h3>
                                    <div className="mt-4 text-[15px] leading-7 text-slate-700 [&_a]:text-upel-blue [&_a]:underline [&_blockquote]:border-l-4 [&_blockquote]:border-slate-300 [&_blockquote]:pl-4 [&_h1]:text-2xl [&_h1]:font-bold [&_h2]:text-xl [&_h2]:font-bold [&_h3]:text-lg [&_h3]:font-bold [&_li]:ml-5 [&_ol]:list-decimal [&_p]:mb-3 [&_ul]:list-disc" dangerouslySetInnerHTML={{ __html: previewBody || '<p>Escribe el mensaje para ver la vista previa.</p>' }} />
                                    {previewButton.trim() !== '' && <div className="mt-6"><span className="inline-flex rounded-md px-5 py-3 text-sm font-bold text-white" style={{ backgroundColor: layoutForm.data.mail_button_color }}>{previewButton}</span></div>}
                                </div>
                                <div className="mx-auto mt-6 max-w-xl px-4 text-center">
                                    <p className="text-xs leading-6 text-slate-500">{previewFooter}</p>
                                    <p className="mt-2 text-xs leading-6 text-slate-500">{previewCopyright}</p>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    );
}
