import { useEffect, useRef, useState, type FormEvent } from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    CalendarClock,
    Globe2,
    ImagePlus,
    Loader2,
    Lock,
    Save,
    Star,
    Trash2,
} from 'lucide-react';
import { NewsPreview } from '@/components/admin/news-preview';
import type { NewsItem } from '@/data/news';
import InputError from '@/components/input-error';
import { PageHeader } from '@/components/portal/page-header';
import { cn } from '@/lib/utils';
import { index as newsIndex } from '@/routes/admin/news';
import { store as newsStore, update as newsUpdate } from '@/routes/admin/news';

type NewsRecord = {
    id: number;
    category: string;
    date: string;
    title: string;
    slug: string;
    excerpt: string;
    body: string | null;
    icon: string;
    link_url: string | null;
    sort_order: number;
    is_active: boolean;
    visibility: string;
};

type NewsFormData = {
    category: string;
    date: string;
    title: string;
    excerpt: string;
    body: string;
    icon: string;
    link_url: string;
    sort_order: string;
    is_active: boolean;
    visibility: string;
    images: File[];
    new_images: File[];
    deleted_images: number[];
    cover_selection: string;
};

type GalleryImage = {
    id: number;
    url: string;
    name: string;
    is_cover: boolean;
    sort_order: number;
};

type GalleryLimits = {
    max_images: number;
    max_file_size_kb: number;
    allowed_mimes: string[];
};

type Option = {
    value: string;
    label: string;
};

type VisibilityOption = {
    value: string;
    label: string;
    description: string;
};

type Props = {
    post: NewsRecord | null;
    icon_options: Option[];
    visibility_options: VisibilityOption[];
    category_options: string[];
    images: GalleryImage[];
    gallery_limits: GalleryLimits;
};

const labelClass =
    'mb-1.5 block text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase';

const inputClass =
    'h-10 w-full rounded-xl border border-border bg-upel-cloud/50 px-3 text-xs font-semibold text-foreground placeholder:text-muted-foreground focus:border-upel-blue focus:bg-white focus:outline-none dark:bg-muted/40 dark:focus:bg-card';

/**
 * Fecha local en formato YYYY-MM-DD, sin desfase por zona horaria.
 */
function todayIso(): string {
    const now = new Date();
    const offset = now.getTimezoneOffset() * 60_000;

    return new Date(now.getTime() - offset).toISOString().slice(0, 10);
}

const dateFormatter = new Intl.DateTimeFormat('es-VE', {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
});

function formatDate(value: string): string {
    return dateFormatter.format(new Date(`${value}T12:00:00`));
}

/**
 * Normaliza texto para comparar categorías sin distinguir mayúsculas ni acentos.
 */
function normalizeSearch(value: string): string {
    return value
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .trim()
        .toLowerCase();
}

/**
 * Formulario compartido para crear y editar noticias de la landing.
 */
