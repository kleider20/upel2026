import { Head, Link, router } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowRight,
    CalendarDays,
    ExternalLink,
    Globe2,
    Lock,
} from 'lucide-react';
import { NewsArt } from '@/components/landing/brand';
import { Footer } from '@/components/landing/footer';
import { LandingErrorBoundary } from '@/components/landing/landing-error-boundary';
import {
    NewsCard,
    formatNewsDate,
    newsGradients,
    newsIcons,
} from '@/components/landing/news';
import { Navbar } from '@/components/landing/navbar';
import { NewsGallery } from '@/components/landing/news-gallery';
import { Reveal } from '@/components/landing/reveal';
import type { NewsItem } from '@/data/news';
import type { PreEnrollmentStatus } from '@/lib/pre-enrollment';

type GalleryImage = {
    id: number;
    url: string;
    name: string;
};

type NewsPost = NewsItem & {
    slug: string;
    body: string | null;
    icon_label: string;
    visibility_label: string;
    show_url: string;
};

type Props = {
    canRegister: boolean;
    preEnrollmentOpensAt: string;
    preEnrollmentClosesAt: string;
    preEnrollmentStatus: PreEnrollmentStatus;
    post: NewsPost;
    related: NewsItem[];
    gallery: GalleryImage[];
};

/**
 * Página pública con el contenido ampliado de una noticia.
 */
