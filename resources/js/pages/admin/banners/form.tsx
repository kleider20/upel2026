import { useEffect, useMemo, useRef, useState, type FormEvent } from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import { Editor } from 'primereact/editor';
import type { EditorTextChangeEvent } from 'primereact/editor';
import { ArrowLeft, CalendarClock, ImagePlus, Loader2, Save } from 'lucide-react';
import { BannerPreview } from '@/components/admin/banner-preview';
import type { HeroSlide } from '@/components/landing/hero-slider';
import InputError from '@/components/input-error';
import { PageHeader } from '@/components/portal/page-header';
import { cn } from '@/lib/utils';
import { index as bannersIndex } from '@/routes/admin/banners';
import { store as bannersStore, update as bannersUpdate } from '@/routes/admin/banners';

type BannerRecord = {
    id: number;
    tag: string;
    title_start: string;
    title_highlight: string;
    title_end: string | null;
    description: string;
    visual: string;
    image_url: string | null;
    countdown_at: string | null;
    countdown_label: string | null;
    countdown_source?: string;
    primary_label: string | null;
    primary_url: string | null;
    secondary_label: string | null;
    secondary_url: string | null;
    sort_order: number;
    is_active: boolean;
};

type BannerFormData = {
    tag: string;
    title_start: string;
    title_highlight: string;
    title_end: string;
    description: string;
    visual: string;
    image: File | null;
    remove_image: boolean;
    countdown_at: string;
    countdown_label: string;
    countdown_source: string;
    primary_label: string;
    primary_url: string;
    secondary_label: string;
    secondary_url: string;
    sort_order: string;
    is_active: boolean;
};

type Option = { value: string; label: string };
type CountdownDates = {
    pre_enrollment_at: string;
    enrollment_at: string;
    pre_enrollment_label: string;
    enrollment_label: string;
};

type Props = {
    banner: BannerRecord | null;
    visual_options: Option[];
    countdown_source_options?: Option[];
    countdown_dates?: CountdownDates;
};

const labelClass = 'mb-1.5 block text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase';
const inputClass = 'h-10 w-full rounded-xl border border-border bg-upel-cloud/50 px-3 text-xs font-semibold text-foreground placeholder:text-muted-foreground focus:border-upel-blue focus:bg-white focus:outline-none dark:bg-muted/40 dark:focus:bg-card';

/** Convierte un ISO a `datetime-local` en la zona horaria de Venezuela. */
function toDateTimeLocal(iso: string | null): string {
    if (!iso) return '';
    const parts = new Intl.DateTimeFormat('sv-SE', { timeZone: 'America/Caracas', year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hour12: false }).formatToParts(new Date(iso));
    const value = (type: Intl.DateTimeFormatPartTypes) => parts.find((part) => part.type === type)?.value ?? '';
    return `${value('year')}-${value('month')}-${value('day')}T${value('hour')}:${value('minute')}`;
}

/** Convierte el valor de `datetime-local` a ISO con el offset de Venezuela. */
function toIsoDateTime(value: string): string {
    const normalized = value.length === 16 ? `${value}:00` : value;
    return new Date(`${normalized}-04:00`).toISOString();
}

/**
 * EN: Visual WYSIWYG banner editor with dynamic countdown sources.
 * ES: Editor visual WYSIWYG de banner con orígenes dinámicos de cuenta regresiva.
 */
