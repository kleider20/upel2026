import { Link } from '@inertiajs/react';
import {
    ArrowRight,
    CalendarDays,
    CalendarPlus,
    Globe2,
    GraduationCap,
    Handshake,
    Laptop,
    Lock,
    Trophy,
    type LucideIcon,
} from 'lucide-react';
import {
    news as fallbackNews,
    type NewsIcon,
    type NewsItem,
} from '@/data/news';
import { NewsArt } from '@/components/landing/brand';
import { Reveal } from '@/components/landing/reveal';
import { SectionHeading } from '@/components/landing/ui/section-heading';

export const newsIcons: Record<NewsIcon, LucideIcon> = {
    laptop: Laptop,
    graduation: GraduationCap,
    globe: Globe2,
    trophy: Trophy,
    handshake: Handshake,
    calendar: CalendarPlus,
};

export const newsGradients: Record<NewsIcon, string> = {
    laptop: 'linear-gradient(135deg, #0a2540 0%, #1e5fa8 100%)',
    graduation: 'linear-gradient(135deg, #113a63 0%, #c9a227 100%)',
    globe: 'linear-gradient(135deg, #12876f 0%, #1e5fa8 100%)',
    trophy: 'linear-gradient(135deg, #8a6c0d 0%, #e8c15a 100%)',
    handshake: 'linear-gradient(135deg, #3b1e63 0%, #1e5fa8 100%)',
    calendar: 'linear-gradient(135deg, #7a1f2b 0%, #c94f5e 100%)',
};

const dateFormatter = new Intl.DateTimeFormat('es-VE', {
    day: 'numeric',
    month: 'long',
    year: 'numeric',
});

export function formatNewsDate(value: string): string {
    return dateFormatter.format(new Date(`${value}T12:00:00`));
}

/**
 * Tarjeta de una noticia. Se reutiliza en la landing y en la vista previa
 * del panel administrativo.
 */
export function NewsCard({
    item,
    preview = false,
}: {
    item: NewsItem;
    preview?: boolean;
}) {
    const Icon = newsIcons[item.icon] ?? Laptop;
    const gradient = item.gradient ?? newsGradients[item.icon];
    const href = item.show_url ?? item.link_url ?? '#noticias';

    return (
        <article className="group flex h-full flex-col overflow-hidden rounded-[20px] border border-upel-mist bg-white shadow-[0_10px_28px_-24px_rgba(10,37,64,0.3)] transition-all duration-300 hover:-translate-y-1.5 hover:shadow-[0_30px_56px_-32px_rgba(10,37,64,0.4)]">
            <div
                className="relative h-44 overflow-hidden"
                style={{ backgroundImage: gradient }}
            >
                <NewsArt />
                {item.cover_url ? (
                    <>
                        <img
                            src={item.cover_url}
                            alt=""
                            loading="lazy"
                            className="absolute inset-0 h-full w-full object-cover"
                        />
                        <div
                            className="absolute inset-0 bg-upel-navy/25"
                            aria-hidden="true"
                        />
                    </>
                ) : null}
                <span className="absolute top-4 left-4 rounded-full bg-white/95 px-3 py-1 text-[0.6rem] font-extrabold tracking-wide text-upel-navy uppercase">
                    {item.category}
                </span>
                {item.visibility === 'private' ? (
                    <span className="absolute top-4 right-4 inline-flex items-center gap-1 rounded-full bg-upel-navy/85 px-2.5 py-1 text-[0.58rem] font-extrabold tracking-wide text-white uppercase backdrop-blur-sm">
                        <Lock className="size-3" aria-hidden="true" />
                        Solo campus
                    </span>
                ) : null}
                {item.visibility === 'both' ? (
                    <span className="absolute top-4 right-4 inline-flex items-center gap-1 rounded-full bg-upel-navy/85 px-2.5 py-1 text-[0.58rem] font-extrabold tracking-wide text-white uppercase backdrop-blur-sm">
                        <Globe2 className="size-3" aria-hidden="true" />
                        <span className="text-white/50">+</span>
                        <Lock className="size-3" aria-hidden="true" />
                        Pública y campus
                    </span>
                ) : null}
                <Icon
                    className="absolute right-5 bottom-4 size-12 text-white/75 transition-transform duration-500 group-hover:scale-110 group-hover:text-white"
                    aria-hidden="true"
                />
            </div>

            <div className="flex flex-1 flex-col p-6">
                <p className="flex items-center gap-2 text-[0.68rem] font-bold text-upel-slate">
                    <CalendarDays
                        className="size-3.5 text-upel-blue"
                        aria-hidden="true"
                    />
                    {formatNewsDate(item.date)}
                </p>
                <h3 className="mt-2 font-display text-lg leading-snug font-bold text-upel-navy">
                    {item.title}
                </h3>
                <p className="mt-2 flex-1 text-[0.8rem] leading-relaxed text-upel-slate">
                    {item.excerpt}
                </p>
                {preview ? (
                    <span className="mt-4 inline-flex items-center gap-1.5 text-[0.75rem] font-extrabold text-upel-blue">
                        Leer más
                        <ArrowRight className="size-3.5" aria-hidden="true" />
                    </span>
                ) : (
                    <a
                        href={href}
                        aria-label={`Leer más sobre ${item.title}`}
                        className="mt-4 inline-flex items-center gap-1.5 text-[0.75rem] font-extrabold text-upel-blue transition-colors hover:text-upel-navy"
                    >
                        Leer más
                        <ArrowRight
                            className="size-3.5 transition-transform duration-300 group-hover:translate-x-1"
                            aria-hidden="true"
                        />
                    </a>
                )}
            </div>
        </article>
    );
}

