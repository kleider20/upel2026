import { useEffect, useState, type FormEvent } from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    Brain,
    ClipboardCheck,
    HeartPulse,
    ImageUp,
    Loader2,
    Mic2,
    MonitorPlay,
    Save,
    Sparkles,
    Trash2,
    type LucideIcon,
} from 'lucide-react';
import InputError from '@/components/input-error';
import { PageHeader } from '@/components/portal/page-header';
import {
    index as coursesIndex,
    store as coursesStore,
    update as coursesUpdate,
} from '@/routes/admin/courses';

type CourseRecord = {
    id: number;
    name: string;
    category: string;
    vicerrectorado: string;
    description: string;
    modality: string;
    duration_weeks: number;
    workload_hours: number;
    price: string;
    icon: string;
    audience: string;
    color: string;
    image_url: string | null;
    is_active: boolean;
};

type Option = { value: string; label: string };

type Props = {
    course: CourseRecord | null;
    categories: Option[];
    vicerrectorados: Option[];
    modalities: Option[];
    icons: Option[];
    audiences: Option[];
    colors: Option[];
};

type CourseFormData = {
    name: string;
    category: string;
    vicerrectorado: string;
    description: string;
    modality: string;
    icon: string;
    audience: string;
    color: string;
    duration_weeks: number | string;
    workload_hours: number | string;
    price: string;
    is_active: boolean;
    image: File | null;
    remove_image: boolean;
};

const iconComponents: Record<string, LucideIcon> = {
    monitor: MonitorPlay,
    brain: Brain,
    checklist: ClipboardCheck,
    mic: Mic2,
    sparkles: Sparkles,
    heart: HeartPulse,
};

const gradients: Record<string, string> = {
    upel: 'linear-gradient(135deg, #0a2540 0%, #1e5fa8 100%)',
    verde: 'linear-gradient(135deg, #113a63 0%, #12876f 100%)',
    azul: 'linear-gradient(135deg, #1e5fa8 0%, #6da8e8 100%)',
    dorado: 'linear-gradient(135deg, #8a6c0d 0%, #c9a227 100%)',
    violeta: 'linear-gradient(135deg, #3b1e63 0%, #1e5fa8 100%)',
    rojo: 'linear-gradient(135deg, #7a1f2b 0%, #c94f5e 100%)',
};

/**
 * EN: Admin create/edit form for continuing-education offers.
 * ES: Formulario administrativo para crear/editar ofertas de formación continua.
 */
