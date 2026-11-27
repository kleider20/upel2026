import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, Eye, UserRound } from 'lucide-react';
import { PageHeader } from '@/components/portal/page-header';
import { useInitials } from '@/hooks/use-initials';
import professorRoutes from '@/routes/professor';

type PublicStudent = {
    student_code: string;
    name: string;
    photo_url: string | null;
    career: string | null;
    period_year: number | null;
    period: number;
    shift: string | null;
    average: number | null;
};

/**
 * Perfil público de un estudiante, visible para el docente a cargo.
 * La información privada se gestiona únicamente desde el portal administrativo.
 */
export default function ProfessorStudentShowPage({
    student,
}: {
    student: PublicStudent;
}) {
    const getInitials = useInitials();

    return (
        <>
            <Head title={`Perfil de ${student.name}`} />

            <div className="space-y-6">
                <PageHeader
                    eyebrow="Perfil público del estudiante"
                    title={student.name}
                    description="Información pública que el estudiante comparte en el campus UPEL."
                    actions={
                        <Link
                            href={professorRoutes.students.url()}
                            className="inline-flex items-center gap-2 rounded-xl border border-border px-4 py-2.5 text-xs font-bold text-upel-navy transition-colors hover:bg-upel-cloud dark:text-foreground dark:hover:bg-muted"
                        >
                            <ArrowLeft className="h-4 w-4" />
                            Volver a estudiantes
                        </Link>
                    }
                />

                <div className="grid gap-6 xl:grid-cols-[320px_1fr]">
                    <section className="rounded-2xl border border-border/70 bg-white p-6 text-center shadow-sm dark:bg-card">
                        {student.photo_url ? (
                            <img
                                src={student.photo_url}
                                alt={`Avatar de ${student.name}`}
                                className="mx-auto size-28 rounded-full object-cover ring-4 ring-upel-cloud"
                            />
                        ) : (
                            <span
                                className="mx-auto flex size-28 items-center justify-center rounded-full bg-upel-navy font-display text-3xl font-extrabold text-upel-gold ring-4 ring-upel-cloud"
                                aria-hidden="true"
                            >
                                {getInitials(student.name)}
                            </span>
                        )}
                        <h2 className="mt-4 font-display text-lg font-bold text-upel-navy dark:text-foreground">
                            {student.name}
                        </h2>
                        <p className="mt-1 text-[0.68rem] font-bold tracking-wide text-upel-gold uppercase">
                            Estudiante activo
                        </p>
                        <p className="mt-3 text-xs font-semibold text-muted-foreground">
                            Expediente {student.student_code}
                        </p>
                    </section>

                    <section className="rounded-2xl border border-border/70 bg-white p-6 shadow-sm dark:bg-card">
                        <div className="flex items-center gap-2">
                            <UserRound className="size-4 text-upel-blue" />
                            <h2 className="text-sm font-bold text-upel-navy dark:text-foreground">
                                Información académica pública
                            </h2>
                        </div>
                        <p className="mt-1 text-xs leading-relaxed text-muted-foreground">
                            Estos datos son visibles para los usuarios del
                            campus autorizados.
                        </p>

                        <dl className="mt-5 grid gap-4 text-xs sm:grid-cols-2">
                            <div>
                                <dt className="text-muted-foreground">
                                    Carrera
                                </dt>
                                <dd className="mt-0.5 font-bold text-upel-navy dark:text-foreground">
                                    {student.career ?? '—'}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-muted-foreground">
                                    Período de ingreso
                                </dt>
                                <dd className="mt-0.5 font-bold text-upel-navy dark:text-foreground">
                                    {student.period_year ?? '—'}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-muted-foreground">
                                    Período actual
                                </dt>
                                <dd className="mt-0.5 font-bold text-upel-navy dark:text-foreground">
                                    {student.period}°
                                </dd>
                            </div>
                            <div>
                                <dt className="text-muted-foreground">
                                    Turno
                                </dt>
                                <dd className="mt-0.5 font-bold text-upel-navy dark:text-foreground">
                                    {student.shift ?? '—'}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-muted-foreground">
                                    Promedio general
                                </dt>
                                <dd className="mt-0.5 font-bold text-upel-navy dark:text-foreground">
                                    {student.average !== null
                                        ? `${student.average.toFixed(1).replace('.', ',')} / 10`
                                        : '—'}
                                </dd>
                            </div>
                        </dl>

                        <p className="mt-6 flex items-start gap-2 rounded-xl bg-upel-cloud/70 px-3 py-2.5 text-[0.65rem] leading-relaxed text-muted-foreground dark:bg-muted/30">
                            <Eye className="mt-0.5 size-3.5 shrink-0 text-upel-blue" />
                            Solo se muestran datos públicos. La identidad, el
                            contacto, los documentos y el historial de admisión
                            no están disponibles en esta vista.
                        </p>
                    </section>
                </div>
            </div>
        </>
    );
}
