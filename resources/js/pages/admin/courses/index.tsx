import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, GraduationCap, Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { EmptyState } from '@/components/portal/empty-state';
import { PageHeader } from '@/components/portal/page-header';
import {
    ToneBadge,
    type Tone,
    toneClasses,
} from '@/components/portal/tone-badge';
import { cn } from '@/lib/utils';
import { ConfirmDialog } from '@/components/ui/confirm-dialog';
import { dashboard as adminDashboard } from '@/routes/admin';
import { create as coursesCreate } from '@/routes/admin/courses';

type CourseRow = {
    id: number;
    name: string;
    description: string;
    category: string;
    category_label: string;
    vicerrectorado: string;
    vicerrectorado_label: string;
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
 * EN: Admin list of continuing-education offers.
 * ES: Listado administrativo de ofertas de formación continua.
 */
export default function AdminCoursesIndex({
    courses,
    stats,
    can_manage,
}: Props) {
    const [courseToDelete, setCourseToDelete] = useState<CourseRow | null>(null);
    const [deleting, setDeleting] = useState(false);

    const confirmDeleteCourse = () => {
        if (!courseToDelete) return;
        setDeleting(true);
        router.delete(courseToDelete.delete_url, {
            preserveScroll: true,
            onSuccess: () => setCourseToDelete(null),
            onFinish: () => setDeleting(false),
        });
    };

    return (
        <div className="mx-auto flex w-full max-w-7xl flex-col gap-6">
            <Head title="Cursos y talleres" />

            <ConfirmDialog
                open={courseToDelete !== null}
                onOpenChange={(open) => { if (!open) setCourseToDelete(null); }}
                title={courseToDelete ? `¿Eliminar "${courseToDelete.name}"?` : 'Eliminar curso'}
                description="Esta acción eliminará el curso o taller seleccionado y no se puede deshacer."
                confirmLabel={deleting ? 'Eliminando...' : 'Sí, eliminar'}
                variant="destructive"
                processing={deleting}
                onConfirm={confirmDeleteCourse}
            />

            <PageHeader
                eyebrow="Formación continua"
                title="Cursos y talleres"
                description="Crea y administra la oferta que se muestra en la landing. Las ofertas se ordenan por fecha de carga, de más nueva a más antigua."
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        {can_manage ? (
                            <Link
                                href={coursesCreate().url}
                                className="inline-flex h-10 items-center gap-2 rounded-xl bg-[#0B2C5F] px-4 text-sm font-medium text-white shadow-sm transition-colors hover:bg-[#09224B]"
                            >
                                <Plus className="size-4" />
                                Nuevo curso
                            </Link>
                        ) : null}
                        <Link
                            href={adminDashboard().url}
                            className="inline-flex h-10 items-center gap-2 rounded-xl border border-border bg-card px-4 text-sm font-medium text-foreground shadow-sm transition-colors hover:bg-muted"
                        >
                            <ArrowLeft className="size-4" />
                            Volver al panel
                        </Link>
                    </div>
                }
            />

            <section className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                {stats.map((stat) => (
                    <article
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
                                toneClasses[(stat.tone as Tone)] ?? toneClasses.slate,
                            )}
                            aria-hidden="true"
                        />
                    </article>
                ))}
            </section>

            <section className="overflow-hidden rounded-2xl border border-border/70 bg-white shadow-sm dark:bg-card">
                <div className="border-b border-border px-5 py-4">
                    <h2 className="font-display text-xl font-bold text-upel-navy dark:text-foreground">
                        Oferta publicada
                    </h2>
                    <p className="mt-1 text-sm text-muted-foreground">
                        Solo las ofertas activas aparecen en la landing para su público objetivo.
                    </p>
                </div>

                {courses.length === 0 ? (
                    <div className="p-6">
                        <EmptyState
                            icon={GraduationCap}
                            title="No hay cursos ni talleres"
                            description="Crea la primera oferta de formación continua para mostrarla en la landing."
                        />
                    </div>
                ) : (
                    <div className="overflow-x-auto">
                        <table className="min-w-full divide-y divide-slate-100 text-sm">
                            <thead className="bg-slate-50/80 text-left text-xs font-semibold tracking-[0.16em] text-slate-500 uppercase">
                                <tr>
                                    <th className="px-6 py-4">Oferta</th>
                                    <th className="px-6 py-4">Categoría / Vicerrectorado</th>
                                    <th className="px-6 py-4">Público</th>
                                    <th className="px-6 py-4">Modalidad</th>
                                    <th className="px-6 py-4">Carga</th>
                                    <th className="px-6 py-4">Inversión</th>
                                    <th className="px-6 py-4">Estado</th>
                                    {can_manage && <th className="px-6 py-4 text-right">Acciones</th>}
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-slate-100">
                                {courses.map((course) => (
                                    <tr key={course.id} className="align-top">
                                        <td className="px-6 py-4">
                                            <div className="flex items-start gap-4">
                                                <div
                                                    className="mt-0.5 size-14 shrink-0 overflow-hidden rounded-2xl border border-slate-200 bg-slate-100"
                                                    style={
                                                        course.image_url
                                                            ? {
                                                                  backgroundImage: `url(${course.image_url})`,
                                                                  backgroundPosition: 'center',
                                                                  backgroundSize: 'cover',
                                                              }
                                                            : undefined
                                                    }
                                                >
                                                    {!course.image_url && (
                                                        <div className="flex h-full items-center justify-center text-slate-400">
                                                            <GraduationCap className="size-5" />
                                                        </div>
                                                    )}
                                                </div>
                                                <div>
                                                    <p className="font-semibold text-slate-900">{course.name}</p>
                                                    <p className="mt-1 max-w-md text-slate-500">{course.description}</p>
                                                </div>
                                            </div>
                                        </td>
                                        <td className="px-6 py-4 text-slate-600">
                                            <p className="font-medium text-slate-800">{course.category_label}</p>
                                            <p className="mt-1 text-xs text-slate-500">{course.vicerrectorado_label}</p>
                                        </td>
                                        <td className="px-6 py-4 text-slate-600">{course.audience_label}</td>
                                        <td className="px-6 py-4 text-slate-600">{course.modality_label}</td>
                                        <td className="px-6 py-4 text-slate-600">
                                            {course.duration_weeks} semanas · {course.workload_hours} h
                                        </td>
                                        <td className="px-6 py-4 text-slate-600">{course.price}</td>
                                        <td className="px-6 py-4">
                                            <ToneBadge tone={(course.is_active ? 'green' : 'slate') as Tone}>
                                                {course.is_active ? 'Activo' : 'Inactivo'}
                                            </ToneBadge>
                                        </td>
                                        {can_manage && (
                                            <td className="px-6 py-4">
                                                <div className="flex justify-end gap-2">
                                                    <Link
                                                        href={course.edit_url}
                                                        className="inline-flex items-center gap-2 rounded-full border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:border-upel-blue/30 hover:text-upel-blue"
                                                    >
                                                        <Pencil className="size-3.5" />
                                                        Editar
                                                    </Link>
                                                    <button
                                                        type="button"
                                                        onClick={() => setCourseToDelete(course)}
                                                        className="inline-flex items-center gap-2 rounded-full border border-red-200 px-3 py-2 text-xs font-semibold text-red-700 transition hover:bg-red-50"
                                                    >
                                                        <Trash2 className="size-3.5" />
                                                        Eliminar
                                                    </button>
                                                </div>
                                            </td>
                                        )}
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </section>
        </div>
    );
}
