import { useState, type FormEvent } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowRight,
    CalendarDays,
    Filter,
    Lock,
    Newspaper,
    X,
} from 'lucide-react';
import { NewsArt } from '@/components/landing/brand';
import { Footer } from '@/components/landing/footer';
import { LandingErrorBoundary } from '@/components/landing/landing-error-boundary';
import { NewsCard } from '@/components/landing/news';
import { Navbar } from '@/components/landing/navbar';
import { Pagination, type PaginationLink } from '@/components/pagination';
import type { NewsItem } from '@/data/news';
import type { PreEnrollmentStatus } from '@/lib/pre-enrollment';
import { index as newsIndex } from '@/routes/news';

type PaginatedNews = {
    data: NewsItem[];
    links: PaginationLink[];
    from: number | null;
    to: number | null;
    total: number;
    current_page: number;
    last_page: number;
};

type Option = {
    value: number;
    label: string;
};

type Props = {
    canRegister: boolean;
    preEnrollmentOpensAt: string;
    preEnrollmentClosesAt: string;
    preEnrollmentStatus: PreEnrollmentStatus;
    posts: PaginatedNews;
    filters: {
        month: number | null;
        year: number | null;
    };
    months: Option[];
    years: number[];
    shows_private: boolean;
};

/**
 * Listado público de noticias con filtros por mes y año y paginación.
 */
