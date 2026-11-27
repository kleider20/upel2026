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
    modalities: Option[];
    icons: Option[];
    audiences: Option[];
    colors: Option[];
};

type CourseFormData = {
    name: string;
    description: string;
    modality: string;
    icon: string;
    audience: string;
    color: string;
    duration_weeks: string;
    workload_hours: string;
    price: string;
    image: File | null;
    remove_image: boolean;
    is_active: boolean;
};

const labelClass =
    'mb-1.5 block text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase';

const inputClass =
    'h-10 w-full rounded-xl border border-border bg-upel-cloud/50 px-3 text-xs font-semibold text-foreground placeholder:text-muted-foreground focus:border-upel-blue focus:bg-white focus:outline-none dark:bg-muted/40 dark:focus:bg-card';

const courseIcons: Record<string, LucideIcon> = {
    monitor: MonitorPlay,
    brain: Brain,
    checklist: ClipboardCheck,
    mic: Mic2,
    sparkles: Sparkles,
    heart: HeartPulse,
};

const colorGradients: Record<string, string> = {
    upel: 'linear-gradient(135deg, #0a2540 0%, #1e5fa8 100%)',
    verde: 'linear-gradient(135deg, #113a63 0%, #12876f 100%)',
    azul: 'linear-gradient(135deg, #1e5fa8 0%, #6da8e8 100%)',
    dorado: 'linear-gradient(135deg, #8a6c0d 0%, #c9a227 100%)',
    violeta: 'linear-gradient(135deg, #3b1e63 0%, #1e5fa8 100%)',
    rojo: 'linear-gradient(135deg, #7a1f2b 0%, #c94f5e 100%)',
};

/**
 * Formulario compartido para crear y editar cursos y talleres.
 */
