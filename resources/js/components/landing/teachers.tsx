import { useCallback, useEffect, useState } from 'react';
import { ArrowLeft, ArrowRight } from 'lucide-react';
import type { LandingTeacher } from '@/data/teachers';
import { useInitials } from '@/hooks/use-initials';
import { cn } from '@/lib/utils';
import { Reveal } from '@/components/landing/reveal';
import { SectionHeading } from '@/components/landing/ui/section-heading';

/** Cantidad de tarjetas visibles según el ancho de pantalla. */
function getItemsPerView(width: number): number {
    if (width < 640) {
        return 1;
    }

    if (width < 768) {
        return 2;
    }

    if (width < 1024) {
        return 3;
    }

    if (width < 1280) {
        return 4;
    }

    return 5;
}

/**
 * Claustro docente registrado en la base de datos. Cada tarjeta muestra la
 * fotografía tipo carnet que el profesor carga desde su portal.
 *
 * EN: When a campus is selected and it has no professors, an institutional
 * empty state is shown.
 * ES: Cuando hay una sede seleccionada y no tiene docentes, se muestra un
 * estado vacío institucional.
 */
export function Teachers({
    teachers,
    hasSelectedCampus = false,
}: {
    teachers: LandingTeacher[];
    hasSelectedCampus?: boolean;
}) {
    const [page, setPage] = useState(0);
    const [itemsPerView, setItemsPerView] = useState(5);
    const getInitials = useInitials();

    useEffect(() => {
        const update = () =>
            setItemsPerView(getItemsPerView(window.innerWidth));

        update();
        window.addEventListener('resize', update);

        return () => window.removeEventListener('resize', update);
    }, []);

    const pageCount = Math.max(1, Math.ceil(teachers.length / itemsPerView));

    useEffect(() => {
        setPage(0);
    }, [itemsPerView, teachers.length]);

    const next = useCallback(() => {
        setPage((current) => (current + 1) % pageCount);
    }, [pageCount]);

    const previous = useCallback(() => {
        setPage((current) => (current - 1 + pageCount) % pageCount);
    }, [pageCount]);

    return (
        <section
            id="profesores"
            className="scroll-mt-24 bg-upel-cloud py-20 sm:py-24 lg:py-28"
        >
            <div className="mx-auto w-full max-w-[1280px] px-4 sm:px-6 lg:px-8">
                <Reveal>
                    <div className="flex flex-col items-start justify-between gap-6 sm:flex-row sm:items-end">
                        <SectionHeading
                            align="left"
                            eyebrow="Nuestro claustro"
                            title="Profesionales que inspiran"
                            description="Un equipo multidisciplinario de doctores, magísteres y especialistas comprometidos con la formación de la próxima generación de educadores."
                            className="max-w-2xl"
                        />

                        {teachers.length > itemsPerView ? (
                            <div className="flex shrink-0 items-center gap-2">
                                <button
                                    type="button"
                                    onClick={previous}
                                    aria-label="Profesores anteriores"
                                    className="inline-flex size-11 items-center justify-center rounded-full border border-upel-mist bg-white text-upel-navy transition-colors hover:border-upel-navy/25 hover:bg-upel-cloud"
                                >
                                    <ArrowLeft
                                        className="size-4"
                                        aria-hidden="true"
                                    />
                                </button>
                                <button
                                    type="button"
                                    onClick={next}
                                    aria-label="Siguientes profesores"
                                    className="inline-flex size-11 items-center justify-center rounded-full border border-upel-mist bg-white text-upel-navy transition-colors hover:border-upel-navy/25 hover:bg-upel-cloud"
                                >
                                    <ArrowRight
                                        className="size-4"
                                        aria-hidden="true"
                                    />
                                </button>
                            </div>
                        ) : null}
                    </div>
                </Reveal>

                {teachers.length === 0 ? (
                    <Reveal delay={80}>
                        <p className="mt-10 rounded-2xl border border-dashed border-upel-mist bg-white px-6 py-10 text-center text-sm font-semibold text-upel-slate">
                            {hasSelectedCampus
                                ? 'No hay docentes registrados para esta sede.'
                                : 'El claustro docente se publicará al registrar los perfiles de los profesores.'}
                        </p>
                    </Reveal>
                ) : (
                    <>
                        <Reveal delay={80}>
                            <div
                                className="mt-10 overflow-hidden outline-none"
                                tabIndex={0}
                                aria-roledescription="carrusel"
                                aria-label="Slider de profesores"
                                onKeyDown={(event) => {
                                    if (event.key === 'ArrowRight') {
                                        event.preventDefault();
                                        next();
                                    }

                                    if (event.key === 'ArrowLeft') {
                                        event.preventDefault();
                                        previous();
                                    }
                                }}
                            >
                                <div
                                    className="-mx-2.5 flex transition-transform duration-500 ease-out"
                                    style={{
                                        transform: `translateX(-${page * 100}%)`,
                                    }}
                                >
                                    {teachers.map((teacher) => (
                                        <div
                                            key={teacher.id}
                                            className="w-full shrink-0 px-2.5 sm:w-1/2 md:w-1/3 lg:w-1/4 xl:w-1/5"
                                        >
                                            <article className="group flex h-full flex-col items-center rounded-[20px] border border-upel-mist bg-white p-5 text-center shadow-[0_8px_24px_-20px_rgba(10,37,64,0.3)] transition-all duration-300 hover:-translate-y-1 hover:border-upel-gold/35 hover:shadow-[0_24px_44px_-26px_rgba(10,37,64,0.35)]">
                                                <div className="relative">
                                                    {teacher.avatar_url ? (
                                                        <img
                                                            src={
                                                                teacher.avatar_url
                                                            }
                                                            alt={`Fotografía de ${teacher.name}`}
                                                            loading="lazy"
                                                            className="size-24 rounded-full object-cover ring-4 ring-upel-cloud transition-transform duration-300 group-hover:scale-105"
                                                        />
                                                    ) : (
                                                        <span
                                                            className="flex size-24 items-center justify-center rounded-full bg-upel-navy text-2xl font-extrabold text-upel-gold ring-4 ring-upel-cloud transition-transform duration-300 group-hover:scale-105"
                                                            aria-hidden="true"
                                                        >
                                                            {getInitials(
                                                                teacher.name,
                                                            )}
                                                        </span>
                                                    )}
                                                    <span
                                                        className="absolute right-1 bottom-1 size-3.5 rounded-full border-2 border-white bg-upel-green"
                                                        aria-label="Disponible"
                                                    />
                                                </div>

                                                <h3 className="mt-4 text-[0.92rem] leading-tight font-extrabold text-upel-navy">
                                                    {teacher.name}
                                                </h3>
                                                <p className="mt-1 text-[0.65rem] font-extrabold tracking-wide text-upel-gold uppercase">
                                                    {teacher.role}
                                                </p>
                                                <p className="mt-2 flex-1 text-[0.72rem] leading-relaxed text-upel-slate">
                                                    {teacher.bio}
                                                </p>
                                            </article>
                                        </div>
                                    ))}
                                </div>
                            </div>
                        </Reveal>

                        {pageCount > 1 ? (
                            <div className="mt-8 flex items-center justify-center gap-2">
                                {Array.from({ length: pageCount }).map(
                                    (_, pageIndex) => (
                                        <button
                                            key={pageIndex}
                                            type="button"
                                            onClick={() => setPage(pageIndex)}
                                            aria-label={`Ir a la página ${pageIndex + 1} de profesores`}
                                            aria-current={page === pageIndex}
                                            className={cn(
                                                'h-2 rounded-full transition-all duration-300',
                                                page === pageIndex
                                                    ? 'w-9 bg-upel-gold'
                                                    : 'w-2 bg-upel-navy/15 hover:bg-upel-navy/30',
                                            )}
                                        />
                                    ),
                                )}
                            </div>
                        ) : null}
                    </>
                )}
            </div>
        </section>
    );
}
