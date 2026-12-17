import { useEffect, useRef, useState, type FormEvent } from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import { Editor } from 'primereact/editor';
import type { EditorTextChangeEvent } from 'primereact/editor';
import { AutoComplete } from 'primereact/autocomplete';
import type { AutoCompleteChangeEvent, AutoCompleteCompleteEvent } from 'primereact/autocomplete';
import { Chip } from 'primereact/chip';
import { Galleria } from 'primereact/galleria';
import type { Galleria as GalleriaType } from 'primereact/galleria';
import {
    ArrowLeft,
    CalendarClock,
    Eye,
    Globe2,
    ImagePlus,
    Loader2,
    Lock,
    Save,
    Star,
    Trash2,
    X,
} from 'lucide-react';
import { NewsPreview } from '@/components/admin/news-preview';
import type { NewsItem } from '@/data/news';
import InputError from '@/components/input-error';
import { PageHeader } from '@/components/portal/page-header';
import { RichTextToolbar } from '@/components/ui/rich-text-toolbar';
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
    _method?: string;
};

type GalleryImage = {
    id: number;
    name: string;
    url: string;
    is_cover: boolean;
};

type IconOption = { value: string; label: string };
type VisibilityOption = { value: string; label: string; description: string };
type GalleryLimits = { max_images: number; max_file_size_kb: number; allowed_mimes: string[] };

type Props = {
    post: NewsRecord | null;
    icon_options: IconOption[];
    visibility_options: VisibilityOption[];
    categories: string[];
    images: GalleryImage[];
    gallery_limits: GalleryLimits;
};

const labelClass = 'mb-1.5 block text-[0.68rem] font-bold tracking-[0.14em] text-muted-foreground uppercase';
const inputClass = 'h-10 w-full rounded-xl border border-border bg-upel-cloud/50 px-3 text-xs font-semibold text-foreground placeholder:text-muted-foreground focus:border-upel-blue focus:bg-white focus:outline-none dark:bg-muted/40 dark:focus:bg-card';