export default function AdminCoursesForm({
    course,
    categories,
    vicerrectorados,
    modalities,
    icons,
    audiences,
    colors,
}: Props) {
    const isEditing = course !== null;
    const [previewUrl, setPreviewUrl] = useState<string | null>(course?.image_url ?? null);

    const form = useForm<CourseFormData>({
        name: course?.name ?? '',
        category: course?.category ?? categories[0]?.value ?? 'curso',
        vicerrectorado: course?.vicerrectorado ?? vicerrectorados[0]?.value ?? 'extension',
        description: course?.description ?? '',
        modality: course?.modality ?? modalities[0]?.value ?? 'online',
        icon: course?.icon ?? icons[0]?.value ?? 'monitor',
        audience: course?.audience ?? audiences[0]?.value ?? 'publico',
        color: course?.color ?? colors[0]?.value ?? 'upel',
        duration_weeks: course?.duration_weeks ?? 4,
        workload_hours: course?.workload_hours ?? 32,
        price: course?.price ?? 'Certificado',
        is_active: course?.is_active ?? true,
        image: null,
        remove_image: false,
    });

    useEffect(() => {
        return () => {
            if (previewUrl && previewUrl.startsWith('blob:')) {
                URL.revokeObjectURL(previewUrl);
            }
        };
    }, [previewUrl]);

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (isEditing) {
            form.transform((data) => ({ ...data, _method: 'put' }));
            form.post(coursesUpdate(course.id).url, {
                forceFormData: true,
                onFinish: () => form.transform((data) => data),
            });
            return;
        }

        form.post(coursesStore().url, { forceFormData: true });
    };

    const Icon = iconComponents[form.data.icon] ?? MonitorPlay;
    const categoryLabel = categories.find((o) => o.value === form.data.category)?.label ?? 'Curso';
    const vicerLabel = vicerrectorados.find((o) => o.value === form.data.vicerrectorado)?.label ?? 'Extensión';
    const audienceLabel = audiences.find((o) => o.value === form.data.audience)?.label ?? 'Todo público';
    const modalityLabel = modalities.find((o) => o.value === form.data.modality)?.label ?? 'Online';

    return (
        <div className="mx-auto flex w-full max-w-7xl flex-col gap-6">
            <Head title={isEditing ? 'Editar curso' : 'Nuevo curso'} />

            <Link
                href={coursesIndex().url}
                className="inline-flex w-fit items-center gap-2 text-sm font-medium text-slate-500 transition hover:text-upel-blue"
            >
                <ArrowLeft className="size-4" />
                Volver a cursos y talleres
            </Link>

            <PageHeader
                eyebrow="Formación continua"
                title={isEditing ? 'Editar oferta' : 'Nueva oferta'}
                description="Completa la información que verá el público en la landing. Puedes usar una imagen propia o un color de fondo."
            />

            <div className="grid gap-6 xl:grid-cols-[minmax(0,1.2fr)_minmax(0,0.8fr)]">
                <form onSubmit={submit} className="rounded-[1.75rem] border border-slate-200/80 bg-white p-6 shadow-sm">
                    <div className="grid gap-5 md:grid-cols-2">
                        <Field label="Nombre" error={form.errors.name} className="md:col-span-2">
                            <input value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} className={inputClass()} placeholder="Ej. Diplomado en Docencia Virtual" />
                        </Field>

                        <Field label="Categoría" error={form.errors.category}>
                            <select value={form.data.category} onChange={(e) => form.setData('category', e.target.value)} className={inputClass()}>
                                {categories.map((o) => <option key={o.value} value={o.value}>{o.label}</option>)}
                            </select>
                        </Field>

                        <Field label="Vicerrectorado" error={form.errors.vicerrectorado}>
                            <select value={form.data.vicerrectorado} onChange={(e) => form.setData('vicerrectorado', e.target.value)} className={inputClass()}>
                                {vicerrectorados.map((o) => <option key={o.value} value={o.value}>{o.label}</option>)}
                            </select>
                        </Field>

                        <Field label="Público objetivo" error={form.errors.audience}>
                            <select value={form.data.audience} onChange={(e) => form.setData('audience', e.target.value)} className={inputClass()}>
                                {audiences.map((o) => <option key={o.value} value={o.value}>{o.label}</option>)}
                            </select>
                        </Field>

                        <Field label="Modalidad" error={form.errors.modality}>
                            <select value={form.data.modality} onChange={(e) => form.setData('modality', e.target.value)} className={inputClass()}>
                                {modalities.map((o) => <option key={o.value} value={o.value}>{o.label}</option>)}
                            </select>
                        </Field>

                        <Field label="Duración (semanas)" error={form.errors.duration_weeks}>
                            <input type="number" min={1} max={104} value={form.data.duration_weeks} onChange={(e) => form.setData('duration_weeks', e.target.value)} className={inputClass()} />
                        </Field>

                        <Field label="Carga horaria (horas)" error={form.errors.workload_hours}>
                            <input type="number" min={1} max={2000} value={form.data.workload_hours} onChange={(e) => form.setData('workload_hours', e.target.value)} className={inputClass()} />
                        </Field>

                        <Field label="Costo / Inversión" error={form.errors.price}>
                            <input value={form.data.price} onChange={(e) => form.setData('price', e.target.value)} className={inputClass()} placeholder="Certificado o Bs. 1.200" />
                        </Field>

                        <Field label="Icono" error={form.errors.icon}>
                            <select value={form.data.icon} onChange={(e) => form.setData('icon', e.target.value)} className={inputClass()}>
                                {icons.map((o) => <option key={o.value} value={o.value}>{o.label}</option>)}
                            </select>
                        </Field>

                        <Field label="Color del banner" error={form.errors.color}>
                            <select value={form.data.color} onChange={(e) => form.setData('color', e.target.value)} className={inputClass()}>
                                {colors.map((o) => <option key={o.value} value={o.value}>{o.label}</option>)}
                            </select>
                        </Field>

                        <Field label="Estado" error={form.errors.is_active}>
                            <label className="flex h-11 items-center gap-3 rounded-xl border border-slate-200 px-4 text-sm text-slate-700">
                                <input type="checkbox" checked={form.data.is_active} onChange={(e) => form.setData('is_active', e.target.checked)} className="size-4 rounded border-slate-300 text-upel-blue focus:ring-upel-blue/30" />
                                Mostrar en la landing
                            </label>
                        </Field>

                        <Field label="Descripción" error={form.errors.description} className="md:col-span-2">
                            <textarea value={form.data.description} onChange={(e) => form.setData('description', e.target.value)} rows={4} className={inputClass('min-h-[110px] py-3')} placeholder="Describe brevemente la oferta..." />
                        </Field>

                        <Field label="Imagen del banner (opcional)" error={form.errors.image} className="md:col-span-2">
                            <div className="flex flex-wrap items-center gap-3">
                                <label className="inline-flex cursor-pointer items-center gap-2 rounded-full border border-slate-200 px-4 py-2 text-sm font-medium text-slate-700 transition hover:border-upel-blue/30 hover:text-upel-blue">
                                    <ImageUp className="size-4" />
                                    Seleccionar imagen
                                    <input
                                        type="file"
                                        accept="image/png,image/jpeg,image/webp"
                                        className="hidden"
                                        onChange={(e) => {
                                            const file = e.target.files?.[0] ?? null;
                                            form.setData('image', file);
                                            form.setData('remove_image', false);
                                            if (file) {
                                                if (previewUrl?.startsWith('blob:')) URL.revokeObjectURL(previewUrl);
                                                setPreviewUrl(URL.createObjectURL(file));
                                            }
                                        }}
                                    />
                                </label>
                                {(previewUrl || course?.image_url) && (
                                    <button
                                        type="button"
                                        onClick={() => {
                                            if (previewUrl?.startsWith('blob:')) URL.revokeObjectURL(previewUrl);
                                            setPreviewUrl(null);
                                            form.setData('image', null);
                                            form.setData('remove_image', true);
                                        }}
                                        className="inline-flex items-center gap-2 rounded-full border border-red-200 px-4 py-2 text-sm font-medium text-red-700 transition hover:bg-red-50"
                                    >
                                        <Trash2 className="size-4" />
                                        Quitar imagen
                                    </button>
                                )}
                                <span className="text-xs text-slate-500">JPG, PNG o WEBP. Máx. 2 MB.</span>
                            </div>
                        </Field>
                    </div>

                    <div className="mt-6 flex items-center justify-end gap-3 border-t border-slate-100 pt-5">
                        <Link href={coursesIndex().url} className="rounded-full px-4 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-slate-100">
                            Cancelar
                        </Link>
                        <button type="submit" disabled={form.processing} className="inline-flex items-center gap-2 rounded-full bg-upel-blue px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-upel-blue-dark disabled:opacity-70">
                            {form.processing ? <Loader2 className="size-4 animate-spin" /> : <Save className="size-4" />}
                            {isEditing ? 'Guardar cambios' : 'Crear oferta'}
                        </button>
                    </div>
                </form>

                <div className="rounded-[1.75rem] border border-slate-200/80 bg-slate-50/70 p-6 shadow-sm">
                    <p className="text-xs font-semibold tracking-[0.18em] text-upel-gold uppercase">Vista previa</p>
                    <h2 className="mt-2 font-display text-xl font-bold text-upel-navy dark:text-foreground">Así se verá en la landing</h2>

                    <article className="mt-6 overflow-hidden rounded-[1.75rem] border border-slate-200/80 bg-white shadow-[0_10px_40px_-24px_rgba(10,37,64,0.35)]">
                        <div
                            className="relative flex min-h-[170px] items-end overflow-hidden p-6"
                            style={{
                                backgroundImage: previewUrl
                                    ? `linear-gradient(180deg, rgba(10,37,64,0.08), rgba(10,37,64,0.72)), url(${previewUrl})`
                                    : (gradients[form.data.color] ?? gradients.upel),
                                backgroundPosition: 'center',
                                backgroundSize: 'cover',
                            }}
                        >
                            <div className="relative flex w-full items-end justify-between gap-4">
                                <div className="flex size-14 items-center justify-center rounded-2xl bg-white/15 text-white ring-1 ring-white/25 backdrop-blur-sm">
                                    <Icon className="size-7" />
                                </div>
                                <div className="flex flex-wrap justify-end gap-2">
                                    <span className="rounded-full bg-white/15 px-3 py-1 text-[11px] font-semibold tracking-[0.12em] text-white uppercase ring-1 ring-white/20 backdrop-blur-sm">
                                        {categoryLabel}
                                    </span>
                                    <span className="rounded-full bg-white/15 px-3 py-1 text-[11px] font-semibold tracking-[0.12em] text-white uppercase ring-1 ring-white/20 backdrop-blur-sm">
                                        {modalityLabel}
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div className="p-6">
                            <div className="mb-3 flex flex-wrap gap-2">
                                <span className="inline-flex rounded-full bg-upel-blue/8 px-2.5 py-1 text-[11px] font-semibold text-upel-blue">{audienceLabel}</span>
                                <span className="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-medium text-slate-600">{vicerLabel}</span>
                            </div>
                            <p className="text-xs font-semibold tracking-[0.18em] text-upel-gold uppercase">Formación UPEL</p>
                            <h3 className="mt-2 font-display text-2xl font-bold text-upel-navy dark:text-foreground">{form.data.name || 'Nombre de la oferta'}</h3>
                            <p className="mt-3 text-sm leading-7 text-slate-600">{form.data.description || 'La descripción aparecerá aquí para orientar a los interesados.'}</p>
                            <div className="mt-5 flex flex-wrap gap-x-5 gap-y-2 border-t border-slate-100 pt-5 text-sm text-slate-500">
                                <span>{form.data.duration_weeks || 0} semanas</span>
                                <span>{form.data.workload_hours || 0} horas académicas</span>
                            </div>
                            <div className="mt-5 flex items-center justify-between gap-4">
                                <span className="text-xs font-semibold tracking-[0.16em] text-slate-400 uppercase">Costo / Inversión</span>
                                <span className="rounded-full bg-upel-cream px-3 py-1 text-xs font-semibold text-upel-blue ring-1 ring-upel-gold/25">{form.data.price || 'Certificado'}</span>
                            </div>
                        </div>
                    </article>
                </div>
            </div>
        </div>
    );
}

function Field({ label, error, className, children }: { label: string; error?: string; className?: string; children: React.ReactNode }) {
    return (
        <label className={className}>
            <span className="mb-2 block text-sm font-medium text-slate-700">{label}</span>
            {children}
            <InputError message={error} className="mt-2" />
        </label>
    );
}

function inputClass(extra = ''): string {
    return `w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-900 outline-none transition focus:border-upel-blue/40 focus:ring-4 focus:ring-upel-blue/10 ${extra}`.trim();
}