export default function LandingNewsShow({
    canRegister,
    preEnrollmentOpensAt,
    preEnrollmentClosesAt,
    preEnrollmentStatus,
    post,
    related,
    gallery,
}: Props) {
    const Icon = newsIcons[post.icon];
    const gradient = newsGradients[post.icon];
    // EN: Support rich HTML body (new editor) and legacy plain-text body. / ES: Soporta cuerpo HTML enriquecido (editor nuevo) y texto plano legado.
    const bodyHtml = (post.body ?? '').trim();
    const isRichBody = bodyHtml !== '' && bodyHtml !== bodyHtml.replace(/<[^>]+>/g, '');
    const paragraphs = !isRichBody
        ? bodyHtml
              .split(/\n\s*\n/)
              .map((paragraph) => paragraph.trim())
              .filter(Boolean)
        : [];

    return (
        <>
            <Head title={`${post.title} - UPEL`}>
                <meta name="description" content={post.excerpt} />
                <meta property="og:type" content="article" />
                <meta property="og:site_name" content="UPEL" />
                <meta property="og:title" content={post.title} />
                <meta property="og:description" content={post.excerpt} />
                <meta property="og:locale" content="es_VE" />
                <meta property="og:url" content={post.show_url} />
            </Head>

            <div className="landing-page min-h-screen bg-white">
                <a href="#contenido" className="skip-link">
                    Saltar al contenido principal
                </a>

                <Navbar
                    onLoginClick={() => router.visit('/login')}
                    canRegister={canRegister}
                    registrationOpensAt={preEnrollmentOpensAt}
                    registrationClosesAt={preEnrollmentClosesAt}
                    registrationStatus={preEnrollmentStatus}
                />

                <LandingErrorBoundary>
                    <main id="contenido">
                        <section
                            className="relative overflow-hidden"
                            style={{ backgroundImage: gradient }}
                        >
                            {post.cover_url ? (
                                <>
                                    <img
                                        src={post.cover_url}
                                        alt=""
                                        className="absolute inset-0 h-full w-full object-cover"
                                    />
                                    <div
                                        className="absolute inset-0 bg-upel-navy/60"
                                        aria-hidden="true"
                                    />
                                </>
                            ) : null}
                            <div className="relative z-10 mx-auto w-full max-w-[900px] px-4 pt-[110px] pb-14 text-white sm:px-6 sm:pb-20 lg:px-8">
                                <Link
                                    href="/noticias"
                                    className="inline-flex items-center gap-2 text-[0.72rem] font-bold text-white/75 transition-colors hover:text-white"
                                >
                                    <ArrowLeft
                                        className="size-3.5"
                                        aria-hidden="true"
                                    />
                                    Volver a noticias
                                </Link>

                                <div className="relative mt-8">
                                    <NewsArt />
                                </div>

                                <span className="mt-6 inline-flex rounded-full border border-white/20 bg-white/10 px-4 py-1.5 text-[0.66rem] font-extrabold tracking-[0.14em] uppercase backdrop-blur-md">
                                    {post.category}
                                </span>

                                {post.visibility === 'private' ||
                                post.visibility === 'both' ? (
                                    <span className="mt-3 ml-2 inline-flex items-center gap-1.5 rounded-full bg-upel-navy/85 px-3 py-1.5 text-[0.62rem] font-extrabold tracking-[0.14em] text-white uppercase backdrop-blur-md">
                                        {post.visibility === 'both' ? (
                                            <Globe2
                                                className="size-3.5"
                                                aria-hidden="true"
                                            />
                                        ) : null}
                                        <Lock
                                            className="size-3.5"
                                            aria-hidden="true"
                                        />
                                        {post.visibility_label}
                                    </span>
                                ) : null}

                                <h1 className="mt-4 font-display text-3xl leading-tight font-bold sm:text-4xl lg:text-5xl">
                                    {post.title}
                                </h1>

                                <p className="mt-5 flex items-center gap-2 text-sm font-semibold text-white/75">
                                    <CalendarDays
                                        className="size-4"
                                        aria-hidden="true"
                                    />
                                    {formatNewsDate(post.date)}
                                    <span className="text-white/40">·</span>
                                    <Icon
                                        className="size-4"
                                        aria-hidden="true"
                                    />
                                    {post.icon_label}
                                </p>
                            </div>
                        </section>

                        <article className="mx-auto w-full max-w-[900px] px-4 py-14 sm:px-6 lg:px-8">
                            <p className="font-display text-xl leading-relaxed font-semibold text-upel-navy sm:text-2xl">
                                {post.excerpt}
                            </p>

                            <div className="mt-8 border-t border-upel-mist pt-8">
                                {isRichBody ? (
                                    <div
                                        className="prose-news text-[0.98rem] leading-[1.9] text-slate-700 [&_a]:font-semibold [&_a]:text-upel-blue [&_a]:underline [&_blockquote]:border-l-4 [&_blockquote]:border-upel-gold [&_blockquote]:pl-4 [&_blockquote]:italic [&_h1]:font-display [&_h1]:text-3xl [&_h1]:font-bold [&_h1]:text-upel-navy [&_h2]:font-display [&_h2]:text-2xl [&_h2]:font-bold [&_h2]:text-upel-navy [&_h3]:font-display [&_h3]:text-xl [&_h3]:font-bold [&_h3]:text-upel-navy [&_li]:ml-5 [&_ol]:list-decimal [&_p]:mb-4 [&_ul]:list-disc"
                                        dangerouslySetInnerHTML={{ __html: bodyHtml }}
                                    />
                                ) : paragraphs.length > 0 ? (
                                    <div className="space-y-5">
                                        {paragraphs.map((paragraph, index) => (
                                            <p
                                                key={index}
                                                className="text-[0.98rem] leading-[1.9] text-slate-700"
                                            >
                                                {paragraph}
                                            </p>
                                        ))}
                                    </div>
                                ) : (
                                    <p className="text-[0.98rem] leading-[1.9] text-slate-700">
                                        {post.excerpt}
                                    </p>
                                )}
                            </div>

                            {post.link_url ? (
                                <a
                                    href={post.link_url}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="mt-8 inline-flex items-center gap-2 rounded-[13px] bg-upel-navy px-5 py-3 text-sm font-bold text-white transition-colors hover:bg-upel-navy-800"
                                >
                                    <ExternalLink
                                        className="size-4"
                                        aria-hidden="true"
                                    />
                                    Consultar la fuente
                                </a>
                            ) : null}
                        </article>

                        <NewsGallery images={gallery} />

                        {related.length > 0 ? (
                            <section className="border-t border-upel-mist bg-upel-cloud/50 py-14">
                                <div className="mx-auto w-full max-w-[1280px] px-4 sm:px-6 lg:px-8">
                                    <div className="flex items-end justify-between gap-4">
                                        <div>
                                            <p className="text-[0.68rem] font-bold tracking-[0.18em] text-upel-blue uppercase">
                                                Actualidad UPEL
                                            </p>
                                            <h2 className="mt-1 font-display text-2xl font-bold text-upel-navy">
                                                Más noticias
                                            </h2>
                                        </div>
                                        <Link
                                            href="/noticias"
                                            className="inline-flex items-center gap-1.5 text-sm font-extrabold text-upel-blue hover:text-upel-navy"
                                        >
                                            Ver todas
                                            <ArrowRight
                                                className="size-4"
                                                aria-hidden="true"
                                            />
                                        </Link>
                                    </div>

                                    <div className="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                                        {related.map((item, index) => (
                                            <Reveal
                                                key={item.id}
                                                delay={index * 70}
                                            >
                                                <NewsCard item={item} />
                                            </Reveal>
                                        ))}
                                    </div>
                                </div>
                            </section>
                        ) : null}
                    </main>

                    <Footer onLoginClick={() => router.visit('/login')} />
                </LandingErrorBoundary>
            </div>
        </>
    );
}
