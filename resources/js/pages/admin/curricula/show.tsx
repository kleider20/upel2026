import { useEffect, useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import {
    ArrowLeft,
    BookOpen,
    Download,
    Eye,
    GraduationCap,
    Layers,
    Pencil,
    Plus,
    Printer,
    Trash2,
} from 'lucide-react';
import { CurriculumTable } from '@/components/curriculum/curriculum-table';
import { EmptyState } from '@/components/portal/empty-state';
import { PageHeader } from '@/components/portal/page-header';
import { dashboard as adminDashboard } from '@/routes/admin';
import {
    index as curriculaIndex,
    pdf as curriculumPdf,
} from '@/routes/admin/curricula';
import { create as subjectsCreate } from '@/routes/admin/subjects';
import type { CurriculumCareer, CurriculumPeriod, CurriculumSubject } from '@/types/curriculum';
import { ConfirmDialog } from '@/components/ui/confirm-dialog';

type Props = {
    career: CurriculumCareer;
    curriculum: CurriculumPeriod[];
    can_manage: boolean;
};

/**
 * Pensum de una carrera agrupado por período académico.
 */
export default function AdminCurriculumShow({ career, curriculum, can_manage }: Props) {
    useEffect(() => {
        document.body.classList.add('curriculum-print-page');

        return () => document.body.classList.remove('curriculum-print-page');
    }, []);

    const pdfUrl = curriculumPdf.url({ career: career.code });
    const pdfDownloadUrl = curriculumPdf.url(
        { career: career.code },
        { query: { download: 1 } },
    );

    const [subjectToDelete, setSubjectToDelete] = useState<CurriculumSubject | null>(null);
    const [deleting, setDeleting] = useState(false);

    const confirmDeleteSubject = () => {
        if (!subjectToDelete) return;
        setDeleting(true);
        router.delete(subjectToDelete.delete_url, {
            preserveScroll: true,
            onSuccess: () => setSubjectToDelete(null),
            onFinish: () => setDeleting(false),
        });
    };

    return (
        <>
            <Head title={`Pensum de ${career.name}`} />

            <ConfirmDialog
                open={subjectToDelete !== null}
                onOpenChange={(open) => { if (!open) setSubjectToDelete(null); }}
                title={subjectToDelete ? `¿Eliminar materia "${subjectToDelete.name}"?` : 'Eliminar materia'}
                description="Se eliminará la materia del pensum. Si tiene inscripciones registradas no se podrá borrar."
                confirmLabel={deleting ? 'Eliminando...' : 'Sí, eliminar materia'}
                variant="destructive"
                processing={deleting}
                onConfirm={confirmDeleteSubject}
            />

            <div className="space-y-6">
                <PageHeader
                    eyebrow="Pensum de la carrera"
                    title={career.name}
                    description={`${career.code} · ${career.degree} · ${career.duration_periods} períodos académicos.`}
                    actions={
                        <div className="flex flex-wrap items-center gap-2">
                            {can_manage ? (
                                <Link
                                    href={subjectsCreate.url({
                                        query: {
                                            career_id: career.id,
                                            return_to: 'curriculum',
                                        },
                                    })}
                                    className="inline-flex items-center gap-2 rounded-xl bg-upel-navy px-4 py-2.5 text-xs font-bold text-white shadow-sm transition-colors hover:bg-upel-navy-800"
                                >
                                    <Plus className="size-3.5" />
                                    Agregar materia
                                </Link>
                            ) : null}
                            <a
                                href={pdfUrl}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="inline-flex items-center gap-2 rounded-xl border border-border bg-white px-4 py-2.5 text-xs font-bold text-upel-navy shadow-sm transition-colors hover:bg-upel-cloud dark:bg-card dark:text-foreground"
                            >
                                <Eye className="size-3.5" />
                                Ver PDF
                            </a>
                            <button
                                type="button"
                                onClick={() => window.print()}
                                className="inline-flex items-center gap-2 rounded-xl border border-border bg-white px-4 py-2.5 text-xs font-bold text-upel-navy shadow-sm transition-colors hover:bg-upel-cloud dark:bg-card dark:text-foreground"
                            >
                                <Printer className="size-3.5" />
                                Imprimir
                            </button>
                            <a
                                href={pdfDownloadUrl}
                                className="inline-flex items-center gap-2 rounded-xl bg-upel-navy px-4 py-2.5 text-xs font-bold text-white shadow-sm transition-colors hover:bg-upel-navy-800"
                            >
                                <Download className="size-3.5" />
                                Descargar PDF
                            </a>
                            <Link
                                href={curriculaIndex()}
                                className="inline-flex items-center gap-2 rounded-xl border border-border bg-white px-4 py-2.5 text-xs font-bold text-upel-navy shadow-sm transition-colors hover:bg-upel-cloud dark:bg-card dark:text-foreground"
                            >
                                <Layers className="size-3.5" />
                                Todos los curricula
                            </Link>
                            <Link
                                href={adminDashboard()}
                                className="inline-flex items-center gap-2 rounded-xl border border-border bg-white px-4 py-2.5 text-xs font-bold text-upel-navy shadow-sm transition-colors hover:bg-upel-cloud dark:bg-card dark:text-foreground"
                            >
                                <ArrowLeft className="size-3.5" />
                                Volver al panel
                            </Link>
                        </div>
                    }
                />

                <section
                    aria-label="Resumen del pénsum"
                    className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4"
                >
                    <div className="rounded-2xl border border-border/70 bg-white p-5 shadow-sm dark:bg-card">
                        <p className="flex items-center gap-2 text-[0.66rem] font-bold tracking-[0.14em] text-muted-foreground uppercase">
                            <BookOpen
                                className="size-3.5 text-upel-blue"
                                aria-hidden="true"
                            />
                            Materias
                        </p>
                        <p className="mt-2 font-display text-2xl leading-none font-bold text-upel-navy dark:text-foreground">
                            {career.subjects_count}
                        </p>
                    </div>
                    <div className="rounded-2xl border border-border/70 bg-white p-5 shadow-sm dark:bg-card">
                        <p className="flex items-center gap-2 text-[0.66rem] font-bold tracking-[0.14em] text-muted-foreground uppercase">
                            <Layers
                                className="size-3.5 text-upel-blue"
                                aria-hidden="true"
                            />
                            Períodos
                        </p>
                        <p className="mt-2 font-display text-2xl leading-none font-bold text-upel-navy dark:text-foreground">
                            {curriculum.length}
                        </p>
                    </div>
                    <div className="rounded-2xl border border-border/70 bg-white p-5 shadow-sm dark:bg-card">
                        <p className="flex items-center gap-2 text-[0.66rem] font-bold tracking-[0.14em] text-muted-foreground uppercase">
                            <GraduationCap
                                className="size-3.5 text-upel-blue"
                                aria-hidden="true"
                            />
                            Créditos
                        </p>
                        <p className="mt-2 font-display text-2xl leading-none font-bold text-upel-navy dark:text-foreground">
                            {career.credits_total}
                        </p>
                    </div>
                    <div className="rounded-2xl border border-border/70 bg-white p-5 shadow-sm dark:bg-card">
                        <p className="flex items-center gap-2 text-[0.66rem] font-bold tracking-[0.14em] text-muted-foreground uppercase">
                            <GraduationCap
                                className="size-3.5 text-upel-blue"
                                aria-hidden="true"
                            />
                            Título
                        </p>
                        <p className="mt-2 text-xs font-bold text-foreground">
                            {career.degree}
                        </p>
                    </div>
                </section>

                <section className="space-y-3">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p className="text-[0.66rem] font-bold tracking-[0.14em] text-muted-foreground uppercase">
                                Vista previa del documento
                            </p>
                            <p className="text-[0.68rem] text-muted-foreground">
                                Se actualiza con las materias registradas y
                                conserva el formato oficial del pénsum.
                            </p>
                        </div>
                        <div className="flex flex-wrap items-center gap-2">
                            <a
                                href={pdfUrl}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="inline-flex items-center gap-1.5 rounded-lg border border-border bg-white px-3 py-1.5 text-[0.65rem] font-bold text-upel-navy transition-colors hover:bg-upel-cloud dark:bg-card dark:text-foreground dark:hover:bg-muted"
                            >
                                <Eye className="size-3.5" aria-hidden="true" />
                                Ver PDF
                            </a>
                            <a
                                href={pdfDownloadUrl}
                                className="inline-flex items-center gap-1.5 rounded-lg border border-border bg-white px-3 py-1.5 text-[0.65rem] font-bold text-upel-navy transition-colors hover:bg-upel-cloud dark:bg-card dark:text-foreground dark:hover:bg-muted"
                            >
                                <Download
                                    className="size-3.5"
                                    aria-hidden="true"
                                />
                                Descargar PDF
                            </a>
                        </div>
                    </div>

                    <CurriculumTable career={career} curriculum={curriculum} />
                </section>

                {curriculum.length === 0 ? (
                    <section className="rounded-2xl border border-border/70 bg-white p-5 shadow-sm dark:bg-card">
                        <EmptyState
                            icon={BookOpen}
                            title="Pensum sin materias"
                            description="Agrega la primera materia para comenzar a construir el plan de estudios de esta carrera."
                        />
                        {can_manage ? (
                            <div className="mt-4 text-center">
                                <Link
                                    href={subjectsCreate.url({
                                        query: {
                                            career_id: career.id,
                                            return_to: 'curriculum',
                                        },
                                    })}
                                    className="inline-flex items-center gap-2 rounded-xl bg-upel-navy px-4 py-2.5 text-xs font-bold text-white transition-colors hover:bg-upel-navy-800"
                                >
                                    <Plus className="size-3.5" />
                                    Agregar materia
                                </Link>
                            </div>
                        ) : null}
                    </section>
                ) : (
                    <div className="space-y-5">
                        {curriculum.map((period) => (
                            <section
                                key={period.period}
                                className="overflow-hidden rounded-2xl border border-border/70 bg-white shadow-sm dark:bg-card"
                            >
                                <header className="flex flex-wrap items-center justify-between gap-3 border-b border-border bg-upel-cloud/60 px-5 py-3.5 dark:bg-muted/30">
                                    <div className="flex items-center gap-3">
                                        <span className="flex size-9 items-center justify-center rounded-xl bg-upel-navy text-xs font-bold text-white">
                                            {period.label}
                                        </span>
                                        <div>
                                            <h2 className="text-sm font-bold text-upel-navy dark:text-foreground">
                                                Período {period.label}
                                            </h2>
                                            <p className="text-[0.65rem] text-muted-foreground">
                                                {(period.subjects ?? []).length}{' '}
                                                materias · {period.credits}{' '}
                                                créditos
                                            </p>
                                        </div>
                                    </div>

                                    {can_manage ? (
                                        <Link
                                            href={subjectsCreate.url({
                                                query: {
                                                    career_id: career.id,
                                                    period: period.period,
                                                    return_to: 'curriculum',
                                                },
                                            })}
                                            className="inline-flex items-center gap-1.5 rounded-lg border border-border bg-white px-3 py-1.5 text-[0.66rem] font-bold text-upel-navy transition-colors hover:bg-upel-cloud dark:bg-card dark:text-foreground dark:hover:bg-muted"
                                        >
                                            <Plus
                                                className="size-3.5"
                                                aria-hidden="true"
                                            />
                                            Agregar al período
                                        </Link>
                                    ) : null}
                                </header>

                                <ul className="divide-y divide-border">
                                    {(period.subjects ?? []).map((subject) => (
                                        <li
                                            key={subject.id}
                                            className="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between"
                                        >
                                            <div className="min-w-0">
                                                <p className="flex flex-wrap items-center gap-2 text-xs font-bold text-foreground">
                                                    {subject.name}
                                                    {!subject.is_active ? (
                                                        <span className="rounded-full bg-amber-100 px-2 py-0.5 text-[0.58rem] font-bold text-amber-700 dark:bg-amber-950/40 dark:text-amber-300">
                                                            Inactiva
                                                        </span>
                                                    ) : null}
                                                </p>
                                                <p className="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-[0.65rem] text-muted-foreground">
                                                    <span>{subject.code}</span>
                                                    <span aria-hidden="true">
                                                        ·
                                                    </span>
                                                    <span>
                                                        {subject.credits}{' '}
                                                        créditos
                                                    </span>
                                                    <span aria-hidden="true">
                                                        ·
                                                    </span>
                                                    <span>
                                                        {subject.theory_hours} h
                                                        teoría ·{' '}
                                                        {subject.practice_hours}{' '}
                                                        h práctica
                                                    </span>
                                                    <span aria-hidden="true">
                                                        ·
                                                    </span>
                                                    <span>
                                                        {subject.modality_label}
                                                    </span>
                                                </p>
                                                {subject.prerequisites ? (
                                                    <p className="mt-1 text-[0.62rem] font-semibold text-[#8a6c0d]">
                                                        Requiere:{' '}
                                                        {subject.prerequisites}
                                                    </p>
                                                ) : null}
                                            </div>

                                            {can_manage ? (
                                                <div className="flex shrink-0 items-center gap-2">
                                                    <Link
                                                        href={subject.edit_url}
                                                        aria-label={`Editar ${subject.name}`}
                                                        className="inline-flex items-center gap-1.5 rounded-lg border border-border px-2.5 py-1.5 text-[0.65rem] font-bold text-upel-navy transition-colors hover:bg-upel-cloud dark:text-foreground dark:hover:bg-muted"
                                                    >
                                                        <Pencil
                                                            className="size-3.5"
                                                            aria-hidden="true"
                                                        />
                                                        Editar
                                                    </Link>
                                                    <button
                                                        type="button"
                                                        onClick={() => setSubjectToDelete(subject)}
                                                        aria-label={`Eliminar ${subject.name}`}
                                                        className="inline-flex items-center gap-1.5 rounded-lg border border-red-200 px-2.5 py-1.5 text-[0.65rem] font-bold text-red-600 transition-colors hover:bg-red-50 dark:border-red-500/30 dark:text-red-300 dark:hover:bg-red-500/10"
                                                    >
                                                        <Trash2
                                                            className="size-3.5"
                                                            aria-hidden="true"
                                                        />
                                                        Eliminar
                                                    </button>
                                                </div>
                                            ) : null}
                                        </li>
                                    ))}
                                </ul>
                            </section>
                        ))}
                    </div>
                )}
            </div>
        </>
    );
}
