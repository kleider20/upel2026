import { useState } from 'react';
import { Link } from '@inertiajs/react';
import {
    AlertTriangle,
    BookOpen,
    ChevronRight,
    Search,
    UserRound,
} from 'lucide-react';
import { ToneBadge, type Tone } from '@/components/portal/tone-badge';
import type { StudentDashboardProps } from '@/types/student';

export function MySubjects({ subjects }: StudentDashboardProps) {
    const [periodFilter, setPeriodFilter] = useState<string>('todos');
    const [search, setSearch] = useState('');

    const periods = Array.from(
        new Set(subjects.map((item) => item.curriculum_period).filter(Boolean)),
    ).sort((a, b) => (a as number) - (b as number));

    const suspendedSubjects = subjects.filter(
        (item) => item.status === 'reprobado' && item.attempts >= 3,
    );

    const filtered = subjects.filter((item) => {
        const matchesPeriod =
            periodFilter === 'todos' ||
            String(item.curriculum_period) === periodFilter;
        const matchesSearch =
            !search ||
            (item.subject?.toLowerCase() || '').includes(
                search.toLowerCase(),
            ) ||
            (item.code?.toLowerCase() || '').includes(search.toLowerCase()) ||
            (item.professor?.toLowerCase() || '').includes(
                search.toLowerCase(),
            );

        return matchesPeriod && matchesSearch;
    });

    return (
        <div className="space-y-6">
            {suspendedSubjects.length > 0 ? (
                <div className="flex items-start gap-3 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 dark:border-red-500/25 dark:bg-red-500/10">
                    <AlertTriangle
                        className="mt-0.5 h-5 w-5 shrink-0 text-red-600"
                        aria-hidden="true"
                    />
                    <div>
                        <p className="text-sm font-extrabold text-red-800 dark:text-red-200">
                            Inscripciones suspendidas
                        </p>
                        <p className="mt-1 text-xs font-semibold text-red-700 dark:text-red-200">
                            Has reprobado la o las materias:{' '}
                            {suspendedSubjects
                                .map((item) => item.subject)
                                .join(', ')}
                            . Debes dirigirte a control de estudios.
                        </p>
                    </div>
                </div>
            ) : null}

            <div className="flex flex-col justify-between gap-4 rounded-2xl border border-border/80 bg-white p-6 shadow-sm sm:flex-row sm:items-center dark:bg-card">
                <div>
                    <p className="text-[0.66rem] font-extrabold tracking-[0.16em] text-upel-blue uppercase">
                        Expediente académico
                    </p>
                    <h2 className="mt-1 font-display text-xl font-bold text-upel-navy dark:text-foreground">
                        Mis Materias Inscritas ({subjects.length})
                    </h2>
                    <p className="mt-1 text-xs text-muted-foreground">
                        Materias de tu horario publicado con el docente asignado
                        a cada una.
                    </p>
                </div>

                <div className="flex flex-wrap items-center gap-3">
                    <div className="relative">
                        <Search className="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                        <input
                            type="text"
                            placeholder="Buscar materia o profesor..."
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            className="h-10 w-full rounded-xl border border-border bg-upel-cloud/50 pr-4 pl-9 text-xs font-semibold text-upel-navy placeholder:text-muted-foreground focus:border-upel-blue focus:bg-white focus:outline-none sm:w-64 dark:bg-muted/50 dark:text-foreground"
                        />
                    </div>

                    <select
                        value={periodFilter}
                        onChange={(e) => setPeriodFilter(e.target.value)}
                        className="h-10 rounded-xl border border-border bg-upel-cloud/50 px-3 text-xs font-bold text-upel-navy focus:border-upel-blue focus:outline-none dark:bg-muted/50 dark:text-foreground"
                    >
                        <option value="todos">Todos los períodos</option>
                        {periods.map((period) => (
                            <option key={period} value={String(period)}>
                                Período {period}
                            </option>
                        ))}
                    </select>
                </div>
            </div>

            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                {filtered.length === 0 ? (
                    <div className="col-span-full rounded-2xl border border-border bg-white p-12 text-center dark:bg-card">
                        <BookOpen className="mx-auto h-10 w-10 text-muted-foreground/50" />
                        <p className="mt-3 text-sm font-bold text-upel-navy dark:text-foreground">
                            No se encontraron materias
                        </p>
                        <p className="mt-1 text-xs text-muted-foreground">
                            Ajusta los filtros o espera a que tu horario esté
                            publicado.
                        </p>
                    </div>
                ) : (
                    filtered.map((item) => (
                        <div
                            key={item.id}
                            className="group relative flex flex-col justify-between rounded-2xl border border-border/80 bg-white p-6 shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-md dark:bg-card"
                        >
                            <div>
                                <div className="flex items-start justify-between gap-3">
                                    <span className="rounded-lg bg-upel-cloud px-2.5 py-1 text-[0.65rem] font-extrabold text-upel-navy ring-1 ring-border dark:bg-muted dark:text-muted-foreground">
                                        {item.code}
                                    </span>
                                    <ToneBadge tone={item.status_tone as Tone}>
                                        {item.status_label}
                                    </ToneBadge>
                                </div>

                                <h3 className="mt-3.5 font-display text-base font-bold text-upel-navy dark:text-foreground">
                                    {item.subject}
                                </h3>

                                {item.status === 'reprobado' &&
                                item.attempts >= 2 ? (
                                    <span className="mt-2 inline-flex rounded-full bg-red-100 px-2 py-0.5 text-[0.6rem] font-extrabold text-red-700 uppercase ring-1 ring-red-200 ring-inset dark:bg-red-500/15 dark:text-red-300 dark:ring-red-500/25">
                                        Reprobada {item.attempts}.ª vez
                                    </span>
                                ) : null}

                                <div className="mt-3 space-y-2 border-t border-border/60 pt-3 text-xs text-muted-foreground">
                                    <div className="flex items-center justify-between">
                                        <span>Período del pénsum:</span>
                                        <span className="font-bold text-upel-navy dark:text-foreground">
                                            {item.curriculum_period}°
                                        </span>
                                    </div>
                                    <div className="flex items-center justify-between">
                                        <span>Unidades de Crédito:</span>
                                        <span className="font-bold text-upel-navy dark:text-foreground">
                                            {item.credits ?? 3} U.C.
                                        </span>
                                    </div>
                                    <div className="flex items-center justify-between">
                                        <span>Modalidad:</span>
                                        <span className="font-bold text-upel-blue">
                                            {item.modality ?? 'Online'}
                                        </span>
                                    </div>
                                    <div className="flex items-center justify-between">
                                        <span>Período académico:</span>
                                        <span className="font-bold text-upel-navy dark:text-foreground">
                                            {item.period ?? '2026-II'}
                                        </span>
                                    </div>
                                    {item.attempts > 0 ? (
                                        <div className="flex items-center justify-between">
                                            <span>Veces reprobada:</span>
                                            <span className="font-bold text-red-600">
                                                {item.attempts}
                                            </span>
                                        </div>
                                    ) : null}
                                </div>
                            </div>

                            <div className="mt-5 flex items-center gap-3 border-t border-border pt-4">
                                <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-upel-navy/10 text-upel-navy dark:bg-muted dark:text-foreground">
                                    <UserRound className="h-4 w-4" />
                                </div>
                                <div className="min-w-0 flex-1">
                                    <p className="text-[0.62rem] font-bold text-muted-foreground uppercase">
                                        Profesor
                                    </p>
                                    {item.professor_url ? (
                                        <Link
                                            href={item.professor_url}
                                            className="group/professor inline-flex max-w-full items-center gap-1 text-xs font-bold text-upel-blue hover:text-upel-navy hover:underline dark:hover:text-foreground"
                                        >
                                            <span className="truncate">
                                                {item.professor}
                                            </span>
                                            <ChevronRight className="h-3.5 w-3.5 shrink-0 transition-transform group-hover/professor:translate-x-0.5" />
                                        </Link>
                                    ) : (
                                        <p className="truncate text-xs font-bold text-upel-navy dark:text-foreground">
                                            {item.professor ?? 'Por asignar'}
                                        </p>
                                    )}
                                </div>
                            </div>
                        </div>
                    ))
                )}
            </div>
        </div>
    );
}
