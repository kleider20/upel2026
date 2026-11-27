import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, GraduationCap, Pencil, Plus, Trash2 } from 'lucide-react';
import { EmptyState } from '@/components/portal/empty-state';
import { PageHeader } from '@/components/portal/page-header';
import {
    ToneBadge,
    type Tone,
    toneClasses,
} from '@/components/portal/tone-badge';
import { cn } from '@/lib/utils';
import { dashboard as adminDashboard } from '@/routes/admin';
import { create as coursesCreate } from '@/routes/admin/courses';

type CourseRow = {
    id: number;
    name: string;
    description: string;
    modality_label: string;
    duration_weeks: number;
    workload_hours: number;
    price: string;
    audience_label: string;
    color: string;
    image_url: string | null;
    is_active: boolean;
    edit_url: string;
    delete_url: string;
};

type Stat = {
    label: string;
    value: string;
    tone: string;
};

type Props = {
    courses: CourseRow[];
    stats: Stat[];
    can_manage: boolean;
};

/**
 * Listado de cursos y talleres de formación continua.
 */
export default function AdminCoursesIndex({
    courses,
    stats,
    can_manage,
}: Props) {
    const deleteCourse = (course: CourseRow) => {
        const confirmed = window.confirm(
            `¿Eliminar "${course.name}"? El curso dejará de mostrarse en la landing.`,
        );

        if (confirmed) {
            router.delete(course.delete_url, { preserveScroll: true });
        }
    };

    return (
        <>
            <Head title="Cursos y talleres" />

            <div className="space-y-6">
                <PageHeader
                    eyebrow="Contenido de la landing"
                    title="Cursos y talleres"
                    description="Gestiona la sección de formación continua: modalidad, duración, carga horaria e inversión de cada curso o taller."
                    actions={
                        <div className="flex flex-wrap items-center gap-2">
                            {can_manage && (
                                <Link
                                    href={coursesCreate()}
                                    className="inline-flex items-center gap-2 rounded-xl bg-upel-navy px-4 py-2.5 text-xs font-bold text-white transition-colors hover:bg-upel-navy-800"
                                >
                                    <Plus className="h-3.5 w-3.5" />
                                    Nuevo curso
                                </Link>
                            )}
                            <Link
                                href={adminDashboard()}
                                className="inline-flex items-center gap-2 rounded-xl border border-border bg-white px-4 py-2.5 text-xs font-bold text-upel-navy transition-colors hover:bg-upel-cloud dark:bg-card dark:text-foreground"
                            >
                                <ArrowLeft className="h-4 w-4" />
                                Volver al panel
                            </Link>
                        </div>
                    }
                />

                <section className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    {stats.map((stat) => (
                        <div
                            key={stat.label}
                            className="rounded-2xl border border-border/70 bg-white p-5 shadow-sm dark:bg-card"
                        >
                            <p className="text-[0.66rem] font-bold tracking-[0.14em] text-muted-foreground uppercase">
                                {stat.label}
                            </p>
                            <p className="mt-2 font-display text-2xl leading-none font-bold text-upel-navy dark:text-foreground">
                                {stat.value}
                            </p>
                            <span
                                className={cn(
                                    'mt-3 inline-flex h-1.5 w-10 rounded-full',
                                    toneClasses[stat.tone as Tone] ??
                                        toneClasses.blue,
                                )}
                                aria-hidden="true"
                            />
                        </div>
                    ))}
                </section>

                <section className="overflow-hidden rounded-2xl border border-border/70 bg-white shadow-sm dark:bg-card">
                    <div className="flex flex-wrap items-center justify-between gap-3 border-b border-border px-5 py-4">
                        <div>
                            <h2 className="text-sm font-extrabold text-upel-navy dark:text-foreground">
                                Formación continua publicada
                            </h2>
                            <p className="mt-1 text-xs text-muted-foreground">
                                Se muestran del más nuevo al más antiguo. Solo
                                los de todo público aparecen en la landing; los
                                de postgrado y docentes se ofertan en el portal
                                del graduado.
                            </p>
                        </div>
                        <span className="rounded-full bg-upel-cloud px-3 py-1 text-[0.65rem] font-bold text-muted-foreground ring-1 ring-border dark:bg-muted">
                            {courses.length} registros
                        </span>
                    </div>

                    {courses.length === 0 ? (
                        <div className="p-5">
                            <EmptyState
                                icon={GraduationCap}
                                title="Sin cursos ni talleres"
                                description="Crea el primer curso para mostrarlo en la landing."
                            />
                        </div>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[900px] border-collapse text-left text-sm">
                                <thead>
                                    <tr className="bg-upel-cloud/70 dark:bg-muted/50">
                                        {[
                                            'Curso',
                                            'Modalidad',
                                            'Duración',
                                            'Carga',
                                            'Inversión',
                                            'Dirigido a',
                                            'Estado',
                                            'Acciones',
                                        ].map((label) => (
                                            <th
                                                key={label}
                                                scope="col"
                                                className="px-5 py-2.5 text-[0.6rem] font-bold tracking-[0.12em] whitespace-nowrap text-muted-foreground uppercase"
                                            >
                                                {label}
                                            </th>
                                        ))}
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-border">
                                    {courses.map((course) => (
                                        <tr
                                            key={course.id}
                                            className="transition-colors hover:bg-upel-cloud/50 dark:hover:bg-muted/30"
                                        >
                                            <td className="max-w-[280px] px-5 py-3.5">
                                                <p className="text-xs font-bold text-upel-navy dark:text-foreground">
                                                    {course.name}
                                                </p>
                                                <p className="mt-0.5 line-clamp-1 text-[0.68rem] text-muted-foreground">
                                                    {course.description}
                                                </p>
                                            </td>
                                            <td className="px-5 py-3.5 text-xs font-semibold text-muted-foreground">
                                                {course.modality_label}
                                            </td>
                                            <td className="px-5 py-3.5 text-xs font-semibold text-muted-foreground">
                                                {course.duration_weeks} semanas
                                            </td>
                                            <td className="px-5 py-3.5 text-xs font-semibold text-muted-foreground">
                                                {course.workload_hours} h
                                            </td>
                                            <td className="px-5 py-3.5 text-xs font-bold text-upel-navy dark:text-foreground">
                                                {course.price}
                                            </td>
                                            <td className="px-5 py-3.5 text-xs font-semibold text-muted-foreground">
                                                {course.audience_label}
                                            </td>
                                            <td className="px-5 py-3.5">
                                                <ToneBadge
                                                    tone={
                                                        course.is_active
                                                            ? 'green'
                                                            : ('slate' as Tone)
                                                    }
                                                >
                                                    {course.is_active
                                                        ? 'Activo'
                                                        : 'Inactivo'}
                                                </ToneBadge>
                                            </td>
                                            <td className="px-5 py-3.5">
                                                {can_manage && (
                                                    <div className="flex items-center gap-2">
                                                        <Link
                                                            href={course.edit_url}
                                                            aria-label={`Editar ${course.name}`}
                                                            className="rounded-lg p-1.5 text-upel-blue transition-colors hover:bg-upel-cloud dark:hover:bg-muted"
                                                        >
                                                            <Pencil className="h-4 w-4" />
                                                        </Link>
                                                        <button
                                                            type="button"
                                                            onClick={() =>
                                                                deleteCourse(
                                                                    course,
                                                                )
                                                            }
                                                            aria-label={`Eliminar ${course.name}`}
                                                            className="rounded-lg p-1.5 text-red-600 transition-colors hover:bg-red-50 dark:hover:bg-red-500/10"
                                                        >
                                                            <Trash2 className="h-4 w-4" />
                                                        </button>
                                                    </div>
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </section>
            </div>
        </>
    );
}