export default function LandingNewsIndex({
    canRegister,
    preEnrollmentOpensAt,
    preEnrollmentClosesAt,
    preEnrollmentStatus,
    posts,
    filters,
    months,
    years,
    shows_private,
}: Props) {
    const [month, setMonth] = useState(
        filters.month !== null ? String(filters.month) : '',
    );
    const [year, setYear] = useState(
        filters.year !== null ? String(filters.year) : '',
    );

    const hasFilters = month !== '' || year !== '';

    const applyFilters = (nextMonth: string, nextYear: string) => {
        const params: Record<string, string> = {};

        if (nextMonth !== '') {
            params.month = nextMonth;
        }

        if (nextYear !== '') {
            params.year = nextYear;
        }

        router.get(newsIndex.url(), params, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const submitFilters = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        applyFilters(month, year);
    };

    const clearFilters = () => {
        setMonth('');
        setYear('');
        applyFilters('', '');
    };

    return (
        <>
            <Head title="Noticias y novedades - UPEL">
                <meta
                    name="description"
                    content="Todas las noticias y novedades de la Universidad Pedagógica Experimental Libertador: academia, investigación, extensión y vida universitaria."
                />
                <meta property="og:type" content="website" />
                <meta property="og:site_name" content="UPEL" />
                <meta
                    property="og:title"
                    content="Noticias y novedades - UPEL"
                />
                <meta
                    property="og:description"
                    content="Actualidad académica, científica y comunitaria de la UPEL."
                />
                <meta property="og:locale" content="es_VE" />
            </Head>

            <div className="landing-page min-h-screen bg-upel-cloud/40">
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
                            className="relative overflow-hidden pt-[110px] pb-16 text-white"
                            style={{
                                backgroundImage:
                                    'linear-gradient(135deg, #0a2540 0%, #1e5fa8 100%)',
                            }}
                        >
                            <NewsArt />

                            <div className="relative mx-auto w-full max-w-[1280px] px-4 sm:px-6 lg:px-8">
                                <Link
                                    href="/"
                                    className="inline-flex items-center gap-2 text-[0.72rem] font-bold text-white/75 transition-colors hover:text-white"
                                >
                                    <ArrowLeft
                                        className="size-3.5"
                                        aria-hidden="true"
                                    />
                                    Volver al inicio
                                </Link>

                                <p className="mt-8 text-[0.7rem] font-extrabold tracking-[0.2em] text-upel-gold-light uppercase">
                                    Actualidad UPEL
                                </p>
                                <h1 className="mt-2 font-display text-3xl leading-tight font-bold sm:text-4xl lg:text-5xl">
                                    Noticias y novedades
                                </h1>
                                <p className="mt-4 max-w-2xl text-sm leading-relaxed text-white/80 sm:text-base">
                                    Conoce los avances académicos, científicos y
                                    comunitarios de nuestra universidad.
                                </p>
                            </div>
                        </section>

                        <section className="relative z-10 mx-auto -mt-8 w-full max-w-[1280px] px-4 sm:px-6 lg:px-8">
                            <form
                                onSubmit={submitFilters}
                                className="flex flex-col gap-3 rounded-2xl border border-upel-mist bg-white p-4 shadow-[0_18px_40px_-32px_rgba(10,37,64,0.45)] sm:flex-row sm:items-end"
                            >
                                <div className="flex-1 sm:max-w-[240px]">
                                    <label
                                        htmlFor="news-month"
                                        className="mb-1.5 block text-[0.66rem] font-bold tracking-wide text-upel-slate uppercase"
                                    >
                                        Mes
                                    </label>
                                    <select
                                        id="news-month"
                                        value={month}
                                        onChange={(event) =>
                                            setMonth(event.target.value)
                                        }
                                        className="h-10 w-full rounded-xl border border-upel-mist bg-upel-cloud/50 px-3 text-xs font-semibold text-upel-navy focus:border-upel-blue focus:bg-white focus:outline-none"
                                    >
                                        <option value="">
                                            Todos los meses
                                        </option>
                                        {months.map((option) => (
                                            <option
                                                key={option.value}
                                                value={option.value}
                                            >
                                                {option.label}
                                            </option>
                                        ))}
                                    </select>
                                </div>

                                <div className="flex-1 sm:max-w-[200px]">
                                    <label
                                        htmlFor="news-year"
                                        className="mb-1.5 block text-[0.66rem] font-bold tracking-wide text-upel-slate uppercase"
                                    >
                                        Año
                                    </label>
                                    <select
                                        id="news-year"
                                        value={year}
                                        onChange={(event) =>
                                            setYear(event.target.value)
                                        }
                                        className="h-10 w-full rounded-xl border border-upel-mist bg-upel-cloud/50 px-3 text-xs font-semibold text-upel-navy focus:border-upel-blue focus:bg-white focus:outline-none"
                                    >
                                        <option value="">Todos los años</option>
                                        {years.map((option) => (
                                            <option key={option} value={option}>
                                                {option}
                                            </option>
                                        ))}
                                    </select>
                                </div>

                                <div className="flex items-center gap-2 sm:ml-auto">
                                    <button
                                        type="submit"
                                        className="inline-flex h-10 items-center justify-center gap-2 rounded-xl bg-upel-navy px-4 text-xs font-bold text-white transition-colors hover:bg-upel-navy-800"
                                    >
                                        <Filter
                                            className="size-3.5"
                                            aria-hidden="true"
                                        />
                                        Filtrar
                                    </button>
                                    {hasFilters ? (
                                        <button
                                            type="button"
                                            onClick={clearFilters}
                                            className="inline-flex h-10 items-center justify-center gap-1.5 rounded-xl border border-upel-mist px-3 text-xs font-bold text-upel-slate transition-colors hover:bg-upel-cloud hover:text-upel-navy"
                                        >
                                            <X
                                                className="size-3.5"
                                                aria-hidden="true"
                                            />
                                            Limpiar
                                        </button>
                                    ) : null}
                                </div>
                            </form>
                        </section>

                        <section className="mx-auto w-full max-w-[1280px] px-4 py-10 sm:px-6 lg:px-8">
                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <p className="flex items-center gap-2 text-xs font-semibold text-upel-slate">
                                    <CalendarDays
                                        className="size-4 text-upel-blue"
                                        aria-hidden="true"
                                    />
                                    {posts.total === 0
                                        ? 'Sin noticias'
                                        : `Mostrando ${posts.from ?? 0}–${posts.to ?? 0} de ${posts.total} noticias`}
                                </p>
                                <span className="rounded-full bg-white px-3 py-1 text-[0.65rem] font-bold text-upel-slate ring-1 ring-upel-mist">
                                    Página {posts.current_page} de{' '}
                                    {Math.max(1, posts.last_page)}
                                </span>
                            </div>

                            {shows_private ? (
                                <p className="mt-4 inline-flex items-center gap-2 rounded-xl bg-upel-navy/5 px-3 py-2 text-[0.68rem] font-semibold text-upel-navy">
                                    <Lock
                                        className="size-3.5"
                                        aria-hidden="true"
                                    />
                                    También estás viendo las noticias privadas
                                    del campus.
                                </p>
                            ) : null}

                            {posts.data.length === 0 ? (
                                <div className="mt-8 flex flex-col items-center justify-center rounded-2xl border border-upel-mist bg-white px-6 py-16 text-center">
                                    <Newspaper
                                        className="size-10 text-upel-blue/60"
                                        aria-hidden="true"
                                    />
                                    <h2 className="mt-4 font-display text-xl font-bold text-upel-navy">
                                        No hay noticias para este filtro
                                    </h2>
                                    <p className="mt-2 max-w-md text-sm text-upel-slate">
                                        Prueba con otro mes o año, o vuelve a
                                        ver todas las noticias publicadas.
                                    </p>
                                    {hasFilters ? (
                                        <button
                                            type="button"
                                            onClick={clearFilters}
                                            className="mt-5 inline-flex items-center gap-2 rounded-xl bg-upel-navy px-4 py-2.5 text-xs font-bold text-white transition-colors hover:bg-upel-navy-800"
                                        >
                                            Ver todas las noticias
                                            <ArrowRight
                                                className="size-3.5"
                                                aria-hidden="true"
                                            />
                                        </button>
                                    ) : null}
                                </div>
                            ) : (
                                <div className="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                                    {posts.data.map((item) => (
                                        <NewsCard key={item.id} item={item} />
                                    ))}
                                </div>
                            )}

                            <Pagination
                                links={posts.links}
                                ariaLabel="Paginación de noticias"
                                className="mt-10"
                            />
                        </section>
                    </main>

                    <Footer onLoginClick={() => router.visit('/login')} />
                </LandingErrorBoundary>
            </div>
        </>
    );
}
