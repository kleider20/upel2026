import { useState, type FormEvent } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import { ShieldAlert } from 'lucide-react';
import { PageHeader } from '@/components/portal/page-header';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { update as updateSuspension } from '@/routes/admin/suspensions';

type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

type Suspension = {
    id: number;
    student_name: string;
    student_email: string;
    student_code: string;
    subject_ids: number[];
    subject_names: string[];
    resolution: string;
    resolution_label: string;
    ends_at: string | null;
    notes: string | null;
    reviewer: string | null;
    detected_at: string | null;
    manual_enrollment_url: string | null;
};

type SubjectOption = {
    id: number;
    code: string;
    name: string;
    period: number;
};

type Props = {
    suspensions: {
        data: Suspension[];
        links: PaginationLink[];
        total: number;
    };
    filters: { status: string };
    resolutions: { value: string; label: string }[];
    can_enroll_manually: boolean;
    subjects: SubjectOption[];
};

/**
 * Bandeja de suspensiones detectadas y resolución por control de estudios.
 */
export default function AdminSuspensionsIndex({
    suspensions,
    filters,
    resolutions,
    can_enroll_manually,
    subjects,
}: Props) {
    const [filter, setFilter] = useState(filters.status);
    const [resolving, setResolving] = useState<Suspension | null>(null);
    const [enrolling, setEnrolling] = useState<Suspension | null>(null);

    const resolveForm = useForm({
        resolution: resolutions[0]?.value ?? 'indefinida',
        ends_at: '',
        notes: '',
    });
    const enrollForm = useForm({ subject_ids: [] as number[], reason: '' });

    const applyFilter = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        router.get(
            '/administracion/panel/suspensions',
            filter === 'pending' ? {} : { status: filter },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const submitResolution = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        if (!resolving) {
            return;
        }

        resolveForm.put(updateSuspension.url(resolving.id), {
            preserveScroll: true,
            onSuccess: () => {
                setResolving(null);
                resolveForm.reset();
            },
        });
    };

    const submitEnrollment = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        if (!enrolling?.manual_enrollment_url) {
            return;
        }

        enrollForm.post(enrolling.manual_enrollment_url, {
            preserveScroll: true,
            onSuccess: () => {
                setEnrolling(null);
                enrollForm.reset();
            },
        });
    };

    const toggleSubject = (id: number) => {
        const current = enrollForm.data.subject_ids;
        enrollForm.setData(
            'subject_ids',
            current.includes(id)
                ? current.filter((subjectId) => subjectId !== id)
                : [...current, id],
        );
    };

    return (
        <>
            <Head title="Suspensiones" />

            <div className="space-y-6">
                <PageHeader
                    eyebrow="Control de estudios"
                    title="Suspensiones"
                    description="Revisa los casos de tercer reprobazo, decide la inactividad y registra inscripciones manuales cuando corresponda."
                />

                <section className="overflow-hidden rounded-2xl border border-border/70 bg-white shadow-sm dark:bg-card">
                    <form onSubmit={applyFilter} className="flex flex-wrap items-end gap-3 border-b border-border px-5 py-4">
                        <div>
                            <label
                                htmlFor="suspension-status"
                                className="mb-1.5 block text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase"
                            >
                                Estado
                            </label>
                            <select
                                id="suspension-status"
                                value={filter}
                                onChange={(event) => setFilter(event.target.value)}
                                className="h-10 rounded-xl border border-border bg-white px-3 text-xs font-semibold text-foreground dark:bg-muted"
                            >
                                <option value="pending">Por revisar</option>
                                <option value="inactive">Inactivos</option>
                                <option value="all">Todos</option>
                            </select>
                        </div>
                        <button
                            type="submit"
                            className="inline-flex h-10 items-center rounded-xl bg-upel-navy px-4 text-xs font-bold text-white hover:bg-upel-navy/90"
                        >
                            Filtrar
                        </button>
                        <p className="ml-auto self-center text-xs font-semibold text-muted-foreground">
                            {suspensions.total} caso(s)
                        </p>
                    </form>

                    {suspensions.data.length === 0 ? (
                        <div className="p-8 text-center text-xs font-semibold text-muted-foreground">
                            No hay suspensiones para este filtro.
                        </div>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[900px] border-collapse text-left text-sm">
                                <thead>
                                    <tr className="bg-upel-cloud/70 dark:bg-muted/50">
                                        {['Estudiante', 'Materias', 'Detectado', 'Resolución', 'Fin', 'Acciones'].map((label) => (
                                            <th
                                                key={label}
                                                className="px-5 py-3 text-[0.62rem] font-bold tracking-[0.14em] whitespace-nowrap text-muted-foreground uppercase"
                                            >
                                                {label}
                                            </th>
                                        ))}
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-border">
                                    {suspensions.data.map((suspension) => (
                                        <tr key={suspension.id} className="hover:bg-upel-cloud/40 dark:hover:bg-muted/30">
                                            <td className="px-5 py-3.5">
                                                <p className="text-xs font-bold text-foreground">{suspension.student_name}</p>
                                                <p className="mt-0.5 text-[0.68rem] text-muted-foreground">
                                                    {suspension.student_code} · {suspension.student_email}
                                                </p>
                                            </td>
                                            <td className="max-w-[300px] px-5 py-3.5 text-xs text-foreground">
                                                {suspension.subject_names.join(', ') || '—'}
                                            </td>
                                            <td className="px-5 py-3.5 text-xs text-foreground">{suspension.detected_at ?? '—'}</td>
                                            <td className="px-5 py-3.5 text-xs font-semibold text-foreground">
                                                {suspension.resolution_label}
                                                {suspension.reviewer ? (
                                                    <span className="mt-0.5 block text-[0.68rem] font-normal text-muted-foreground">
                                                        {suspension.reviewer}
                                                    </span>
                                                ) : null}
                                            </td>
                                            <td className="px-5 py-3.5 text-xs text-foreground">{suspension.ends_at ?? '—'}</td>
                                            <td className="px-5 py-3.5">
                                                <div className="flex flex-wrap gap-1.5">
                                                    <Dialog
                                                        open={resolving?.id === suspension.id}
                                                        onOpenChange={(open) => {
                                                            if (!open) {
                                                                setResolving(null);
                                                            }
                                                        }}
                                                    >
                                                        <DialogTrigger asChild>
                                                            <button
                                                                type="button"
                                                                onClick={() => {
                                                                    resolveForm.reset();
                                                                    setResolving(suspension);
                                                                }}
                                                                className="inline-flex items-center gap-1.5 rounded-lg border border-border px-2.5 py-2 text-[0.66rem] font-bold text-upel-navy hover:bg-upel-cloud dark:text-foreground dark:hover:bg-muted"
                                                            >
                                                                <ShieldAlert className="size-3.5" />
                                                                Resolver
                                                            </button>
                                                        </DialogTrigger>
                                                        <DialogContent>
                                                            <DialogTitle>Resolver suspensión</DialogTitle>
                                                            <DialogDescription>
                                                                Caso de {suspension.student_name}: {suspension.subject_names.join(', ')}.
                                                            </DialogDescription>
                                                            <form onSubmit={submitResolution} className="space-y-4">
                                                                <div>
                                                                    <label htmlFor={`resolution-${suspension.id}`} className="mb-1 block text-xs font-bold text-foreground">
                                                                        Decisión
                                                                    </label>
                                                                    <select
                                                                        id={`resolution-${suspension.id}`}
                                                                        value={resolveForm.data.resolution}
                                                                        onChange={(event) => resolveForm.setData('resolution', event.target.value)}
                                                                        className="h-10 w-full rounded-xl border border-border bg-white px-3 text-xs font-semibold dark:bg-muted"
                                                                    >
                                                                        {resolutions.map((option) => (
                                                                            <option key={option.value} value={option.value}>{option.label}</option>
                                                                        ))}
                                                                    </select>
                                                                </div>
                                                                {resolveForm.data.resolution === 'hasta_fecha' ? (
                                                                    <div>
                                                                        <label htmlFor={`ends-at-${suspension.id}`} className="mb-1 block text-xs font-bold text-foreground">
                                                                            Fecha de fin
                                                                        </label>
                                                                        <input
                                                                            id={`ends-at-${suspension.id}`}
                                                                            type="date"
                                                                            value={resolveForm.data.ends_at}
                                                                            onChange={(event) => resolveForm.setData('ends_at', event.target.value)}
                                                                            className="h-10 w-full rounded-xl border border-border bg-white px-3 text-xs dark:bg-muted"
                                                                        />
                                                                        {resolveForm.errors.ends_at ? (
                                                                            <p className="mt-1 text-xs font-semibold text-red-600">{resolveForm.errors.ends_at}</p>
                                                                        ) : null}
                                                                    </div>
                                                                ) : null}
                                                                <div>
                                                                    <label htmlFor={`notes-${suspension.id}`} className="mb-1 block text-xs font-bold text-foreground">
                                                                        Observaciones
                                                                    </label>
                                                                    <textarea
                                                                        id={`notes-${suspension.id}`}
                                                                        rows={3}
                                                                        value={resolveForm.data.notes}
                                                                        onChange={(event) => resolveForm.setData('notes', event.target.value)}
                                                                        className="w-full rounded-xl border border-border bg-white px-3 py-2 text-xs dark:bg-muted"
                                                                    />
                                                                </div>
                                                                <DialogFooter className="gap-2">
                                                                    <button type="button" onClick={() => setResolving(null)} className="rounded-xl border border-border px-4 py-2.5 text-xs font-bold hover:bg-upel-cloud dark:hover:bg-muted">
                                                                        Cancelar
                                                                    </button>
                                                                    <button type="submit" disabled={resolveForm.processing} className="rounded-xl bg-upel-navy px-4 py-2.5 text-xs font-bold text-white disabled:opacity-50">
                                                                        Guardar decisión
                                                                    </button>
                                                                </DialogFooter>
                                                            </form>
                                                        </DialogContent>
                                                    </Dialog>

                                                    {can_enroll_manually && suspension.manual_enrollment_url ? (
                                                        <Dialog
                                                            open={enrolling?.id === suspension.id}
                                                            onOpenChange={(open) => {
                                                                if (!open) {
                                                                    setEnrolling(null);
                                                                }
                                                            }}
                                                        >
                                                            <DialogTrigger asChild>
                                                                <button
                                                                    type="button"
                                                                    onClick={() => {
                                                                        enrollForm.reset();
                                                                        setEnrolling(suspension);
                                                                    }}
                                                                    className="inline-flex items-center gap-1.5 rounded-lg border border-border px-2.5 py-2 text-[0.66rem] font-bold text-upel-navy hover:bg-upel-cloud dark:text-foreground dark:hover:bg-muted"
                                                                >
                                                                    Inscribir
                                                                </button>
                                                            </DialogTrigger>
                                                            <DialogContent>
                                                                <DialogTitle>Inscripción manual</DialogTitle>
                                                                <DialogDescription>
                                                                    Se registra la inscripción de {suspension.student_name} fuera de ventana y prerrequisitos. La operación queda auditada.
                                                                </DialogDescription>
                                                                <form onSubmit={submitEnrollment} className="space-y-4">
                                                                    <div className="max-h-48 space-y-1 overflow-y-auto rounded-xl border border-border p-3">
                                                                        {subjects.map((subject) => (
                                                                            <label key={subject.id} className="flex items-center gap-2 text-xs font-semibold text-foreground">
                                                                                <input
                                                                                    type="checkbox"
                                                                                    checked={enrollForm.data.subject_ids.includes(subject.id)}
                                                                                    onChange={() => toggleSubject(subject.id)}
                                                                                    className="h-4 w-4 accent-upel-navy"
                                                                                />
                                                                                {subject.code} · {subject.name}
                                                                            </label>
                                                                        ))}
                                                                    </div>
                                                                    {enrollForm.errors.subject_ids ? (
                                                                        <p className="text-xs font-semibold text-red-600">{enrollForm.errors.subject_ids}</p>
                                                                    ) : null}
                                                                    <div>
                                                                        <label htmlFor={`reason-${suspension.id}`} className="mb-1 block text-xs font-bold text-foreground">
                                                                            Motivo
                                                                        </label>
                                                                        <input
                                                                            id={`reason-${suspension.id}`}
                                                                            value={enrollForm.data.reason}
                                                                            onChange={(event) => enrollForm.setData('reason', event.target.value)}
                                                                            className="h-10 w-full rounded-xl border border-border bg-white px-3 text-xs dark:bg-muted"
                                                                        />
                                                                        {enrollForm.errors.reason ? (
                                                                            <p className="mt-1 text-xs font-semibold text-red-600">{enrollForm.errors.reason}</p>
                                                                        ) : null}
                                                                    </div>
                                                                    <DialogFooter className="gap-2">
                                                                        <button type="button" onClick={() => setEnrolling(null)} className="rounded-xl border border-border px-4 py-2.5 text-xs font-bold hover:bg-upel-cloud dark:hover:bg-muted">
                                                                            Cancelar
                                                                        </button>
                                                                        <button type="submit" disabled={enrollForm.processing} className="rounded-xl bg-upel-navy px-4 py-2.5 text-xs font-bold text-white disabled:opacity-50">
                                                                            Registrar inscripción
                                                                        </button>
                                                                    </DialogFooter>
                                                                </form>
                                                            </DialogContent>
                                                        </Dialog>
                                                    ) : null}
                                                </div>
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