export default function AdminBannerForm({ banner, countdown_source_options = [], countdown_dates }: Props) {
    const isEditing = banner !== null;
    const quillRef = useRef<any>(null);
    const imageInputRef = useRef<HTMLInputElement>(null);
    const [focusedField, setFocusedField] = useState<'tag' | 'title_start' | 'title_highlight' | 'title_end' | 'description' | 'countdown_label' | 'primary_label' | 'primary_url' | 'secondary_label' | 'secondary_url'>('description');

    const form = useForm<BannerFormData>({
        tag: banner?.tag ?? '',
        title_start: banner?.title_start ?? '',
        title_highlight: banner?.title_highlight ?? '',
        title_end: banner?.title_end ?? '',
        description: banner?.description ?? '',
        visual: banner?.visual ?? 'imagen',
        image: null,
        remove_image: false,
        countdown_at: toDateTimeLocal(banner?.countdown_at ?? null),
        countdown_label: banner?.countdown_label ?? 'Apertura de inscripciones',
        countdown_source: banner?.countdown_source ?? 'pre_enrollment',
        primary_label: banner?.primary_label ?? '',
        primary_url: banner?.primary_url ?? '',
        secondary_label: banner?.secondary_label ?? '',
        secondary_url: banner?.secondary_url ?? '',
        sort_order: banner ? String(banner.sort_order) : '0',
        is_active: banner?.is_active ?? true,
    });

    const [uploadedImageUrl, setUploadedImageUrl] = useState<string | null>(null);
    useEffect(() => {
        const image = form.data.image;
        if (!image) { setUploadedImageUrl(null); return; }
        const url = URL.createObjectURL(image);
        setUploadedImageUrl(url);
        return () => URL.revokeObjectURL(url);
    }, [form.data.image]);

    const hasImage = form.data.visual === 'imagen' || form.data.visual === 'imagen_countdown';
    const hasCountdown = form.data.visual === 'countdown' || form.data.visual === 'imagen_countdown';

    const resolvedCountdownAt = useMemo(() => {
        if (form.data.countdown_source === 'pre_enrollment') return countdown_dates?.pre_enrollment_at ?? null;
        if (form.data.countdown_source === 'enrollment') return countdown_dates?.enrollment_at ?? null;
        return form.data.countdown_at ? toIsoDateTime(form.data.countdown_at) : null;
    }, [form.data.countdown_source, form.data.countdown_at, countdown_dates]);

    const resolvedCountdownLabelDate = useMemo(() => {
        if (form.data.countdown_source === 'pre_enrollment') return countdown_dates?.pre_enrollment_label ?? '';
        if (form.data.countdown_source === 'enrollment') return countdown_dates?.enrollment_label ?? '';
        if (!form.data.countdown_at) return '';
        try {
            return new Intl.DateTimeFormat('es-VE', { day: 'numeric', month: 'long', year: 'numeric', timeZone: 'America/Caracas' }).format(new Date(`${form.data.countdown_at.length === 16 ? `${form.data.countdown_at}:00` : form.data.countdown_at}-04:00`));
        } catch {
            return '';
        }
    }, [form.data.countdown_source, form.data.countdown_at, countdown_dates]);

    const customDateLabel = useMemo(() => {
        if (!form.data.countdown_at) return 'Por definir';
        try {
            const normalized = form.data.countdown_at.length === 16 ? `${form.data.countdown_at}:00` : form.data.countdown_at;
            return new Intl.DateTimeFormat('es-VE', { day: 'numeric', month: 'long', year: 'numeric', timeZone: 'America/Caracas' }).format(new Date(`${normalized}-04:00`));
        } catch {
            return 'Por definir';
        }
    }, [form.data.countdown_at]);

    const replaceDatePlaceholders = (value: string): string => value
        .replaceAll('{{fecha_preinscripcion}}', countdown_dates?.pre_enrollment_label ?? '{{fecha_preinscripcion}}')
        .replaceAll('{{fecha_inscripcion}}', countdown_dates?.enrollment_label ?? '{{fecha_inscripcion}}')
        .replaceAll('{{fecha_personalizada}}', customDateLabel);

    const previewSlide: HeroSlide = {
        id: banner?.id ?? 'preview',
        tag: replaceDatePlaceholders(form.data.tag),
        title_start: replaceDatePlaceholders(form.data.title_start),
        title_highlight: replaceDatePlaceholders(form.data.title_highlight),
        title_end: replaceDatePlaceholders(form.data.title_end),
        description: replaceDatePlaceholders(form.data.description),
        visual: form.data.visual as HeroSlide['visual'],
        image_url: form.data.remove_image ? null : (uploadedImageUrl ?? banner?.image_url ?? null),
        countdown_at: resolvedCountdownAt,
        countdown_label: replaceDatePlaceholders(form.data.countdown_label),
        primary_label: replaceDatePlaceholders(form.data.primary_label),
        primary_url: form.data.primary_url,
        secondary_label: replaceDatePlaceholders(form.data.secondary_label),
        secondary_url: form.data.secondary_url,
    };

    const togglePresentation = (option: 'image' | 'countdown') => {
        const nextImage = option === 'image' ? !hasImage : hasImage;
        const nextCountdown = option === 'countdown' ? !hasCountdown : hasCountdown;
        // EN: Both can be disabled independently. / ES: Ambos pueden desactivarse de forma independiente.
        form.setData('visual', nextImage && nextCountdown ? 'imagen_countdown' : nextImage ? 'imagen' : nextCountdown ? 'countdown' : 'none');
    };

    const insertPlaceholder = (placeholder: string) => {
        if (focusedField === 'description') {
            const quill = quillRef.current;
            if (quill) {
                const range = quill.getSelection(true);
                const index = range?.index ?? quill.getLength();
                quill.insertText(index, placeholder, 'user');
                quill.setSelection(index + placeholder.length, 0, 'user');
                form.setData('description', quill.root.innerHTML);
                return;
            }
            form.setData('description', `${form.data.description}${placeholder}`);
            return;
        }

        const key = focusedField as keyof BannerFormData;
        const current = String(form.data[key] ?? '');
        form.setData(key as any, `${current}${placeholder}`);
    };

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        // EN: Use POST + _method=put for updates so multipart image uploads work reliably. / ES: Usa POST + _method=put en actualización para que la subida multipart de imagen funcione de forma confiable.
        if (banner !== null) {
            form.transform((data) => ({ ...data, _method: 'put' } as any));
            form.post(bannersUpdate.url(banner.id), {
                forceFormData: true,
                preserveScroll: true,
                onFinish: () => form.transform((data) => data),
            });
            return;
        }

        form.post(bannersStore.url(), { forceFormData: true, preserveScroll: true });
    };

    const hasErrors = Object.keys(form.errors).length > 0;

    const editorToolbar = (
        <div id="banner-wysiwyg-toolbar" className="ql-toolbar ql-snow rounded-t-xl border border-white/10 bg-white/10 text-white">
            <span className="ql-formats">
                <select className="ql-header" defaultValue="" aria-label="Encabezado">
                    <option value="2">Encabezado 2</option>
                    <option value="3">Encabezado 3</option>
                    <option value="">Normal</option>
                </select>
                <select className="ql-font" aria-label="Fuente" />
            </span>
            <span className="ql-formats">
                <button type="button" className="ql-bold" aria-label="Negrita" />
                <button type="button" className="ql-italic" aria-label="Cursiva" />
                <button type="button" className="ql-underline" aria-label="Subrayado" />
            </span>
            <span className="ql-formats">
                <select className="ql-color" aria-label="Color de texto" defaultValue="">
                    <option value="#F59E0B">Dorado UPEL</option>
                    <option value="#FFFFFF">Blanco</option>
                    <option value="#0B2C5F">Azul UPEL</option>
                    <option value="#1E293B">Oscuro</option>
                    <option value="">Predeterminado</option>
                </select>
            </span>
            <span className="ql-formats">
                <button type="button" className="ql-list" value="ordered" aria-label="Lista numerada" />
                <button type="button" className="ql-list" value="bullet" aria-label="Lista con viñetas" />
                <select className="ql-align" aria-label="Alineación" />
                <button type="button" className="ql-link" aria-label="Enlace" />
                <button type="button" className="ql-clean" aria-label="Limpiar formato" />
            </span>
        </div>
    );

    const onFieldFocus = (field: typeof focusedField) => () => setFocusedField(field);

    return (
        <>
            <Head title={isEditing ? 'Editar publicación' : 'Nueva publicación'} />

            <div className="space-y-6">
                <PageHeader
                    eyebrow="Contenido de la landing"
                    title={isEditing ? 'Editar publicación del banner' : 'Nueva publicación del banner'}
                    description="Diseña la diapositiva del hero como se verá en la landing. Haz clic en los textos para editarlos y usa la barra superior para formato y variables de fecha."
                    actions={
                        <Link href={bannersIndex()} className="inline-flex items-center gap-2 rounded-xl border border-border bg-white px-4 py-2.5 text-xs font-bold text-upel-navy shadow-sm transition-colors hover:bg-upel-cloud dark:bg-card dark:text-foreground">
                            <ArrowLeft className="h-3.5 w-3.5" /> Volver al listado
                        </Link>
                    }
                />

                <form onSubmit={submit} className="space-y-6">
                    <section className="overflow-hidden rounded-2xl border border-border/70 bg-white shadow-sm dark:bg-card">
                        <div className="border-b border-border px-5 py-4">
                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <p className="text-[0.68rem] font-bold tracking-[0.18em] text-upel-blue uppercase">Constructor visual del banner</p>
                                    <p className="mt-1 text-xs text-muted-foreground">Clic en los textos para editar. Variables de fecha dinámicas desde BD:</p>
                                </div>
                                <div className="flex flex-wrap gap-2">
                                    <button type="button" title="Inserta la fecha real de preinscripción configurada en el sistema" onClick={() => insertPlaceholder('{{fecha_preinscripcion}}')} className="rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1.5 text-[11px] font-semibold text-amber-800 hover:bg-amber-100">+ Fecha de preinscripción</button>
                                    <button type="button" title="Inserta la fecha real de inscripción configurada en el sistema" onClick={() => insertPlaceholder('{{fecha_inscripcion}}')} className="rounded-lg border border-blue-200 bg-blue-50 px-2.5 py-1.5 text-[11px] font-semibold text-blue-800 hover:bg-blue-100">+ Fecha de inscripción</button>
                                    <button type="button" title="Inserta la fecha personalizada elegida en la cuenta regresiva" onClick={() => insertPlaceholder('{{fecha_personalizada}}')} className="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-[11px] font-semibold text-emerald-800 hover:bg-emerald-100">+ Fecha personalizada</button>
                                </div>
                            </div>
                        </div>

                        <div className="p-4 sm:p-5">
                            {editorToolbar}
                            <div className="overflow-hidden rounded-b-2xl border border-t-0 border-[#123a63] bg-[linear-gradient(125deg,#071b30_0%,#0a2540_42%,#113a63_100%)]">
                                <div className="border-b border-white/10 px-4 py-3">
                                    <div className="flex flex-wrap items-center gap-4 text-xs font-semibold text-white/85">
                                        <label className="inline-flex items-center gap-2">
                                            <input type="checkbox" checked={hasImage} onChange={() => togglePresentation('image')} className="size-4 rounded border-white/30 bg-white/10 text-upel-gold focus:ring-upel-gold" />
                                            Imagen del banner
                                        </label>
                                        <label className="inline-flex items-center gap-2">
                                            <input type="checkbox" checked={hasCountdown} onChange={() => togglePresentation('countdown')} className="size-4 rounded border-white/30 bg-white/10 text-upel-gold focus:ring-upel-gold" />
                                            Cuenta regresiva
                                        </label>
                                        <span className="ml-auto text-[11px] text-white/50">Doble clic en botones para editar texto y URL</span>
                                    </div>
                                    <InputError message={form.errors.visual} className="mt-2 text-xs text-red-200" />
                                </div>

                                <div className={cn('grid gap-6 px-6 py-8 lg:items-center', (hasImage || hasCountdown) ? 'lg:grid-cols-[minmax(0,1.2fr)_minmax(0,0.8fr)]' : 'lg:grid-cols-1')}>
                                    <div>
                                        <div className="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1.5">
                                            <span className="h-1.5 w-1.5 rounded-full bg-upel-gold-light" />
                                            <input value={form.data.tag} onFocus={onFieldFocus('tag')} onChange={(e) => form.setData('tag', e.target.value)} className="w-[260px] max-w-full bg-transparent text-[10px] font-bold tracking-[0.18em] text-upel-gold-light uppercase outline-none placeholder:text-white/35" placeholder="ETIQUETA SUPERIOR" />
                                        </div>
                                        <InputError message={form.errors.tag} className="mt-1 text-xs text-red-200" />

                                        <div className="mt-5 space-y-2">
                                            <input value={form.data.title_start} onFocus={onFieldFocus('title_start')} onChange={(e) => form.setData('title_start', e.target.value)} className="block w-full bg-transparent font-display text-3xl font-bold leading-tight text-white outline-none placeholder:text-white/30 sm:text-4xl" placeholder="Inicio del título" />
                                            <input value={form.data.title_highlight} onFocus={onFieldFocus('title_highlight')} onChange={(e) => form.setData('title_highlight', e.target.value)} className="block w-full bg-transparent font-display text-3xl font-bold leading-tight text-upel-gold-light outline-none placeholder:text-upel-gold-light/40 sm:text-4xl" placeholder="Texto destacado en dorado" />
                                            <input value={form.data.title_end} onFocus={onFieldFocus('title_end')} onChange={(e) => form.setData('title_end', e.target.value)} className="block w-full bg-transparent font-display text-3xl font-bold leading-tight text-white outline-none placeholder:text-white/30 sm:text-4xl" placeholder="Final del título (opcional)" />
                                            <InputError message={form.errors.title_start || form.errors.title_highlight} className="text-xs text-red-200" />
                                        </div>

                                        <div className="upel-email-editor mt-5 rounded-xl border border-white/10 bg-white/5">
                                            <Editor
                                                value={form.data.description}
                                                onTextChange={(event: EditorTextChangeEvent) => form.setData('description', event.htmlValue ?? '')}
                                                onLoad={(quill) => { quillRef.current = quill; }}
                                                onFocus={onFieldFocus('description')}
                                                showHeader={false}
                                                modules={{ toolbar: { container: '#banner-wysiwyg-toolbar' } }}
                                                style={{ minHeight: '150px' }}
                                                className="w-full"
                                                placeholder="Descripción de la diapositiva..."
                                            />
                                        </div>
                                        <InputError message={form.errors.description} className="mt-2 text-xs text-red-200" />

                                        <div className="mt-6 flex flex-wrap gap-3">
                                            <div className="rounded-[13px] bg-upel-gold px-4 py-3 shadow-[0_16px_36px_-16px_rgba(201,162,39,0.9)]">
                                                <input value={form.data.primary_label} onFocus={onFieldFocus('primary_label')} onChange={(e) => form.setData('primary_label', e.target.value)} className="w-44 bg-transparent text-sm font-extrabold text-upel-navy outline-none placeholder:text-upel-navy/50" placeholder="Texto botón principal" />
                                                <input value={form.data.primary_url} onFocus={onFieldFocus('primary_url')} onChange={(e) => form.setData('primary_url', e.target.value)} className="mt-1 block w-44 bg-transparent text-[10px] font-medium text-upel-navy/70 outline-none placeholder:text-upel-navy/40" placeholder="URL (#carreras)" />
                                            </div>
                                            <div className="rounded-[13px] border border-white/25 bg-white/5 px-4 py-3">
                                                <input value={form.data.secondary_label} onFocus={onFieldFocus('secondary_label')} onChange={(e) => form.setData('secondary_label', e.target.value)} className="w-44 bg-transparent text-sm font-bold text-white outline-none placeholder:text-white/40" placeholder="Texto botón secundario" />
                                                <input value={form.data.secondary_url} onFocus={onFieldFocus('secondary_url')} onChange={(e) => form.setData('secondary_url', e.target.value)} className="mt-1 block w-44 bg-transparent text-[10px] font-medium text-white/60 outline-none placeholder:text-white/35" placeholder="URL (#nosotros)" />
                                            </div>
                                        </div>
                                        <InputError message={form.errors.primary_url || form.errors.secondary_url} className="mt-2 text-xs text-red-200" />
                                    </div>

                                    {(hasImage || hasCountdown) ? (
                                        <div className="space-y-4">
                                            {hasImage ? (
                                                <>
                                                    <button type="button" onClick={() => imageInputRef.current?.click()} className="group relative flex min-h-[220px] w-full items-center justify-center overflow-hidden rounded-2xl border border-white/15 bg-white/5 text-left">
                                                        {(uploadedImageUrl && !form.data.remove_image) || (banner?.image_url && !form.data.remove_image && !uploadedImageUrl) ? (
                                                            <img src={uploadedImageUrl ?? banner?.image_url ?? ''} alt="Imagen del banner" className="absolute inset-0 h-full w-full object-cover opacity-80 transition group-hover:opacity-100" />
                                                        ) : null}
                                                        <div className="relative z-10 rounded-xl bg-[#0a2540]/75 px-4 py-3 text-center text-white backdrop-blur-sm">
                                                            <ImagePlus className="mx-auto mb-2 size-5 text-upel-gold-light" />
                                                            <p className="text-xs font-bold">Clic para subir imagen del banner</p>
                                                            <p className="mt-1 text-[10px] text-white/70">JPG, PNG o WEBP · máx. 10 MB</p>
                                                        </div>
                                                    </button>
                                                    <input
                                                        ref={imageInputRef}
                                                        id="image"
                                                        type="file"
                                                        accept="image/jpeg,image/png,image/webp"
                                                        onChange={(event) => {
                                                            const file = event.target.files?.[0] ?? null;
                                                            if (file && file.size > 10 * 1024 * 1024) {
                                                                form.setError('image', 'La imagen no puede superar los 10 MB.');
                                                                event.target.value = '';
                                                                return;
                                                            }
                                                            if (file) form.clearErrors('image');
                                                            form.setData('image', file);
                                                            form.setData('remove_image', false);
                                                        }}
                                                        className="hidden"
                                                    />
                                                    <div className="flex flex-wrap gap-2">
                                                        {banner?.image_url && !form.data.remove_image ? <button type="button" onClick={() => { form.setData('remove_image', true); form.setData('image', null); }} className="rounded-lg border border-red-300/40 px-3 py-1.5 text-[11px] font-semibold text-red-200 hover:bg-red-500/10">Quitar imagen</button> : null}
                                                        {form.data.remove_image ? <button type="button" onClick={() => form.setData('remove_image', false)} className="rounded-lg border border-white/20 px-3 py-1.5 text-[11px] font-semibold text-white/80 hover:bg-white/10">Deshacer</button> : null}
                                                    </div>
                                                    <InputError message={form.errors.image} className="text-xs text-red-200" />
                                                </>
                                            ) : null}

                                            {hasCountdown ? (
                                                <div className="rounded-2xl border border-white/10 bg-[#0f2f52]/85 p-5">
                                                    <p className="text-[10px] font-bold tracking-[0.2em] text-upel-gold-light uppercase">Cuenta regresiva</p>
                                                    <input value={form.data.countdown_label} onFocus={onFieldFocus('countdown_label')} onChange={(e) => form.setData('countdown_label', e.target.value)} className="mt-2 w-full bg-transparent text-lg font-bold text-white outline-none placeholder:text-white/35" placeholder="Título de la cuenta regresiva" />

                                                    <div className="mt-4 flex flex-wrap gap-2">
                                                        {(countdown_source_options.length > 0 ? countdown_source_options : [
                                                            { value: 'pre_enrollment', label: 'Fecha de preinscripción' },
                                                            { value: 'enrollment', label: 'Fecha de inscripción' },
                                                            { value: 'custom', label: 'Fecha personalizada' },
                                                        ]).map((option) => (
                                                            <label key={option.value} className={cn('inline-flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-2 text-[11px] font-semibold transition', form.data.countdown_source === option.value ? 'border-upel-gold bg-upel-gold/15 text-upel-gold-light' : 'border-white/15 bg-white/5 text-white/75 hover:bg-white/10')}>
                                                                <input type="radio" name="countdown_source" value={option.value} checked={form.data.countdown_source === option.value} onChange={() => form.setData('countdown_source', option.value)} className="size-3.5" />
                                                                {option.label}
                                                            </label>
                                                        ))}
                                                    </div>

                                                    {form.data.countdown_source === 'custom' ? (
                                                        <div className="mt-4">
                                                            <label className="mb-1.5 block text-[10px] font-bold tracking-wide text-white/60 uppercase">Fecha y hora personalizada</label>
                                                            <input type="datetime-local" value={form.data.countdown_at} onChange={(e) => form.setData('countdown_at', e.target.value)} className="h-10 w-full rounded-xl border border-white/15 bg-white/10 px-3 text-xs font-semibold text-white outline-none focus:border-upel-gold" />
                                                        </div>
                                                    ) : (
                                                        <div className="mt-4 rounded-xl border border-white/10 bg-white/5 px-3 py-3 text-xs text-white/80">
                                                            <p className="font-semibold text-upel-gold-light">Usando fecha dinámica desde BD</p>
                                                            <p className="mt-1">{resolvedCountdownLabelDate || 'Sin fecha configurada en el sistema.'}</p>
                                                        </div>
                                                    )}

                                                    <div className="mt-4 grid grid-cols-4 gap-2">
                                                        {['DÍAS', 'HORAS', 'MIN', 'SEG'].map((unit) => (
                                                            <div key={unit} className="rounded-xl border border-white/10 bg-white/5 px-2 py-3 text-center">
                                                                <div className="font-display text-2xl font-bold text-white">--</div>
                                                                <div className="mt-1 text-[9px] font-bold tracking-[0.14em] text-white/55">{unit}</div>
                                                            </div>
                                                        ))}
                                                    </div>
                                                    <p className="mt-3 inline-flex items-center gap-2 text-[11px] text-white/55"><CalendarClock className="size-3.5" /> {resolvedCountdownLabelDate ? `Fecha objetivo: ${resolvedCountdownLabelDate}` : 'Selecciona una fecha para el contador.'}</p>
                                                    <InputError message={form.errors.countdown_at || form.errors.countdown_source} className="mt-2 text-xs text-red-200" />
                                                </div>
                                            ) : null}
                                        </div>
                                    ) : null}
                                </div>
                            </div>
                        </div>

                        {hasErrors ? (
                            <div className="border-t border-red-200 bg-red-50 px-5 py-3 text-xs text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-200">
                                <p className="font-semibold">Revisa los campos marcados: no se pudieron guardar los cambios.</p>
                                <ul className="mt-2 list-disc space-y-1 pl-5">
                                    {Object.values(form.errors).filter(Boolean).map((message, index) => (
                                        <li key={`${index}-${String(message)}`}>{String(message)}</li>
                                    ))}
                                </ul>
                            </div>
                        ) : null}

                        <div className="flex flex-wrap items-end justify-between gap-4 border-t border-border bg-muted/20 px-5 py-4">
                            <div className="flex flex-wrap items-end gap-4">
                                <label className="inline-flex h-10 items-center gap-2 rounded-xl border border-border bg-white px-4 text-xs font-semibold text-foreground dark:bg-card">
                                    <input type="checkbox" checked={form.data.is_active} onChange={(e) => form.setData('is_active', e.target.checked)} className="size-4 rounded border-border text-upel-navy focus:ring-upel-blue" />
                                    Publicación activa
                                </label>
                                <p className="text-[11px] text-muted-foreground">La publicación más reciente aparece primero en la landing.</p>
                            </div>
                            <div className="flex flex-wrap items-center gap-3">
                                <Link href={bannersIndex()} className="inline-flex items-center justify-center rounded-xl border border-border bg-white px-4 py-2.5 text-xs font-bold text-upel-navy transition-colors hover:bg-upel-cloud dark:bg-card dark:text-foreground dark:hover:bg-muted">Cancelar</Link>
                                <button type="submit" disabled={form.processing} className={cn('inline-flex items-center justify-center gap-2 rounded-xl bg-upel-navy px-5 py-2.5 text-xs font-bold text-white transition-colors hover:bg-upel-navy-800', form.processing && 'opacity-70')}>
                                    {form.processing ? <Loader2 className="h-3.5 w-3.5 animate-spin" /> : <Save className="h-3.5 w-3.5" />}
                                    {isEditing ? 'Guardar cambios' : 'Publicar en el banner'}
                                </button>
                            </div>
                        </div>
                    </section>

                    <section className="space-y-3">
                        <div>
                            <p className="text-[0.68rem] font-bold tracking-[0.18em] text-upel-blue uppercase">Vista previa</p>
                            <h2 className="mt-1 text-lg font-bold text-upel-navy dark:text-foreground">Aspecto en la landing</h2>
                            <p className="mt-1 text-[0.68rem] text-muted-foreground">Vista previa real con variables de fecha resueltas. Los botones no navegan.</p>
                        </div>
                        <BannerPreview slide={previewSlide} />
                    </section>
                </form>
            </div>
        </>
    );
}