/**
 * Noticias institucionales. Cada tarjeta usa un gradiente único
 * y una ilustración SVG generada.
 *
 * EN: With a selected campus the static fallback is disabled: an empty list
 * means that campus has no published news.
 * ES: Con una sede seleccionada se desactiva el respaldo estático: una lista
 * vacía significa que esa sede no tiene noticias publicadas.
 */
export function News({
    items,
    hasSelectedCampus = false,
}: {
    items?: NewsItem[];
    hasSelectedCampus?: boolean;
}) {
    const published = hasSelectedCampus ? (items ?? []) : (items ?? fallbackNews);

    return (
        <section
            id="noticias"
            className="scroll-mt-24 bg-white py-20 sm:py-24 lg:py-28"
        >
            <div className="mx-auto w-full max-w-[1280px] px-4 sm:px-6 lg:px-8">
                <Reveal>
                    <div className="flex flex-col items-start justify-between gap-5 sm:flex-row sm:items-end">
                        <SectionHeading
                            align="left"
                            eyebrow="Actualidad UPEL"
                            title="Noticias y novedades"
                            description="Conoce los avances académicos, científicos y comunitarios de nuestra universidad."
                            className="max-w-2xl"
                        />
                        <Link
                            href="/noticias"
                            className="inline-flex shrink-0 items-center gap-2 rounded-[13px] border border-upel-mist bg-white px-5 py-3 text-sm font-bold text-upel-navy transition-colors hover:border-upel-navy/25 hover:bg-upel-cloud"
                        >
                            Ver todas las noticias
                            <ArrowRight className="size-4" aria-hidden="true" />
                        </Link>
                    </div>
                </Reveal>

                <div className="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    {published.length === 0 ? (
                        <p className="col-span-full rounded-2xl border border-dashed border-upel-mist bg-white px-6 py-10 text-center text-sm font-semibold text-upel-slate">
                            No hay noticias publicadas para esta sede.
                        </p>
                    ) : (
                        published.map((item, index) => (
                            <Reveal key={item.id} delay={index * 70}>
                                <NewsCard item={item} />
                            </Reveal>
                        ))
                    )}
                </div>
            </div>
        </section>
    );
}
