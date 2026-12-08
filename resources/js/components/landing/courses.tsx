import { useMemo, useState } from 'react';
import {
    Brain,
    ClipboardCheck,
    Clock3,
    HeartPulse,
    Mic2,
    MonitorPlay,
    Sparkles,
    Timer,
    type LucideIcon,
} from 'lucide-react';
import { cn } from '@/lib/utils';
import type { Course, CourseIcon } from '@/data/courses';
import { Reveal } from '@/components/landing/reveal';
import { SectionHeading } from '@/components/landing/ui/section-heading';

const courseIcons: Record<CourseIcon, LucideIcon> = {
    monitor: MonitorPlay,
    brain: Brain,
    checklist: ClipboardCheck,
    mic: Mic2,
    sparkles: Sparkles,
    heart: HeartPulse,
};

type AudienceFilter = 'all' | 'profesionales_no_docentes' | 'docente' | 'publico';

const filters: { value: AudienceFilter; label: string }[] = [
    { value: 'all', label: 'Todos' },
    { value: 'profesionales_no_docentes', label: 'Profesionales No Docentes' },
    { value: 'docente', label: 'Exclusivo Docentes' },
    { value: 'publico', label: 'Todo Público' },
];

/**
 * EN: Continuing-education section with quick audience filter.
 * ES: Sección de formación continua con filtro rápido por público.
 *
 * EN: When a campus is selected and it has no offers, an institutional empty
 * state is shown instead of any fallback content.
 * ES: Cuando hay una sede seleccionada y no tiene ofertas, se muestra un
 * estado vacío institucional en lugar de contenido de respaldo.
 */