function todayIso(): string {
    const now = new Date();
    const year = now.getFullYear();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

function formatDate(value: string): string {
    if (value === '') return 'Fecha pendiente';
    return new Intl.DateTimeFormat('es-VE', { day: 'numeric', month: 'long', year: 'numeric' }).format(new Date(`${value}T12:00:00`));
}

function foldCategory(value: string): string {
    return value
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .trim()
        .toLowerCase()
        .replace(/\s+/g, ' ');
}

const CATEGORY_CREATE_PREFIX = '__create__:';

/**
 * EN: Visual WYSIWYG builder for creating/editing news while keeping all existing features.
 * ES: Constructor visual WYSIWYG para crear/editar noticias conservando todas las funcionalidades actuales.
 */
export default function AdminNewsForm({ post, icon_options, visibility_options, categories, images, gallery_limits }: Props) {
    const isEditing = post !== null;
    const today = todayIso();
    const [categoryEditing, setCategoryEditing] = useState(false);
    const [categoryQuery, setCategoryQuery] = useState('');
    const [categorySuggestions, setCategorySuggestions] = useState<string[]>([]);
    const [imageError, setImageError] = useState('');
    const [showPreview, setShowPreview] = useState(true);
    const [newImages, setNewImages] = useState<{ file: File; url: string }[]>([]);
    const objectUrls = useRef<string[]>([]);
    const imageInputRef = useRef<HTMLInputElement>(null);
    const quillRef = useRef<any>(null);

    useEffect(() => {
        const urls = objectUrls.current;
        return () => {
            urls.forEach((url) => URL.revokeObjectURL(url));
        };
    }, []);

    const initialCover = images.find((image) => image.is_cover)?.id ?? images[0]?.id;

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
        cover_selection: initialCover !== undefined ? `existing:${initialCover}` : '',
    });

    const isScheduled = form.data.date !== '' && form.data.date > today;

    const resolveCategory = (raw: string): string => {
        const value = raw.trim().replace(/\s+/g, ' ');
        if (value === '') return '';

        const existing = categories.find((option) => foldCategory(option) === foldCategory(value));
        if (existing) return existing;

        return value
            .toLocaleLowerCase('es')
            .replace(/(^|\s)\S/g, (letter) => letter.toLocaleUpperCase('es'));
    };

    const searchCategories = (event: AutoCompleteCompleteEvent) => {
        const query = event.query ?? '';
        const foldedQuery = foldCategory(query);
        const filtered = categories.filter((option) => foldCategory(option).includes(foldedQuery));
        const exactMatch = query.trim() !== '' && categories.some((option) => foldCategory(option) === foldedQuery);

        setCategorySuggestions(
            !exactMatch && query.trim() !== ''
                ? [...filtered, `${CATEGORY_CREATE_PREFIX}${query.trim().replace(/\s+/g, ' ')}`]
                : filtered,
        );
    };

    const openCategoryEditor = () => {
        setCategoryQuery(form.data.category);
        searchCategories({ query: form.data.category } as AutoCompleteCompleteEvent);
        setCategoryEditing(true);
    };

    const commitCategory = (raw: string) => {
        const cleaned = raw.startsWith(CATEGORY_CREATE_PREFIX)
            ? raw.slice(CATEGORY_CREATE_PREFIX.length)
            : raw;
        const next = resolveCategory(cleaned);

        form.setData('category', next);
        setCategoryQuery(next);
        setCategoryEditing(false);
    };

    const keptImages = images.filter((image) => !form.data.deleted_images.includes(image.id));
    const imageField = isEditing ? 'new_images' : 'images';

    const resolveCover = (kept: GalleryImage[], nextNew: { file: File; url: string }[], current: string): string => {
        if (current.startsWith('existing:')) {
            const id = Number(current.slice('existing:'.length));
            if (kept.some((image) => image.id === id)) return current;
        } else if (current.startsWith('new:')) {
            const index = Number(current.slice('new:'.length));
            if (index >= 0 && index < nextNew.length) return current;
        }
        const preferred = kept.find((image) => image.is_cover) ?? kept[0];
        if (preferred) return `existing:${preferred.id}`;
        return nextNew.length > 0 ? 'new:0' : '';
    };

    const syncGalleryForm = (nextNew: { file: File; url: string }[], deletedImages: number[]) => {
        const kept = images.filter((image) => !deletedImages.includes(image.id));
        form.setData(imageField, nextNew.map((item) => item.file));
        form.setData('deleted_images', deletedImages);
        form.setData('cover_selection', resolveCover(kept, nextNew, form.data.cover_selection));
    };

    const addImages = (files: FileList | null) => {
        if (files === null || files.length === 0) return;
        const incoming = Array.from(files);

        if (incoming.some((file) => !gallery_limits.allowed_mimes.includes(file.type))) {
            setImageError('Solo se permiten imágenes JPG, PNG o WEBP.');
            return;
        }
        if (incoming.some((file) => file.size > gallery_limits.max_file_size_kb * 1024)) {
            setImageError('Cada imagen puede pesar como máximo 10 MB.');
            return;
        }
        if (keptImages.length + newImages.length + incoming.length > gallery_limits.max_images) {
            setImageError(`Una noticia puede tener como máximo ${gallery_limits.max_images} imágenes.`);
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
            objectUrls.current = objectUrls.current.filter((url) => url !== removed.url);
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
        if (selection.startsWith('new:')) return newImages[Number(selection.slice('new:'.length))]?.url ?? null;
        if (selection.startsWith('existing:')) {
            return keptImages.find((image) => image.id === Number(selection.slice('existing:'.length)))?.url ?? null;
        }
        return keptImages.find((image) => image.is_cover)?.url ?? keptImages[0]?.url ?? newImages[0]?.url ?? null;
    })();

    const secondaryImages = [
        ...keptImages.map((image) => ({ key: `existing:${image.id}`, url: image.url, name: image.name })),
        ...newImages.map((image, index) => ({ key: `new:${index}`, url: image.url, name: image.file.name })),
    ].filter((image) => image.key !== form.data.cover_selection);

    // EN: Fullscreen image gallery for admin previews. / ES: Galería a pantalla completa para vistas previas en admin.
    const galleria = useRef<GalleriaType>(null);
    const [galleryActiveIndex, setGalleryActiveIndex] = useState(0);
    const [isGalleryOpen, setIsGalleryOpen] = useState(false);
    const galleryImages = [
        ...keptImages.map((image) => ({ key: `existing:${image.id}`, url: image.url, name: image.name })),
        ...newImages.map((image, index) => ({ key: `new:${index}`, url: image.url, name: image.file.name })),
    ];

    const openGallery = (key: string) => {
        const index = galleryImages.findIndex((image) => image.key === key);
        if (index < 0) return;
        setGalleryActiveIndex(index);
        setIsGalleryOpen(true);
    };

    // EN: Mount closed by default; show only after explicit user click. / ES: Monta cerrada por defecto; se muestra solo tras clic explícito.
    useEffect(() => {
        if (isGalleryOpen) {
            galleria.current?.show();
        }
    }, [isGalleryOpen]);

    const galleryItemTemplate = (image: { url: string; name: string }) => (
        <img
            src={image.url}
            alt={image.name}
            className="max-h-[75vh] w-auto rounded-lg object-contain"
        />
    );

    const galleryThumbnailTemplate = (image: { url: string; name: string; key: string }) => (
        <img
            src={image.url}
            alt={image.name}
            className={[
                'h-16 w-24 rounded object-cover',
                galleryImages[galleryActiveIndex]?.key === image.key
                    ? 'ring-2 ring-upel-gold ring-offset-2 ring-offset-black'
                    : 'ring-1 ring-white/15',
            ].join(' ')}
        />
    );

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

    const detailUrl = form.data.link_url.trim() !== ''
        ? form.data.link_url
        : post?.slug
            ? `/noticias/${post.slug}`
            : '/noticias/{slug}';

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        if (imageError !== '') return;

        // EN: Use POST + _method=put for updates so multipart image uploads work reliably. / ES: Usa POST + _method=put en actualización para que la subida multipart funcione de forma confiable.
        if (isEditing && post) {
            form.transform((data) => ({ ...data, _method: 'put' } as NewsFormData));
            form.post(newsUpdate.url(post.id), {
                forceFormData: true,
                preserveScroll: true,
                onFinish: () => form.transform((data) => data),
            });
            return;
        }

        form.post(newsStore.url(), { forceFormData: true, preserveScroll: true });
    };

    const hasErrors = Object.keys(form.errors).length > 0;
    // EN: Use the shared full PrimeReact/Quill toolbar (single toolbar, no internal editor header). / ES: Usa la barra completa compartida de PrimeReact/Quill (una sola barra, sin encabezado interno del editor).
    const editorToolbar = <RichTextToolbar id="news-wysiwyg-toolbar" />;
    return (
        <>
            <Head title={isEditing ? 'Editar noticia' : 'Nueva noticia'} />

            <div className="space-y-6">
                <PageHeader
                    eyebrow="Publicaciones"
                    title={isEditing ? 'Editar noticia' : 'Nueva noticia'}
                    description={isEditing ? 'Actualiza el contenido y la visibilidad de esta noticia con el constructor visual.' : 'Crea una noticia con constructor visual tipo landing. Haz clic en los textos para editarlos.'}
                    actions={
                        <Link href={newsIndex()} className="inline-flex items-center gap-2 rounded-xl border border-border bg-white px-4 py-2.5 text-xs font-bold text-upel-navy shadow-sm transition-colors hover:bg-upel-cloud dark:bg-card dark:text-foreground">
                            <ArrowLeft className="h-3.5 w-3.5" />
                            Volver al listado
                        </Link>
                    }
                />

                <form onSubmit={submit} className="space-y-6">
                    <section className="overflow-hidden rounded-2xl border border-border/70 bg-white shadow-sm dark:bg-card">
                        <div className="border-b border-border px-5 py-4">
                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <p className="text-[0.68rem] font-bold tracking-[0.18em] text-upel-blue uppercase">Constructor visual de noticia</p>
                                    <p className="mt-1 text-xs text-muted-foreground">Una sola barra de herramientas controla el contenido ampliado. La tarjeta izquierda se edita haciendo clic sobre sus campos.</p>
                                </div>
                                <button type="button" onClick={() => setShowPreview((value) => !value)} className="inline-flex items-center gap-2 rounded-xl border border-border bg-white px-3 py-2 text-xs font-bold text-upel-navy transition-colors hover:bg-upel-cloud dark:bg-card dark:text-foreground">
                                    <Eye className="h-3.5 w-3.5" />
                                    {showPreview ? 'Ocultar vista previa' : 'Mostrar vista previa'}
                                </button>
                            </div>
                        </div>

                        <div className="p-4 sm:p-5">
                            {editorToolbar}

                            <div className="grid gap-0 overflow-hidden rounded-b-2xl border border-t-0 border-border xl:grid-cols-[minmax(0,520px)_minmax(0,1fr)]">
                                {/* EN: Left column - editable news card. / ES: Columna izquierda - tarjeta de noticia editable. */}
                                <div className="border-b border-border bg-upel-cloud/30 p-4 xl:border-r xl:border-b-0 dark:bg-muted/20">
                                    <p className="mb-3 text-[0.65rem] font-bold tracking-[0.14em] text-muted-foreground uppercase">Tarjeta / portada</p>

                                    <div className="overflow-hidden rounded-[20px] border border-upel-mist bg-white shadow-[0_10px_28px_-24px_rgba(10,37,64,0.3)]">
                                    <div className="relative">
                                        <button type="button" onClick={() => imageInputRef.current?.click()} className="group relative block h-52 w-full overflow-hidden text-left" style={{ backgroundImage: 'linear-gradient(135deg, #0a2540 0%, #1e5fa8 100%)' }}>
                                            {coverUrl ? (
                                                <>
                                                    <img src={coverUrl} alt="" className="absolute inset-0 h-full w-full object-cover transition duration-300 group-hover:scale-[1.02]" />
                                                    <div className="absolute inset-0 bg-upel-navy/25" />
                                                </>
                                            ) : null}
                                            <div className="absolute top-4 right-4 rounded-full bg-upel-navy/80 px-2.5 py-1 text-[0.58rem] font-extrabold tracking-wide text-white uppercase backdrop-blur-sm">
                                                {form.data.visibility === 'private' ? 'Solo campus' : form.data.visibility === 'both' ? 'Pública y campus' : 'Pública'}
                                            </div>
                                            <div className="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/55 to-transparent p-4 pt-10">
                                                <span className="inline-flex items-center gap-2 rounded-xl bg-white/15 px-3 py-2 text-[11px] font-bold text-white backdrop-blur-sm">
                                                    <ImagePlus className="size-4" />
                                                    {coverUrl ? 'Cambiar / agregar imágenes' : 'Subir imagen de portada'}
                                                </span>
                                            </div>
                                        </button>
                                            <div className="absolute top-4 left-4 z-30">
                                                {!categoryEditing ? (
                                                    <button
                                                        type="button"
                                                        onClick={(event) => {
                                                            event.stopPropagation();
                                                            openCategoryEditor();
                                                        }}
                                                        className="rounded-full focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-upel-gold/70"
                                                        aria-label="Editar categoría"
                                                        title="Editar categoría"
                                                    >
                                                        <Chip label={form.data.category || 'GENERAL'} className="cursor-pointer shadow-sm" />
                                                    </button>
                                                ) : (
                                                    <div
                                                        onClick={(event) => event.stopPropagation()}
                                                        onKeyDown={(event) => {
                                                            if (event.key === 'Escape') {
                                                                event.preventDefault();
                                                                event.stopPropagation();
                                                                setCategoryQuery(form.data.category);
                                                                setCategoryEditing(false);
                                                            }
                                                        }}
                                                    >
                                                        <AutoComplete
                                                            value={categoryQuery}
                                                            suggestions={categorySuggestions}
                                                            completeMethod={searchCategories}
                                                            onChange={(e: AutoCompleteChangeEvent) => setCategoryQuery(String(e.value ?? ''))}
                                                            onSelect={(e) => commitCategory(String(e.value ?? ''))}
                                                            onFocus={() => searchCategories({ query: '' } as AutoCompleteCompleteEvent)}
                                                            onClick={() => searchCategories({ query: categoryQuery } as AutoCompleteCompleteEvent)}
                                                            onKeyUp={(event) => {
                                                                if (event.key === 'Enter') {
                                                                    commitCategory(categoryQuery);
                                                                }
                                                            }}
                                                            autoFocus
                                                            placeholder="Categoría"
                                                            itemTemplate={(item: string) =>
                                                                item.startsWith(CATEGORY_CREATE_PREFIX) ? (
                                                                    <span className="font-semibold text-upel-blue dark:text-upel-gold-300">
                                                                        + Crear categoría "{item.slice(CATEGORY_CREATE_PREFIX.length)}"
                                                                    </span>
                                                                ) : (
                                                                    <span>{item}</span>
                                                                )
                                                            }
                                                            pt={{
                                                                root: { className: 'w-56' },
                                                                input: { root: { className: 'h-9 w-full rounded-xl border border-border bg-white/95 px-3 text-[0.68rem] font-extrabold tracking-wide text-upel-navy uppercase shadow-sm outline-none placeholder:text-upel-navy/45 focus:border-upel-blue focus:ring-2 focus:ring-upel-blue/20 dark:bg-card/95 dark:text-foreground' } },
                                                            }}
                                                        />
                                                    </div>
                                                )}
                                            </div>
                                    </div>

                                        <div className="space-y-3 p-5">
                                            <div className="flex items-center gap-2 text-[0.68rem] font-bold text-upel-slate">
                                                <CalendarClock className="size-3.5 text-upel-blue" aria-hidden="true" />
                                                <input
                                                    type="date"
                                                    value={form.data.date}
                                                    onChange={(event) => form.setData('date', event.target.value)}
                                                    className="rounded-md border border-transparent bg-transparent px-1 py-0.5 text-[0.68rem] font-bold text-upel-slate outline-none hover:border-border focus:border-upel-blue"
                                                />
                                                <span className="text-muted-foreground">({formatDate(form.data.date)})</span>
                                            </div>

                                            <input
                                                value={form.data.title}
                                                onChange={(event) => form.setData('title', event.target.value)}
                                                placeholder="Escribe el título de la noticia..."
                                                className="w-full bg-transparent font-display text-xl leading-snug font-bold text-upel-navy outline-none placeholder:text-upel-navy/30"
                                            />
                                            <InputError message={form.errors.title} className="text-xs" />

                                            <textarea
                                                value={form.data.excerpt}
                                                onChange={(event) => form.setData('excerpt', event.target.value)}
                                                rows={4}
                                                placeholder="Escribe el resumen que aparecerá en la tarjeta..."
                                                className="w-full resize-none bg-transparent text-[0.82rem] leading-relaxed text-upel-slate outline-none placeholder:text-upel-slate/45"
                                            />
                                            <InputError message={form.errors.excerpt} className="text-xs" />

                                            <div className="flex items-center gap-2 border-t border-upel-mist pt-3">
                                                <span className="text-[0.75rem] font-extrabold text-upel-blue">Leer más</span>
                                                <span className="text-upel-blue">→</span>
                                                <input
                                                    value={form.data.link_url}
                                                    onChange={(event) => form.setData('link_url', event.target.value)}
                                                    placeholder={post?.slug ? `/noticias/${post.slug}` : 'URL personalizada (opcional)'}
                                                    className="min-w-0 flex-1 rounded-md border border-transparent bg-transparent px-1 py-1 text-[0.7rem] font-semibold text-upel-slate outline-none hover:border-border focus:border-upel-blue"
                                                />
                                            </div>
                                            <p className="text-[0.62rem] text-muted-foreground">Destino real: <span className="font-semibold text-upel-navy">{detailUrl}</span></p>
                                            <InputError message={form.errors.link_url} className="text-xs" />
                                        </div>
                                    </div>

                                    <input
                                        ref={imageInputRef}
                                        id="news-images"
                                        type="file"
                                        multiple
                                        accept="image/jpeg,image/png,image/webp"
                                        className="sr-only"
                                        onChange={(event) => { addImages(event.target.files); event.target.value = ''; }}
                                    />

                                    <div className="mt-4 flex flex-wrap items-center justify-between gap-2">
                                        <p className="text-[0.65rem] font-bold tracking-[0.12em] text-muted-foreground uppercase">Galería ({keptImages.length + newImages.length}/{gallery_limits.max_images})</p>
                                        <button type="button" onClick={() => imageInputRef.current?.click()} className="inline-flex items-center gap-1.5 rounded-lg border border-border bg-white px-3 py-1.5 text-[11px] font-bold text-upel-navy hover:bg-upel-cloud dark:bg-card dark:text-foreground">
                                            <ImagePlus className="size-3.5" /> Agregar imágenes
                                        </button>
                                    </div>
                                    {imageError ? <p className="mt-2 text-xs font-semibold text-red-600">{imageError}</p> : null}
                                    <InputError message={form.errors.images ?? form.errors.new_images ?? form.errors.deleted_images ?? form.errors.cover_selection} className="mt-2 text-xs" />

                                    <div className="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3">
                                        {keptImages.map((image) => (
                                            <div key={`existing-${image.id}`} className={cn('overflow-hidden rounded-xl border bg-white dark:bg-card', form.data.cover_selection === `existing:${image.id}` ? 'border-upel-gold ring-2 ring-upel-gold/30' : 'border-border')}>
                                                <button type="button" onClick={() => openGallery(`existing:${image.id}`)} className="block h-24 w-full overflow-hidden" aria-label={`Ver imagen: ${image.name}`}>
                                                    <img src={image.url} alt={image.name} className="h-full w-full object-cover transition-transform duration-300 hover:scale-105" />
                                                </button>
                                                <div className="space-y-1.5 p-2">
                                                    <p className="truncate text-[0.62rem] font-semibold text-foreground" title={image.name}>{image.name}</p>
                                                    <label className="flex cursor-pointer items-center gap-1.5 text-[0.62rem] font-bold text-upel-navy dark:text-foreground">
                                                        <input type="radio" name="cover_selection" value={`existing:${image.id}`} checked={form.data.cover_selection === `existing:${image.id}`} onChange={() => form.setData('cover_selection', `existing:${image.id}`)} className="size-3.5 accent-upel-navy" />
                                                        <Star className="size-3 text-upel-gold" /> Portada
                                                    </label>
                                                    <button type="button" onClick={() => toggleExistingImage(image.id)} className="inline-flex items-center gap-1 text-[0.62rem] font-bold text-red-600 hover:text-red-700">
                                                        <Trash2 className="size-3" /> Quitar
                                                    </button>
                                                </div>
                                            </div>
                                        ))}
                                        {newImages.map((image, index) => (
                                            <div key={image.url} className={cn('overflow-hidden rounded-xl border bg-white dark:bg-card', form.data.cover_selection === `new:${index}` ? 'border-upel-gold ring-2 ring-upel-gold/30' : 'border-upel-blue/40')}>
                                                <button type="button" onClick={() => openGallery(`new:${index}`)} className="block h-24 w-full overflow-hidden" aria-label={`Ver imagen: ${image.file.name}`}>
                                                    <img src={image.url} alt={image.file.name} className="h-full w-full object-cover transition-transform duration-300 hover:scale-105" />
                                                </button>
                                                <div className="space-y-1.5 p-2">
                                                    <p className="truncate text-[0.62rem] font-semibold text-foreground" title={image.file.name}>{image.file.name}</p>
                                                    <label className="flex cursor-pointer items-center gap-1.5 text-[0.62rem] font-bold text-upel-navy dark:text-foreground">
                                                        <input type="radio" name="cover_selection" value={`new:${index}`} checked={form.data.cover_selection === `new:${index}`} onChange={() => form.setData('cover_selection', `new:${index}`)} className="size-3.5 accent-upel-navy" />
                                                        <Star className="size-3 text-upel-gold" /> Portada
                                                    </label>
                                                    <button type="button" onClick={() => removeNewImage(index)} className="inline-flex items-center gap-1 text-[0.62rem] font-bold text-red-600 hover:text-red-700">
                                                        <Trash2 className="size-3" /> Quitar
                                                    </button>
                                                </div>
                                            </div>
                                        ))}
                                        {keptImages.length === 0 && newImages.length === 0 ? (
                                            <button type="button" onClick={() => imageInputRef.current?.click()} className="col-span-full flex min-h-[120px] flex-col items-center justify-center gap-2 rounded-xl border border-dashed border-border bg-white/70 px-4 py-6 text-center text-xs text-muted-foreground hover:bg-upel-cloud/60 dark:bg-card/50">
                                                <ImagePlus className="size-5 text-upel-blue" />
                                                <span>Aún no hay imágenes. La tarjeta usará la ilustración seleccionada.</span>
                                            </button>
                                        ) : null}
                                    </div>
                                    <p className="mt-3 text-[0.65rem] leading-relaxed text-muted-foreground">La portada se muestra en la cabecera; las demás aparecen en la galería de la noticia. JPG, PNG o WEBP, máx. 10 MB c/u.</p>
                                </div>

                                {/* EN: Right column - expanded content editor + secondary images. / ES: Columna derecha - editor de contenido ampliado + imágenes secundarias. */}
                                <div className="min-w-0 bg-white p-4 dark:bg-card">
                                    <div className="flex items-center justify-between gap-3">
                                        <div>
                                            <p className="text-[0.65rem] font-bold tracking-[0.14em] text-muted-foreground uppercase">Contenido ampliado de la noticia</p>
                                            <p className="mt-1 text-xs text-muted-foreground">Este texto se muestra en la página “Leer más”. Usa la barra superior para formato.</p>
                                        </div>
                                        {post?.slug ? <span className="rounded-full bg-upel-cloud px-3 py-1 text-[0.62rem] font-bold text-muted-foreground dark:bg-muted">/noticias/{post.slug}</span> : null}
                                    </div>

                                    <div className="upel-email-editor mt-4 rounded-xl border border-border">
                                        <Editor
                                            value={form.data.body}
                                            onTextChange={(event: EditorTextChangeEvent) => form.setData('body', event.htmlValue ?? '')}
                                            onLoad={(quill) => { quillRef.current = quill; }}
                                            showHeader={false}
                                            modules={{ toolbar: { container: '#news-wysiwyg-toolbar' } }}
                                            style={{ minHeight: '420px' }}
                                            className="w-full"
                                            placeholder="Desarrolla la noticia aquí: contexto, datos, testimonios y próximos pasos..."
                                        />
                                    </div>
                                    <InputError message={form.errors.body} className="mt-2 text-xs" />

                                    <div className="mt-5">
                                        <p className="text-[0.65rem] font-bold tracking-[0.14em] text-muted-foreground uppercase">Vista previa de imágenes secundarias</p>
                                        <p className="mt-1 text-xs text-muted-foreground">Estas imágenes se mostrarán en la galería (todas excepto la portada).</p>
                                        {secondaryImages.length > 0 ? (
                                            <div className="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3">
                                                {secondaryImages.map((image) => (
                                                    <button
                                                        key={image.key}
                                                        type="button"
                                                        onClick={() => openGallery(image.key)}
                                                        className="overflow-hidden rounded-xl border border-border bg-upel-cloud/30 text-left transition hover:-translate-y-0.5 hover:shadow-md dark:bg-muted/20"
                                                        aria-label={`Ver imagen: ${image.name}`}
                                                    >
                                                        <img src={image.url} alt={image.name} className="h-28 w-full object-cover" />
                                                        <p className="truncate px-2 py-1.5 text-[0.62rem] font-semibold text-muted-foreground" title={image.name}>{image.name}</p>
                                                    </button>
                                                ))}
                                            </div>
                                        ) : (
                                            <p className="mt-3 rounded-xl border border-dashed border-border px-4 py-6 text-center text-xs text-muted-foreground">No hay imágenes secundarias. Agrega más imágenes o cambia la portada.</p>
                                        )}
                                    </div>
                                </div>
                            </div>
                        </div>

                        {/* EN: Bottom controls. / ES: Controles inferiores. */}
                        <div className="border-t border-border px-5 py-5">
                            <div className="grid gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto] lg:items-end">
                                <div>
                                    <span className={labelClass}>Visibilidad</span>
                                    <div className="grid gap-2 sm:grid-cols-3">
                                        {visibility_options.map((option) => {
                                            const selected = form.data.visibility === option.value;
                                            const Icon = option.value === 'private' ? Lock : Globe2;
                                            return (
                                                <label key={option.value} className={cn('flex cursor-pointer gap-2 rounded-xl border p-3 transition-colors', selected ? 'border-upel-blue bg-upel-blue/5 ring-1 ring-upel-blue/30' : 'border-border bg-upel-cloud/40 hover:bg-upel-cloud dark:bg-muted/40')}>
                                                    <input type="radio" name="visibility" value={option.value} checked={selected} onChange={() => form.setData('visibility', option.value)} className="mt-0.5 size-4 text-upel-navy focus:ring-upel-blue" />
                                                    <span>
                                                        <span className="flex items-center gap-1.5 text-xs font-bold text-upel-navy dark:text-foreground"><Icon className="size-3.5" aria-hidden="true" />{option.label}</span>
                                                        <span className="mt-1 block text-[0.62rem] leading-relaxed text-muted-foreground">{option.description}</span>
                                                    </span>
                                                </label>
                                            );
                                        })}
                                    </div>
                                    <InputError message={form.errors.visibility} className="mt-1 text-xs" />
                                </div>

                                <div className="space-y-3">
                                    <label className="flex h-11 cursor-pointer items-center gap-2 rounded-xl border border-border bg-white px-3 text-xs font-semibold text-foreground dark:bg-card">
                                        <input type="checkbox" checked={form.data.is_active} onChange={(event) => form.setData('is_active', event.target.checked)} className="size-4 rounded border-border text-upel-navy focus:ring-upel-blue" />
                                        Noticia publicada
                                    </label>
                                    <InputError message={form.errors.is_active} className="mt-1 text-xs" />

                                    <div>
                                        <label htmlFor="icon" className={labelClass}>Ilustración (respaldo sin imagen)</label>
                                        <select id="icon" value={form.data.icon} onChange={(event) => form.setData('icon', event.target.value)} className={inputClass} aria-invalid={Boolean(form.errors.icon)}>
                                            {icon_options.map((option) => <option key={option.value} value={option.value}>{option.label}</option>)}
                                        </select>
                                        <InputError message={form.errors.icon} className="mt-1 text-xs" />
                                    </div>
                                </div>

                                <div className="flex flex-col gap-2">
                                    <button type="button" onClick={() => setShowPreview(true)} className="inline-flex items-center justify-center gap-2 rounded-xl border border-border bg-white px-4 py-2.5 text-xs font-bold text-upel-navy hover:bg-upel-cloud dark:bg-card dark:text-foreground">
                                        <Eye className="h-3.5 w-3.5" /> Vista previa
                                    </button>
                                </div>
                            </div>

                            {isScheduled ? (
                                <p className="mt-4 flex items-center gap-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-[0.66rem] font-semibold text-amber-900 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
                                    <CalendarClock className="size-3.5 shrink-0" aria-hidden="true" />
                                    Esta noticia se publicará el {formatDate(form.data.date)}. Hasta esa fecha permanecerá oculta.
                                </p>
                            ) : null}

                            {hasErrors ? (
                                <div className="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-700 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-200">
                                    <p className="font-bold">Revisa los campos marcados antes de guardar.</p>
                                    <ul className="mt-2 list-disc space-y-1 pl-5">
                                        {Object.entries(form.errors).map(([key, message]) => message ? <li key={key}>{message}</li> : null)}
                                    </ul>
                                </div>
                            ) : null}
                        </div>
                    </section>

                    {showPreview ? (
                        <section className="space-y-3">
                            <div className="flex items-center justify-between gap-3">
                                <div>
                                    <p className="text-[0.68rem] font-bold tracking-[0.18em] text-upel-blue uppercase">Vista previa</p>
                                    <h2 className="mt-1 text-lg font-bold text-upel-navy dark:text-foreground">Tarjeta en la landing</h2>
                                    <p className="mt-1 text-[0.68rem] text-muted-foreground">Así se verá la tarjeta. El contenido ampliado se muestra en la página “Leer más”.</p>
                                </div>
                                <button type="button" onClick={() => setShowPreview(false)} className="inline-flex items-center gap-1.5 rounded-lg border border-border px-3 py-2 text-xs font-semibold text-muted-foreground hover:bg-muted">
                                    <X className="size-3.5" /> Cerrar
                                </button>
                            </div>
                            <div className="max-w-sm">
                                <NewsPreview item={previewItem} />
                            </div>
                        </section>
                    ) : null}

                    <div className="flex flex-wrap items-center justify-end gap-3">
                        <Link href={newsIndex()} className="inline-flex items-center justify-center rounded-xl border border-border bg-white px-4 py-2.5 text-xs font-bold text-upel-navy transition-colors hover:bg-upel-cloud dark:bg-card dark:text-foreground dark:hover:bg-muted">
                            Cancelar
                        </Link>
                        <button type="submit" disabled={form.processing} className={cn('inline-flex items-center justify-center gap-2 rounded-xl bg-upel-navy px-5 py-2.5 text-xs font-bold text-white transition-colors hover:bg-upel-navy-800', form.processing && 'opacity-70')}>
                            {form.processing ? <Loader2 className="h-3.5 w-3.5 animate-spin" /> : <Save className="h-3.5 w-3.5" />}
                            {isEditing ? 'Guardar cambios' : 'Publicar noticia'}
                        </button>
                    </div>

                    {isGalleryOpen && (
                        <Galleria
                            ref={galleria}
                            value={galleryImages}
                            activeIndex={galleryActiveIndex}
                            onItemChange={(e) => setGalleryActiveIndex(e.index)}
                            fullScreen
                            circular
                            showItemNavigators
                            showThumbnails
                            numVisible={7}
                            item={galleryItemTemplate}
                            thumbnail={galleryThumbnailTemplate}
                            onHide={() => setIsGalleryOpen(false)}
                        />
                    )}
                </form>
            </div>
        </>
    );
}