export default function AdminNewsForm({
    post,
    icon_options,
    visibility_options,
    category_options,
    images,
    gallery_limits,
}: Props) {
    const isEditing = post !== null;
    const today = todayIso();
    const [categoryOpen, setCategoryOpen] = useState(false);
    const [imageError, setImageError] = useState('');
    const [newImages, setNewImages] = useState<{ file: File; url: string }[]>(
        [],
    );
    const objectUrls = useRef<string[]>([]);

    useEffect(() => {
        const urls = objectUrls.current;

        return () => {
            urls.forEach((url) => URL.revokeObjectURL(url));
        };
    }, []);

    const initialCover =
        images.find((image) => image.is_cover)?.id ?? images[0]?.id;

    const form = useForm<NewsFormData>({
        category: post?.category ?? '',
        date: post?.date ?? today,
        title: post?.title ?? '',
        excerpt: post?.excerpt ?? '',
        body: post?.body ?? '',
        icon: post?.icon ?? 'laptop',
        link_url: post?.link_url ?? '',
        sort_order: post ? String(post.sort_order) : '0',
        is_active: post?.is_active ?? true,
        visibility: post?.visibility ?? 'public',
        images: [],
        new_images: [],
        deleted_images: [],
        cover_selection:
            initialCover !== undefined ? `existing:${initialCover}` : '',
    });

    const isScheduled = form.data.date !== '' && form.data.date > today;

    const categoryQuery = normalizeSearch(form.data.category);
    const categorySuggestions =
        categoryQuery === ''
            ? []
            : category_options
                  .filter((option) =>
                      normalizeSearch(option).includes(categoryQuery),
                  )
                  .filter((option) => normalizeSearch(option) !== categoryQuery)
                  .slice(0, 6);
    const showCategorySuggestions =
        categoryOpen && categorySuggestions.length > 0;

    const keptImages = images.filter(
        (image) => !form.data.deleted_images.includes(image.id),
    );
    const imageField = isEditing ? 'new_images' : 'images';

    const resolveCover = (
        kept: GalleryImage[],
        nextNew: { file: File; url: string }[],
        current: string,
    ): string => {
        if (current.startsWith('existing:')) {
            const id = Number(current.slice('existing:'.length));

            if (kept.some((image) => image.id === id)) {
                return current;
            }
        } else if (current.startsWith('new:')) {
            const index = Number(current.slice('new:'.length));

            if (index >= 0 && index < nextNew.length) {
                return current;
            }
        }

        const preferred = kept.find((image) => image.is_cover) ?? kept[0];

        if (preferred) {
            return `existing:${preferred.id}`;
        }

        return nextNew.length > 0 ? 'new:0' : '';
    };

    const syncGalleryForm = (
        nextNew: { file: File; url: string }[],
        deletedImages: number[],
    ) => {
        const kept = images.filter(
            (image) => !deletedImages.includes(image.id),
        );

        form.setData(
            imageField,
            nextNew.map((item) => item.file),
        );
        form.setData('deleted_images', deletedImages);
        form.setData(
            'cover_selection',
            resolveCover(kept, nextNew, form.data.cover_selection),
        );
    };

    const addImages = (files: FileList | null) => {
        if (files === null || files.length === 0) {
            return;
        }

        const incoming = Array.from(files);

        if (
            incoming.some(
                (file) => !gallery_limits.allowed_mimes.includes(file.type),
            )
        ) {
            setImageError('Solo se permiten imágenes JPG, PNG o WEBP.');

            return;
        }

        if (
            incoming.some(
                (file) => file.size > gallery_limits.max_file_size_kb * 1024,
            )
        ) {
            setImageError('Cada imagen puede pesar como máximo 10 MB.');

            return;
        }

        if (
            keptImages.length + newImages.length + incoming.length >
            gallery_limits.max_images
        ) {
            setImageError(
                `Una noticia puede tener como máximo ${gallery_limits.max_images} imágenes.`,
            );

            return;
        }

        const added = incoming.map((file) => {
            const url = URL.createObjectURL(file);
            objectUrls.current.push(url);

            return { file, url };
        });
        const nextNew = [...newImages, ...added];

        setNewImages(nextNew);
        syncGalleryForm(nextNew, form.data.deleted_images);
        setImageError('');
    };

    const removeNewImage = (index: number) => {
        const removed = newImages[index];

        if (removed) {
            URL.revokeObjectURL(removed.url);
            objectUrls.current = objectUrls.current.filter(
                (url) => url !== removed.url,
            );
        }

        const nextNew = newImages.filter((_, item) => item !== index);

        setNewImages(nextNew);
        syncGalleryForm(nextNew, form.data.deleted_images);
    };

    const toggleExistingImage = (id: number) => {
        const deleted = form.data.deleted_images.includes(id)
            ? form.data.deleted_images.filter((item) => item !== id)
            : [...form.data.deleted_images, id];

        syncGalleryForm(newImages, deleted);
    };

    const coverUrl = (() => {
        const selection = form.data.cover_selection;

        if (selection.startsWith('new:')) {
            return (
                newImages[Number(selection.slice('new:'.length))]?.url ?? null
            );
        }

        if (selection.startsWith('existing:')) {
            return (
                keptImages.find(
                    (image) =>
                        image.id ===
                        Number(selection.slice('existing:'.length)),
                )?.url ?? null
            );
        }

        return (
            keptImages.find((image) => image.is_cover)?.url ??
            keptImages[0]?.url ??
            newImages[0]?.url ??
            null
        );
    })();

    const previewItem: NewsItem = {
        id: post?.id ?? 0,
        category: form.data.category,
        date: form.data.date,
        title: form.data.title,
        excerpt: form.data.excerpt,
        body: form.data.body,
        icon: form.data.icon as NewsItem['icon'],
        slug: post?.slug,
        show_url: post?.slug ? `/noticias/${post.slug}` : undefined,
        link_url: form.data.link_url,
        visibility: form.data.visibility as NewsItem['visibility'],
        cover_url: coverUrl,
    };

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (imageError !== '') {
            return;
        }

        if (post !== null) {
            form.put(newsUpdate.url(post.id), { preserveScroll: true });

            return;
        }

        form.post(newsStore.url());
    };

    return (
        <>
            <Head title={isEditing ? 'Editar noticia' : 'Nueva noticia'} />

            <div className="space-y-6">
                <PageHeader
                    eyebrow="Publicaciones"
                    title={isEditing ? 'Editar noticia' : 'Nueva noticia'}
                    description={
                        isEditing
                            ? 'Actualiza el contenido y la visibilidad de esta noticia.'
                            : 'Publica una noticia en la sección “Noticias y novedades” de la landing.'
                    }
                    actions={
                        <Link
                            href={newsIndex()}
                            className="inline-flex items-center gap-2 rounded-xl border border-border bg-white px-4 py-2.5 text-xs font-bold text-upel-navy shadow-sm transition-colors hover:bg-upel-cloud dark:bg-card dark:text-foreground"
                        >
                            <ArrowLeft className="h-3.5 w-3.5" />
                            Volver al listado
                        </Link>
                    }
                />

                <form onSubmit={submit}>
                    <div className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_420px]">
                        <div className="min-w-0 space-y-6">
                            <section className="rounded-2xl border border-border/70 bg-white p-6 shadow-sm dark:bg-card">
                                <h2 className="text-sm font-extrabold text-upel-navy dark:text-foreground">
                                    Contenido de la noticia
                                </h2>
                                <p className="mt-1 text-xs text-muted-foreground">
                                    Estos datos aparecen en la tarjeta de la
                                    sección “Actualidad UPEL”.
                                </p>

                                <div className="mt-5 grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label
                                            htmlFor="category"
                                            className={labelClass}
                                        >
                                            Categoría
                                        </label>
                                        <div className="relative">
                                            <input
                                                id="category"
                                                type="text"
                                                value={form.data.category}
                                                onChange={(event) => {
                                                    form.setData(
                                                        'category',
                                                        event.target.value,
                                                    );
                                                    setCategoryOpen(true);
                                                }}
                                                onFocus={() =>
                                                    setCategoryOpen(true)
                                                }
                                                onBlur={() =>
                                                    setCategoryOpen(false)
                                                }
                                                onKeyDown={(event) => {
                                                    if (
                                                        event.key === 'Escape'
                                                    ) {
                                                        setCategoryOpen(false);
                                                    }
                                                }}
                                                autoComplete="off"
                                                role="combobox"
                                                aria-autocomplete="list"
                                                aria-expanded={
                                                    showCategorySuggestions
                                                }
                                                aria-controls="category-suggestions"
                                                aria-invalid={Boolean(
                                                    form.errors.category,
                                                )}
                                                className={inputClass}
                                                placeholder="Académico"
                                            />
                                            {showCategorySuggestions ? (
                                                <div
                                                    id="category-suggestions"
                                                    role="listbox"
                                                    aria-label="Categorías existentes"
                                                    className="absolute z-20 mt-1 max-h-56 w-full overflow-y-auto rounded-xl border border-border bg-white py-1 shadow-lg dark:bg-card"
                                                >
                                                    {categorySuggestions.map(
                                                        (category) => (
                                                            <button
                                                                key={category}
                                                                type="button"
                                                                role="option"
                                                                aria-selected={
                                                                    form.data
                                                                        .category ===
                                                                    category
                                                                }
                                                                onMouseDown={(
                                                                    event,
                                                                ) =>
                                                                    event.preventDefault()
                                                                }
                                                                onClick={() => {
                                                                    form.setData(
                                                                        'category',
                                                                        category,
                                                                    );
                                                                    setCategoryOpen(
                                                                        false,
                                                                    );
                                                                }}
                                                                className="block w-full px-3 py-2 text-left text-xs font-semibold text-upel-navy transition-colors hover:bg-upel-cloud dark:text-foreground dark:hover:bg-muted"
                                                            >
                                                                {category}
                                                            </button>
                                                        ),
                                                    )}
                                                </div>
                                            ) : null}
                                        </div>
                                        <p className="mt-1 text-[0.65rem] text-muted-foreground">
                                            Escribe para ver las categorías ya
                                            usadas y elige una.
                                        </p>
                                        <InputError
                                            message={form.errors.category}
                                            className="mt-1 text-xs"
                                        />
                                    </div>

                                    <div>
                                        <label
                                            htmlFor="date"
                                            className={labelClass}
                                        >
                                            Fecha de publicación
                                        </label>
                                        <input
                                            id="date"
                                            type="date"
                                            value={form.data.date}
                                            onChange={(event) =>
                                                form.setData(
                                                    'date',
                                                    event.target.value,
                                                )
                                            }
                                            aria-invalid={Boolean(
                                                form.errors.date,
                                            )}
                                            className={inputClass}
                                        />
                                        <InputError
                                            message={form.errors.date}
                                            className="mt-1 text-xs"
                                        />
                                    </div>

                                    {isScheduled ? (
                                        <div className="flex gap-3 rounded-xl border border-amber-200 bg-amber-50 p-3 text-[0.7rem] leading-relaxed text-amber-900 sm:col-span-2 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
                                            <CalendarClock
                                                className="mt-0.5 size-4 shrink-0"
                                                aria-hidden="true"
                                            />
                                            <p>
                                                Esta noticia se publicará el{' '}
                                                <strong>
                                                    {formatDate(form.data.date)}
                                                </strong>
                                                . Hasta esa fecha permanecerá
                                                oculta en la landing y en el
                                                listado público; aparecerá
                                                automáticamente cuando llegue el
                                                día indicado.
                                            </p>
                                        </div>
                                    ) : null}

                                    <div className="sm:col-span-2">
                                        <label
                                            htmlFor="title"
                                            className={labelClass}
                                        >
                                            Título
                                        </label>
                                        <input
                                            id="title"
                                            type="text"
                                            value={form.data.title}
                                            onChange={(event) =>
                                                form.setData(
                                                    'title',
                                                    event.target.value,
                                                )
                                            }
                                            aria-invalid={Boolean(
                                                form.errors.title,
                                            )}
                                            className={inputClass}
                                            placeholder="UPEL amplía su oferta de carreras 100% online para 2027"
                                        />
                                        <InputError
                                            message={form.errors.title}
                                            className="mt-1 text-xs"
                                        />
                                    </div>

                                    <div className="sm:col-span-2">
                                        <label
                                            htmlFor="excerpt"
                                            className={labelClass}
                                        >
                                            Resumen
                                        </label>
                                        <textarea
                                            id="excerpt"
                                            value={form.data.excerpt}
                                            onChange={(event) =>
                                                form.setData(
                                                    'excerpt',
                                                    event.target.value,
                                                )
                                            }
                                            rows={4}
                                            aria-invalid={Boolean(
                                                form.errors.excerpt,
                                            )}
                                            className="w-full rounded-xl border border-border bg-upel-cloud/50 px-3 py-2.5 text-xs font-semibold text-foreground placeholder:text-muted-foreground focus:border-upel-blue focus:bg-white focus:outline-none dark:bg-muted/40 dark:focus:bg-card"
                                            placeholder="Cinco nuevos programas de pregrado se suman al campus virtual..."
                                        />
                                        <InputError
                                            message={form.errors.excerpt}
                                            className="mt-1 text-xs"
                                        />
                                    </div>

                                    <div className="sm:col-span-2">
                                        <label
                                            htmlFor="body"
                                            className={labelClass}
                                        >
                                            Contenido ampliado
                                        </label>
                                        <textarea
                                            id="body"
                                            value={form.data.body}
                                            onChange={(event) =>
                                                form.setData(
                                                    'body',
                                                    event.target.value,
                                                )
                                            }
                                            rows={10}
                                            aria-invalid={Boolean(
                                                form.errors.body,
                                            )}
                                            className="w-full rounded-xl border border-border bg-upel-cloud/50 px-3 py-2.5 text-xs font-semibold text-foreground placeholder:text-muted-foreground focus:border-upel-blue focus:bg-white focus:outline-none dark:bg-muted/40 dark:focus:bg-card"
                                            placeholder="Desarrolla la noticia: contexto, datos, testimonios y próximos pasos..."
                                        />
                                        <p className="mt-1 text-[0.65rem] text-muted-foreground">
                                            Se muestra en la página «Leer más»
                                            de la noticia. Separa los párrafos
                                            con una línea en blanco.
                                        </p>
                                        <InputError
                                            message={form.errors.body}
                                            className="mt-1 text-xs"
                                        />
                                    </div>
                                </div>
                            </section>

                            <section className="rounded-2xl border border-border/70 bg-white p-6 shadow-sm dark:bg-card">
                                <div className="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <h2 className="text-sm font-extrabold text-upel-navy dark:text-foreground">
                                            Imágenes de la noticia
                                        </h2>
                                        <p className="mt-1 text-xs text-muted-foreground">
                                            Hasta {gallery_limits.max_images}{' '}
                                            imágenes JPG, PNG o WEBP de{' '}
                                            {Math.round(
                                                gallery_limits.max_file_size_kb /
                                                    1024,
                                            )}{' '}
                                            MB como máximo cada una.
                                        </p>
                                    </div>
                                    <span className="rounded-full bg-upel-cloud px-3 py-1 text-[0.65rem] font-bold text-muted-foreground ring-1 ring-border dark:bg-muted">
                                        {keptImages.length + newImages.length}/
                                        {gallery_limits.max_images}
                                    </span>
                                </div>

                                {keptImages.length > 0 ||
                                newImages.length > 0 ? (
                                    <div className="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                        {keptImages.map((image) => (
                                            <div
                                                key={image.id}
                                                className="overflow-hidden rounded-xl border border-border bg-upel-cloud/40 dark:bg-muted/40"
                                            >
                                                <div className="h-28">
                                                    <img
                                                        src={image.url}
                                                        alt={image.name}
                                                        className="h-full w-full object-cover"
                                                    />
                                                </div>
                                                <div className="space-y-2 px-3 py-2.5">
                                                    <p
                                                        className="truncate text-[0.65rem] font-semibold text-foreground"
                                                        title={image.name}
                                                    >
                                                        {image.name}
                                                    </p>
                                                    <label className="flex cursor-pointer items-center gap-2 text-[0.65rem] font-bold text-upel-navy dark:text-foreground">
                                                        <input
                                                            type="radio"
                                                            name="cover_selection"
                                                            value={`existing:${image.id}`}
                                                            checked={
                                                                form.data
                                                                    .cover_selection ===
                                                                `existing:${image.id}`
                                                            }
                                                            onChange={() =>
                                                                form.setData(
                                                                    'cover_selection',
                                                                    `existing:${image.id}`,
                                                                )
                                                            }
                                                            className="size-3.5 accent-upel-navy"
                                                        />
                                                        <Star
                                                            className="size-3 text-upel-gold"
                                                            aria-hidden="true"
                                                        />
                                                        Portada
                                                    </label>
                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            toggleExistingImage(
                                                                image.id,
                                                            )
                                                        }
                                                        className="inline-flex items-center gap-1 text-[0.65rem] font-bold text-red-600 transition-colors hover:text-red-700"
                                                    >
                                                        <Trash2
                                                            className="size-3"
                                                            aria-hidden="true"
                                                        />
                                                        Quitar
                                                    </button>
                                                </div>
                                            </div>
                                        ))}

                                        {newImages.map((image, index) => (
                                            <div
                                                key={image.url}
                                                className="overflow-hidden rounded-xl border border-upel-blue/40 bg-upel-cloud/40 dark:bg-muted/40"
                                            >
                                                <div className="h-28">
                                                    <img
                                                        src={image.url}
                                                        alt={image.file.name}
                                                        className="h-full w-full object-cover"
                                                    />
                                                </div>
                                                <div className="space-y-2 px-3 py-2.5">
                                                    <p
                                                        className="truncate text-[0.65rem] font-semibold text-foreground"
                                                        title={image.file.name}
                                                    >
                                                        {image.file.name}
                                                    </p>
                                                    <label className="flex cursor-pointer items-center gap-2 text-[0.65rem] font-bold text-upel-navy dark:text-foreground">
                                                        <input
                                                            type="radio"
                                                            name="cover_selection"
                                                            value={`new:${index}`}
                                                            checked={
                                                                form.data
                                                                    .cover_selection ===
                                                                `new:${index}`
                                                            }
                                                            onChange={() =>
                                                                form.setData(
                                                                    'cover_selection',
                                                                    `new:${index}`,
                                                                )
                                                            }
                                                            className="size-3.5 accent-upel-navy"
                                                        />
                                                        <Star
                                                            className="size-3 text-upel-gold"
                                                            aria-hidden="true"
                                                        />
                                                        Portada
                                                    </label>
                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            removeNewImage(
                                                                index,
                                                            )
                                                        }
                                                        className="inline-flex items-center gap-1 text-[0.65rem] font-bold text-red-600 transition-colors hover:text-red-700"
                                                    >
                                                        <Trash2
                                                            className="size-3"
                                                            aria-hidden="true"
                                                        />
                                                        Quitar
                                                    </button>
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                ) : (
                                    <p className="mt-5 rounded-xl border border-dashed border-border px-4 py-6 text-center text-xs text-muted-foreground">
                                        Aún no hay imágenes. La tarjeta usará la
                                        ilustración seleccionada.
                                    </p>
                                )}

                                <label
                                    htmlFor="news-images"
                                    className="mt-5 inline-flex cursor-pointer items-center gap-2 rounded-xl border border-border bg-white px-4 py-2.5 text-xs font-bold text-upel-navy transition-colors hover:bg-upel-cloud dark:bg-card dark:text-foreground"
                                >
                                    <ImagePlus
                                        className="size-4"
                                        aria-hidden="true"
                                    />
                                    Agregar imágenes
                                    <input
                                        id="news-images"
                                        type="file"
                                        multiple
                                        accept="image/jpeg,image/png,image/webp"
                                        className="sr-only"
                                        onChange={(event) => {
                                            addImages(event.target.files);
                                            event.target.value = '';
                                        }}
                                    />
                                </label>

                                {imageError ? (
                                    <p className="mt-2 text-xs font-semibold text-red-600">
                                        {imageError}
                                    </p>
                                ) : null}
                                <InputError
                                    message={
                                        form.errors.images ??
                                        form.errors.new_images ??
                                        form.errors.deleted_images ??
                                        form.errors.cover_selection
                                    }
                                    className="mt-2 text-xs"
                                />
                                <p className="mt-3 text-[0.65rem] leading-relaxed text-muted-foreground">
                                    La imagen marcada como portada se muestra en
                                    la cabecera de la noticia; las demás se ven
                                    en la galería. Si no eliges ninguna, se usa
                                    la primera.
                                </p>
                            </section>

                            <section className="rounded-2xl border border-border/70 bg-white p-6 shadow-sm dark:bg-card">
                                <h2 className="text-sm font-extrabold text-upel-navy dark:text-foreground">
                                    Presentación y publicación
                                </h2>
                                <p className="mt-1 text-xs text-muted-foreground">
                                    La ilustración define el color de la
                                    tarjeta. El enlace de “Leer más” es
                                    opcional.
                                </p>

                                <div className="mt-5 grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label
                                            htmlFor="icon"
                                            className={labelClass}
                                        >
                                            Ilustración
                                        </label>
                                        <select
                                            id="icon"
                                            value={form.data.icon}
                                            onChange={(event) =>
                                                form.setData(
                                                    'icon',
                                                    event.target.value,
                                                )
                                            }
                                            aria-invalid={Boolean(
                                                form.errors.icon,
                                            )}
                                            className={inputClass}
                                        >
                                            {icon_options.map((option) => (
                                                <option
                                                    key={option.value}
                                                    value={option.value}
                                                >
                                                    {option.label}
                                                </option>
                                            ))}
                                        </select>
                                        <InputError
                                            message={form.errors.icon}
                                            className="mt-1 text-xs"
                                        />
                                    </div>

                                    <div>
                                        <label
                                            htmlFor="link_url"
                                            className={labelClass}
                                        >
                                            Enlace de “Leer más” (opcional)
                                        </label>
                                        <input
                                            id="link_url"
                                            type="text"
                                            value={form.data.link_url}
                                            onChange={(event) =>
                                                form.setData(
                                                    'link_url',
                                                    event.target.value,
                                                )
                                            }
                                            aria-invalid={Boolean(
                                                form.errors.link_url,
                                            )}
                                            className={inputClass}
                                            placeholder="/noticias/ejemplo o https://..."
                                        />
                                        <InputError
                                            message={form.errors.link_url}
                                            className="mt-1 text-xs"
                                        />
                                    </div>

                                    <div className="sm:col-span-2">
                                        <span className={labelClass}>
                                            Visibilidad
                                        </span>
                                        <div className="grid gap-2 sm:grid-cols-2">
                                            {visibility_options.map(
                                                (option) => {
                                                    const selected =
                                                        form.data.visibility ===
                                                        option.value;
                                                    const Icon =
                                                        option.value ===
                                                        'private'
                                                            ? Lock
                                                            : Globe2;

                                                    return (
                                                        <label
                                                            key={option.value}
                                                            className={cn(
                                                                'flex cursor-pointer gap-3 rounded-xl border p-3 transition-colors',
                                                                selected
                                                                    ? 'border-upel-blue bg-upel-blue/5 ring-1 ring-upel-blue/30'
                                                                    : 'border-border bg-upel-cloud/40 hover:bg-upel-cloud dark:bg-muted/40',
                                                            )}
                                                        >
                                                            <input
                                                                type="radio"
                                                                name="visibility"
                                                                value={
                                                                    option.value
                                                                }
                                                                checked={
                                                                    selected
                                                                }
                                                                onChange={() =>
                                                                    form.setData(
                                                                        'visibility',
                                                                        option.value,
                                                                    )
                                                                }
                                                                className="mt-0.5 size-4 text-upel-navy focus:ring-upel-blue"
                                                            />
                                                            <span>
                                                                <span className="flex items-center gap-1.5 text-xs font-bold text-upel-navy dark:text-foreground">
                                                                    <Icon
                                                                        className="size-3.5"
                                                                        aria-hidden="true"
                                                                    />
                                                                    {
                                                                        option.label
                                                                    }
                                                                </span>
                                                                <span className="mt-1 block text-[0.65rem] leading-relaxed text-muted-foreground">
                                                                    {
                                                                        option.description
                                                                    }
                                                                </span>
                                                            </span>
                                                        </label>
                                                    );
                                                },
                                            )}
                                        </div>
                                        <InputError
                                            message={form.errors.visibility}
                                            className="mt-1 text-xs"
                                        />
                                    </div>

                                    <div className="flex items-end">
                                        <label className="flex h-10 w-full cursor-pointer items-center gap-2 rounded-xl border border-border bg-white px-3 text-xs font-semibold text-foreground dark:bg-card">
                                            <input
                                                type="checkbox"
                                                checked={form.data.is_active}
                                                onChange={(event) =>
                                                    form.setData(
                                                        'is_active',
                                                        event.target.checked,
                                                    )
                                                }
                                                className="size-4 rounded border-border text-upel-navy focus:ring-upel-blue"
                                            />
                                            Noticia publicada
                                        </label>
                                        <InputError
                                            message={form.errors.is_active}
                                            className="mt-1 text-xs"
                                        />
                                    </div>
                                </div>
                            </section>
                        </div>

                        <section
                            aria-label="Vista previa de la noticia"
                            className="min-w-0 space-y-3 xl:sticky xl:top-6 xl:self-start"
                        >
                            <div>
                                <p className="text-[0.68rem] font-bold tracking-[0.18em] text-upel-blue uppercase">
                                    Vista previa
                                </p>
                                <h2 className="mt-1 text-lg font-bold text-upel-navy dark:text-foreground">
                                    Tarjeta en la landing
                                </h2>
                                <p className="mt-1 text-[0.68rem] text-muted-foreground">
                                    La tarjeta y el enlace «Leer más» se
                                    actualizan mientras editas.
                                </p>
                            </div>
                            <NewsPreview item={previewItem} />
                            {isScheduled ? (
                                <p className="flex items-center gap-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-[0.66rem] font-semibold text-amber-900 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
                                    <CalendarClock
                                        className="size-3.5 shrink-0"
                                        aria-hidden="true"
                                    />
                                    Programada para el{' '}
                                    {formatDate(form.data.date)}
                                </p>
                            ) : null}
                            {form.data.visibility === 'private' ? (
                                <p className="flex items-center gap-2 rounded-xl border border-border bg-upel-cloud/60 px-3 py-2 text-[0.66rem] font-semibold text-upel-navy dark:bg-muted/40 dark:text-foreground">
                                    <Lock
                                        className="size-3.5 shrink-0"
                                        aria-hidden="true"
                                    />
                                    Solo visible para usuarios autenticados del
                                    campus.
                                </p>
                            ) : null}
                            {form.data.visibility === 'both' ? (
                                <p className="flex items-center gap-2 rounded-xl border border-upel-gold/40 bg-upel-gold/10 px-3 py-2 text-[0.66rem] font-semibold text-[#8a6c0d] dark:text-upel-gold-light">
                                    <Globe2
                                        className="size-3.5 shrink-0"
                                        aria-hidden="true"
                                    />
                                    <Lock
                                        className="size-3.5 shrink-0"
                                        aria-hidden="true"
                                    />
                                    Visible para todo público y también para los
                                    usuarios del campus.
                                </p>
                            ) : null}
                            {post?.slug ? (
                                <p className="text-[0.68rem] text-muted-foreground">
                                    Enlace de detalle:{' '}
                                    <span className="font-bold text-upel-navy dark:text-foreground">
                                        /noticias/{post.slug}
                                    </span>
                                </p>
                            ) : null}
                        </section>
                    </div>

                    <div className="mt-6 flex flex-wrap items-center justify-end gap-3">
                        <Link
                            href={newsIndex()}
                            className="inline-flex items-center justify-center rounded-xl border border-border bg-white px-4 py-2.5 text-xs font-bold text-upel-navy transition-colors hover:bg-upel-cloud dark:bg-card dark:text-foreground dark:hover:bg-muted"
                        >
                            Cancelar
                        </Link>
                        <button
                            type="submit"
                            disabled={form.processing}
                            className={cn(
                                'inline-flex items-center justify-center gap-2 rounded-xl bg-upel-navy px-5 py-2.5 text-xs font-bold text-white transition-colors hover:bg-upel-navy-800',
                                form.processing && 'opacity-70',
                            )}
                        >
                            {form.processing ? (
                                <Loader2 className="h-3.5 w-3.5 animate-spin" />
                            ) : (
                                <Save className="h-3.5 w-3.5" />
                            )}
                            {isEditing ? 'Guardar cambios' : 'Publicar noticia'}
                        </button>
                    </div>
                </form>
            </div>
        </>
    );
}