export function Courses({
    courses,
    hasSelectedCampus = false,
}: {
    courses: Course[];
    hasSelectedCampus?: boolean;
}) {
    const [filter, setFilter] = useState<AudienceFilter>('all');

    const visible = useMemo(
        () =>
            filter === 'all'
                ? courses
                : courses.filter((course) => course.audience === filter),
        [courses, filter],
    );

    return (
        <section
            id="cursos"
            className="scroll-mt-24 bg-white py-20 sm:py-24 lg:py-28"
        >
            <div className="mx-auto w-full max-w-[1280px] px-4 sm:px-6 lg:px-8">
                <Reveal>
                    <SectionHeading
                        eyebrow="Formación continua"
                        title="Cursos y talleres para crecer profesionalmente"
                        description="Programas cortos, prácticos y certificados por la UPEL. Actualiza tus competencias con el respaldo de una institución de referencia en educación."
                        className="mx-auto max-w-3xl text-center"
                    />

                    <div className="mt-8 flex flex-wrap items-center justify-center gap-2">
                        {courses.length === 0
                            ? null
                            : filters.map((item) => (
                                  <button
                                      key={item.value}
                                      type="button"
                                      onClick={() => setFilter(item.value)}
                                      className={cn(
                                          'rounded-full border px-4 py-2 text-sm font-medium transition',
                                          filter === item.value
                                              ? 'border-upel-blue bg-upel-blue text-white shadow-sm'
                                              : 'border-slate-200 bg-white text-slate-600 hover:border-upel-blue/30 hover:text-upel-blue',
                                      )}
                                  >
                                      {item.label}
                                  </button>
                              ))}
                    </div>
                </Reveal>

                {visible.length === 0 ? (
                    <p className="mt-10 rounded-2xl border border-dashed border-upel-mist bg-white px-6 py-10 text-center text-sm font-semibold text-slate-500">
                        {hasSelectedCampus
                            ? 'No hay cursos ni talleres disponibles para esta sede.'
                            : 'No hay ofertas disponibles para este filtro.'}
                    </p>
                ) : (
                    <div className="mt-12 grid gap-8 md:grid-cols-2 xl:grid-cols-3">
                        {visible.map((course, index) => {
                            const Icon = courseIcons[course.icon] ?? MonitorPlay;
                            const number = String(course.number).padStart(2, '0');

                            return (
                                <Reveal
                                    key={course.id}
                                    delay={index * 90}
                                    className="h-full"
                                >
                                    <article className="group flex h-full flex-col overflow-hidden rounded-[1.75rem] border border-slate-200/80 bg-white shadow-[0_10px_40px_-24px_rgba(10,37,64,0.35)] transition duration-300 hover:-translate-y-1.5 hover:shadow-[0_24px_60px_-24px_rgba(10,37,64,0.4)]">
                                        <div
                                            className="relative flex min-h-[190px] items-end overflow-hidden p-6"
                                            style={{
                                                backgroundImage: course.image_url
                                                    ? `linear-gradient(180deg, rgba(10,37,64,0.08), rgba(10,37,64,0.72)), url(${course.image_url})`
                                                    : course.gradient,
                                                backgroundPosition: 'center',
                                                backgroundSize: 'cover',
                                            }}
                                        >
                                            <div
                                                className="pointer-events-none absolute inset-0 opacity-20"
                                                style={{
                                                    backgroundImage:
                                                        'radial-gradient(circle at 1px 1px, white 1px, transparent 0)',
                                                    backgroundSize: '18px 18px',
                                                }}
                                            />
                                            <div className="pointer-events-none absolute -top-8 -right-4 font-display text-[8rem] leading-none font-bold text-white/10 select-none">
                                                {number}
                                            </div>
                                            <div className="relative flex w-full items-end justify-between gap-4">
                                                <div className="flex size-14 items-center justify-center rounded-2xl bg-white/15 text-white ring-1 ring-white/25 backdrop-blur-sm">
                                                    <Icon className="size-7" />
                                                </div>
                                                <div className="flex flex-wrap justify-end gap-2">
                                                    <span className="rounded-full bg-white/15 px-3 py-1 text-[11px] font-semibold tracking-[0.12em] text-white uppercase ring-1 ring-white/20 backdrop-blur-sm">
                                                        {course.category_label}
                                                    </span>
                                                    <span className="rounded-full bg-white/15 px-3 py-1 text-[11px] font-semibold tracking-[0.12em] text-white uppercase ring-1 ring-white/20 backdrop-blur-sm">
                                                        {course.modality}
                                                    </span>
                                                </div>
                                            </div>
                                        </div>

                                        <div className="flex flex-1 flex-col p-6">
                                            <div className="mb-3 flex flex-wrap gap-2">
                                                <span className="inline-flex rounded-full bg-upel-blue/8 px-2.5 py-1 text-[11px] font-semibold text-upel-blue">
                                                    {course.audience_requirement}
                                                </span>
                                                <span className="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-medium text-slate-600">
                                                    {course.vicerrectorado_label}
                                                </span>
                                            </div>
                                            <p className="text-xs font-semibold tracking-[0.18em] text-upel-gold uppercase">
                                                Formación UPEL
                                            </p>
                                            <h3 className="mt-2 font-display text-[1.6rem] leading-tight font-semibold text-upel-blue">
                                                {course.name}
                                            </h3>
                                            <p className="mt-3 flex-1 text-sm leading-7 text-slate-600">
                                                {course.description}
                                            </p>

                                            <div className="mt-6 flex flex-wrap items-center gap-x-5 gap-y-2 border-t border-slate-100 pt-5 text-sm text-slate-500">
                                                <span className="inline-flex items-center gap-2">
                                                    <Clock3 className="size-4 text-upel-gold" />
                                                    {course.duration}
                                                </span>
                                                <span className="inline-flex items-center gap-2">
                                                    <Timer className="size-4 text-upel-gold" />
                                                    {course.hours} horas académicas
                                                </span>
                                            </div>

                                            <div className="mt-5 flex items-center justify-between gap-4">
                                                <span className="text-xs font-semibold tracking-[0.16em] text-slate-400 uppercase">
                                                    Costo / Inversión
                                                </span>
                                                <span
                                                    className={cn(
                                                        'rounded-full px-3 py-1 text-xs font-semibold',
                                                        course.price.toLowerCase() === 'certificado'
                                                            ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200'
                                                            : 'bg-upel-cream text-upel-blue ring-1 ring-upel-gold/25',
                                                    )}
                                                >
                                                    {course.price}
                                                </span>
                                            </div>
                                        </div>
                                    </article>
                                </Reveal>
                            );
                        })}
                    </div>
                )}
            </div>
        </section>
    );
}