export default function AdminCourseForm({
    course,
    modalities,
    icons,
    audiences,
    colors,
}: Props) {
    const isEditing = course !== null;

    const form = useForm<CourseFormData>({
        name: course?.name ?? '',
        description: course?.description ?? '',
        modality: course?.modality ?? 'online',
        icon: course?.icon ?? 'monitor',
        audience: course?.audience ?? 'publico',
        color: course?.color ?? 'upel',
        duration_weeks: course ? String(course.duration_weeks) : '4',
        workload_hours: course ? String(course.workload_hours) : '40',
        price: course?.price ?? 'Certificado',
        image: null,
        remove_image: false,
        is_active: course?.is_active ?? true,
    });

    const [imagePreview, setImagePreview] = useState<string | null>(null);

    useEffect(() => {
        const image = form.data.image;

        if (image === null) {
            setImagePreview(null);

            return;
        }

        const url = URL.createObjectURL(image);
        setImagePreview(url);

        return () => URL.revokeObjectURL(url);
    }, [form.data.image]);

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (course !== null) {
            form.put(coursesUpdate(course.id).url, { preserveScroll: true });

            return;
        }

        form.post(coursesStore().url, { preserveScroll: true });
    };

    const bannerUrl = imagePreview ?? (!form.data.remove_image ? (course?.image_url ?? null) : null);
    const PreviewIcon = courseIcons[form.data.icon] ?? MonitorPlay;

    return (
        <>
            <Head title={isEditing ? 'Editar curso' : 'Nuevo curso'} />

            <div className="space-y-6">
                <PageHeader
                    eyebrow="Oferta académica"
                    title={isEditing ? 'Editar curso o taller' : 'Nuevo curso o taller'}
                    description="La oferta se organiza del más nuevo al más antiguo y se publica según el grado de instrucción del destinatario."
                    actions={
                        <Link
                            href={coursesIndex.url()}
                            className="inline-flex items-center gap-2 rounded-xl border border-border bg-white px-4 py-2.5 text-xs font-bold text-upel-navy transition-colors hover:bg-upel-cloud dark:bg-card dark:text-foreground"
                        >
                            <ArrowLeft className="h-4 w-4" />
                            Volver al listado
                        </Link>
                    }
                />

                <form
                    onSubmit={submit}
                    className="grid gap-6 xl:grid-cols-[1fr_320px]"
                >
                    <section className="space-y-5 rounded-2xl border border-border/70 bg-white p-6 shadow-sm dark:bg-card">
                        <div>
                            <label htmlFor="name" className={labelClass}>
                                Nombre del curso o taller
                            </label>
                            <input
                                id="name"
                                type="text"
                                value={form.data.name}
                                onChange={(e) =>
                                    form.setData('name', e.target.value)
                                }
                                placeholder="Diplomado en Docencia Virtual"
                                className={inputClass}
                            />
                            <InputError message={form.errors.name} className="mt-1 text-xs" />
                        </div>

                        <div>
                            <label htmlFor="description" className={labelClass}>
                                Descripción
                            </label>
                            <textarea
                                id="description"
                                rows={3}
                                value={form.data.description}
                                onChange={(e) =>
                                    form.setData('description', e.target.value)
                                }
                                placeholder="Describe los contenidos y el enfoque del curso."
                                className="w-full rounded-xl border border-border bg-upel-cloud/50 px-3 py-2 text-xs font-semibold text-foreground placeholder:text-muted-foreground focus:border-upel-blue focus:bg-white focus:outline-none dark:bg-muted/40 dark:focus:bg-card"
                            />
                            <InputError message={form.errors.description} className="mt-1 text-xs" />
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label htmlFor="modality" className={labelClass}>
                                    Modalidad
                                </label>
                                <select
                                    id="modality"
                                    value={form.data.modality}
                                    onChange={(e) =>
                                        form.setData('modality', e.target.value)
                                    }
                                    className={inputClass}
                                >
                                    {modalities.map((option) => (
                                        <option key={option.value} value={option.value}>
                                            {option.label}
                                        </option>
                                    ))}
                                </select>
                                <InputError message={form.errors.modality} className="mt-1 text-xs" />
                            </div>

                            <div>
                                <label htmlFor="audience" className={labelClass}>
                                    Dirigido a
                                </label>
                                <select
                                    id="audience"
                                    value={form.data.audience}
                                    onChange={(e) =>
                                        form.setData('audience', e.target.value)
                                    }
                                    className={inputClass}
                                >
                                    {audiences.map((option) => (
                                        <option key={option.value} value={option.value}>
                                            {option.label}
                                        </option>
                                    ))}
                                </select>
                                <InputError message={form.errors.audience} className="mt-1 text-xs" />
                            </div>

                            <div>
                                <label htmlFor="icon" className={labelClass}>
                                    Icono de la tarjeta
                                </label>
                                <select
                                    id="icon"
                                    value={form.data.icon}
                                    onChange={(e) =>
                                        form.setData('icon', e.target.value)
                                    }
                                    className={inputClass}
                                >
                                    {icons.map((option) => (
                                        <option key={option.value} value={option.value}>
                                            {option.label}
                                        </option>
                                    ))}
                                </select>
                                <InputError message={form.errors.icon} className="mt-1 text-xs" />
                            </div>

                            <div>
                                <label htmlFor="color" className={labelClass}>
                                    Color del banner
                                </label>
                                <select
                                    id="color"
                                    value={form.data.color}
                                    onChange={(e) =>
                                        form.setData('color', e.target.value)
                                    }
                                    className={inputClass}
                                >
                                    {colors.map((option) => (
                                        <option key={option.value} value={option.value}>
                                            {option.label}
                                        </option>
                                    ))}
                                </select>
                                <InputError message={form.errors.color} className="mt-1 text-xs" />
                            </div>

                            <div>
                                <label htmlFor="duration_weeks" className={labelClass}>
                                    Duración (semanas)
                                </label>
                                <input
                                    id="duration_weeks"
                                    type="number"
                                    min={1}
                                    value={form.data.duration_weeks}
                                    onChange={(e) =>
                                        form.setData('duration_weeks', e.target.value)
                                    }
                                    className={inputClass}
                                />
                                <InputError message={form.errors.duration_weeks} className="mt-1 text-xs" />
                            </div>

                            <div>
                                <label htmlFor="workload_hours" className={labelClass}>
                                    Carga (horas)
                                </label>
                                <input
                                    id="workload_hours"
                                    type="number"
                                    min={1}
                                    value={form.data.workload_hours}
                                    onChange={(e) =>
                                        form.setData('workload_hours', e.target.value)
                                    }
                                    className={inputClass}
                                />
                                <InputError message={form.errors.workload_hours} className="mt-1 text-xs" />
                            </div>

                            <div>
                                <label htmlFor="price" className={labelClass}>
                                    Inversión
                                </label>
                                <input
                                    id="price"
                                    type="text"
                                    value={form.data.price}
                                    onChange={(e) =>
                                        form.setData('price', e.target.value)
                                    }
                                    placeholder="Certificado o Bs. 2.400"
                                    className={inputClass}
                                />
                                <InputError message={form.errors.price} className="mt-1 text-xs" />
                            </div>
                        </div>

                        <div>
                            <label className={labelClass}>
                                Imagen del banner (opcional)
                            </label>
                            <div className="flex flex-wrap items-center gap-2">
                                <label className="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-border px-4 py-2.5 text-xs font-bold text-upel-navy hover:bg-upel-cloud dark:text-foreground">
                                    <ImageUp className="h-3.5 w-3.5" />
                                    Elegir imagen
                                    <input
                                        type="file"
                                        accept="image/jpeg,image/png,image/webp"
                                        className="sr-only"
                                        onChange={(e) => {
                                            form.setData('image', e.target.files?.[0] ?? null);
                                            form.setData('remove_image', false);
                                        }}
                                    />
                                </label>
                                {bannerUrl && (
                                    <button
                                        type="button"
                                        onClick={() => {
                                            form.setData('image', null);
                                            form.setData('remove_image', true);
                                        }}
                                        className="inline-flex items-center gap-2 rounded-xl border border-border px-4 py-2.5 text-xs font-bold text-red-700 hover:bg-red-50 dark:text-red-400"
                                    >
                                        <Trash2 className="h-3.5 w-3.5" />
                                        Quitar imagen
                                    </button>
                                )}
                            </div>
                            <p className="mt-2 text-[0.68rem] text-muted-foreground">
                                {form.data.image?.name ??
                                    'Si no hay imagen se usa el color seleccionado.'}
                            </p>
                            <InputError message={form.errors.image} className="mt-1 text-xs" />
                        </div>

                        <label className="flex cursor-pointer items-center gap-2 text-xs font-semibold text-muted-foreground">
                            <input
                                type="checkbox"
                                checked={form.data.is_active}
                                onChange={(e) =>
                                    form.setData('is_active', e.target.checked)
                                }
                                className="h-4 w-4 rounded border-border accent-upel-navy"
                            />
                            Publicar la oferta
                        </label>
                    </section>

                    <aside className="space-y-4">
                        <div className="rounded-2xl border border-border/70 bg-white p-5 shadow-sm dark:bg-card">
                            <p className="text-[0.65rem] font-bold tracking-[0.14em] text-muted-foreground uppercase">
                                Vista previa de la tarjeta
                            </p>
                            <article className="mt-4 overflow-hidden rounded-[18px] border border-upel-mist bg-white">
                                <div
                                    className="relative flex h-24 items-center justify-between overflow-hidden px-5 py-3"
                                    style={{
                                        backgroundImage: bannerUrl
                                            ? `linear-gradient(180deg, rgba(10,37,64,0.25), rgba(10,37,64,0.65)), url(${bannerUrl})`
                                            : colorGradients[form.data.color] ?? colorGradients.upel,
                                        backgroundSize: 'cover',
                                        backgroundPosition: 'center',
                                    }}
                                >
                                    <span className="rounded-full bg-white/18 px-3 py-1 text-[0.6rem] font-extrabold text-white uppercase">
                                        {modalities.find((m) => m.value === form.data.modality)?.label}
                                    </span>
                                    <span className="font-display text-3xl font-bold text-white/25">01</span>
                                    <span className="absolute right-4 bottom-3 flex size-9 items-center justify-center rounded-xl bg-white/15 text-white ring-1 ring-white/25 backdrop-blur-sm">
                                        <PreviewIcon
                                            className="size-4"
                                            aria-hidden="true"
                                        />
                                    </span>
                                </div>
                                <div className="p-5">
                                    <h3 className="font-display text-base font-bold text-upel-navy">
                                        {form.data.name || 'Nombre del curso'}
                                    </h3>
                                    <p className="mt-1 text-[0.72rem] text-upel-slate">
                                        {form.data.description || 'Descripción del curso.'}
                                    </p>
                                    <p className="mt-2 text-[0.65rem] font-bold text-upel-blue">
                                        {audiences.find((a) => a.value === form.data.audience)?.label}
                                    </p>
                                    <div className="mt-4 grid grid-cols-3 gap-2 border-t border-upel-mist pt-3 text-[0.65rem] font-bold text-upel-navy">
                                        <span>{form.data.duration_weeks} semanas</span>
                                        <span>{form.data.workload_hours} h</span>
                                        <span>{form.data.price}</span>
                                    </div>
                                </div>
                            </article>
                        </div>

                        <button
                            type="submit"
                            disabled={form.processing}
                            className="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-upel-navy px-4 py-3 text-xs font-bold text-white transition-colors hover:bg-upel-navy/90 disabled:opacity-60"
                        >
                            {form.processing ? (
                                <Loader2 className="size-3.5 animate-spin" />
                            ) : (
                                <Save className="size-3.5" />
                            )}
                            {isEditing ? 'Guardar cambios' : 'Crear curso'}
                        </button>
                    </aside>
                </form>
            </div>
        </>
    );
}
