import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, Eye, Inbox, Pencil, Trash2 } from 'lucide-react';
import { useMemo, useState } from 'react';
import {
    STUDENT_FILTER_ALL,
    StudentFilters,
    type StudentFiltersValue,
} from '@/components/admin/student-filters';
import { EmptyState } from '@/components/portal/empty-state';
import { PageHeader } from '@/components/portal/page-header';
import {
    type Tone,
    ToneBadge,
    toneClasses,
} from '@/components/portal/tone-badge';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { ConfirmDialog } from '@/components/ui/confirm-dialog';
import { dashboard as adminDashboard } from '@/routes/admin';

type Column = {
    key: string;
    label: string;
};

type Row = {
    id: number;
    cells: Record<string, string | number | null>;
    tones?: Record<string, string>;
    url?: string;
    review?: {
        count: number;
        labels: string[];
    } | null;
    actions?: {
        view_url: string;
        edit_url?: string;
        delete_url?: string;
        student_name: string;
    } | null;
};

type Stat = {
    label: string;
    value: string;
    tone: Tone;
};

type Props = {
    module: string;
    title: string;
    description: string;
    columns: Column[];
    rows: Row[];
    stats: Stat[];
};

/**
 * Vista genérica de los listados del portal administrativo.
 */
const PAGE_SIZE = 50;

const EMPTY_STUDENT_FILTERS: StudentFiltersValue = {
    search: '',
    career: STUDENT_FILTER_ALL,
    cohort: STUDENT_FILTER_ALL,
    period: STUDENT_FILTER_ALL,
};

function cellValue(row: Row, key: string): string {
    const value = row.cells[key];
    return value === null || value === undefined ? '' : String(value);
}

function uniqueSorted(values: string[], numeric = false): string[] {
    const unique = [...new Set(values.filter((value) => value !== ''))];
    return unique.sort((a, b) =>
        numeric ? Number(a) - Number(b) : a.localeCompare(b, 'es'),
    );
}

export default function AdminResource({
    module,
    title,
    description,
    columns,
    rows,
    stats,
}: Props) {
    const hasActions = columns.some((column) => column.key === 'actions');
    const isStudents = module === 'students';

    const [filters, setFilters] = useState<StudentFiltersValue>(
        EMPTY_STUDENT_FILTERS,
    );
    const [page, setPage] = useState(1);

    const updateFilters = (next: StudentFiltersValue) => {
        setFilters(next);
        setPage(1);
    };

    const careers = useMemo(
        () =>
            uniqueSorted(
                rows
                    .map((row) => cellValue(row, 'career'))
                    .filter((value) => value !== '—'),
            ),
        [rows],
    );
    const cohorts = useMemo(
        () => uniqueSorted(rows.map((row) => cellValue(row, 'cohort'))),
        [rows],
    );
    const periods = useMemo(
        () =>
            uniqueSorted(
                rows.map((row) => cellValue(row, 'period')),
                true,
            ),
        [rows],
    );

    const filteredRows = useMemo(() => {
        if (!isStudents) {
            return rows;
        }

        const query = filters.search.trim().toLowerCase();

        return rows.filter((row) => {
            const student = cellValue(row, 'student').toLowerCase();
            const cedula = cellValue(row, 'cedula').toLowerCase();

            if (
                query !== '' &&
                !student.includes(query) &&
                !cedula.includes(query)
            ) {
                return false;
            }

            if (
                filters.career !== STUDENT_FILTER_ALL &&
                cellValue(row, 'career') !== filters.career
            ) {
                return false;
            }

            if (
                filters.cohort !== STUDENT_FILTER_ALL &&
                cellValue(row, 'cohort') !== filters.cohort
            ) {
                return false;
            }

            if (
                filters.period !== STUDENT_FILTER_ALL &&
                cellValue(row, 'period') !== filters.period
            ) {
                return false;
            }

            return true;
        });
    }, [rows, filters, isStudents]);

    const pageCount = isStudents
        ? Math.max(1, Math.ceil(filteredRows.length / PAGE_SIZE))
        : 1;
    const currentPage = Math.min(page, pageCount);

    const visibleRows = useMemo(() => {
        if (!isStudents) {
            return filteredRows;
        }

        const start = (currentPage - 1) * PAGE_SIZE;
        return filteredRows.slice(start, start + PAGE_SIZE);
    }, [filteredRows, currentPage, isStudents]);

    const [rowToDelete, setRowToDelete] = useState<Row | null>(null);
    const [deleting, setDeleting] = useState(false);

    const confirmDeleteStudent = () => {
        if (!rowToDelete?.actions?.delete_url) return;
        setDeleting(true);
        router.delete(rowToDelete.actions.delete_url, {
            onSuccess: () => setRowToDelete(null),
            onFinish: () => setDeleting(false),
        });
    };

    return (
        <>
            <Head title={title} />

            <ConfirmDialog
                open={rowToDelete !== null}
                onOpenChange={(open) => { if (!open) setRowToDelete(null); }}
                title={rowToDelete?.actions ? `¿Eliminar cuenta de ${rowToDelete.actions.student_name}?` : 'Eliminar estudiante'}
                description="Se eliminará permanentemente la cuenta del estudiante, su perfil, inscripciones y pagos. La solicitud de admisión permanecerá como registro histórico."
                confirmLabel={deleting ? 'Eliminando...' : 'Sí, eliminar estudiante'}
                variant="destructive"
                processing={deleting}
                onConfirm={confirmDeleteStudent}
            />

            <div className="space-y-6">
                <PageHeader
                    eyebrow="Módulo administrativo"
                    title={title}
                    description={description}
                    actions={
                        <Link
                            href={adminDashboard()}
                            className="inline-flex items-center gap-2 rounded-xl border border-border bg-white px-4 py-2.5 text-xs font-bold text-upel-navy shadow-sm transition-colors hover:bg-upel-cloud dark:bg-card dark:text-foreground"
                        >
                            <ArrowLeft className="h-3.5 w-3.5" />
                            Volver al panel
                        </Link>
                    }
                />

                {stats.length > 0 ? (
                    <section
                        aria-label={`Resumen de ${title}`}
                        className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4"
                    >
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
                                        toneClasses[stat.tone] ??
                                            toneClasses.blue,
                                    )}
                                    aria-hidden="true"
                                />
                            </div>
                        ))}
                    </section>
                ) : null}

                <section className="overflow-hidden rounded-2xl border border-border/70 bg-white shadow-sm dark:bg-card">
                    <div className="flex flex-wrap items-center justify-between gap-3 border-b border-border px-5 py-4">
                        <div>
                            <h2 className="text-sm font-bold text-upel-navy dark:text-foreground">
                                Registros
                            </h2>
                            <p className="mt-0.5 text-xs text-muted-foreground">
                                {filteredRows.length} resultado
                                {filteredRows.length === 1 ? '' : 's'}{' '}
                                encontrados
                            </p>
                        </div>
                        <span className="rounded-full bg-upel-cloud px-3 py-1 text-[0.65rem] font-bold text-muted-foreground ring-1 ring-border dark:bg-muted">
                            {hasActions
                                ? 'Gestión de estudiantes'
                                : 'Solo lectura'}
                        </span>
                    </div>

                    {isStudents ? (
                        <StudentFilters
                            value={filters}
                            onChange={updateFilters}
                            careers={careers}
                            cohorts={cohorts}
                            periods={periods}
                        />
                    ) : null}

                    {filteredRows.length === 0 ? (
                        <div className="p-5">
                            <EmptyState
                                icon={Inbox}
                                title="Sin registros"
                                description="Todavía no hay información disponible en este módulo."
                            />
                        </div>
                    ) : (
                        <>
                            <div className="overflow-x-auto">
                                <table
                                    className={`w-full ${hasActions ? 'min-w-[900px]' : 'min-w-[760px]'} border-collapse text-left text-sm`}
                                >
                                    <thead>
                                        <tr className="bg-upel-cloud/70 dark:bg-muted/50">
                                            {columns.map((column) => (
                                                <th
                                                    key={column.key}
                                                    scope="col"
                                                    className="px-5 py-3 text-[0.62rem] font-bold tracking-[0.14em] whitespace-nowrap text-muted-foreground uppercase"
                                                >
                                                    {column.label}
                                                </th>
                                            ))}
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-border">
                                        {visibleRows.map((row) => (
                                            <tr
                                                key={row.id}
                                                className="transition-colors hover:bg-upel-cloud/50 dark:hover:bg-muted/30"
                                            >
                                                {columns.map((column) => {
                                                    const reviewCount =
                                                        row.review?.count ?? 0;
                                                    const reviewLabels =
                                                        row.review?.labels ??
                                                        [];

                                                    if (
                                                        column.key === 'actions'
                                                    ) {
                                                        return (
                                                            <td
                                                                key={column.key}
                                                                className="px-5 py-3.5 align-middle"
                                                            >
                                                                {row.actions ? (
                                                                    <div className="flex flex-wrap items-center gap-1.5">
                                                                        <Link
                                                                            href={
                                                                                row
                                                                                    .actions
                                                                                    .view_url
                                                                            }
                                                                            aria-label={
                                                                                reviewCount >
                                                                                0
                                                                                    ? `Ver perfil de ${row.actions.student_name}: ${reviewCount} solicitud${reviewCount === 1 ? '' : 'es'} de revisión pendiente${reviewCount === 1 ? '' : 's'}`
                                                                                    : `Ver perfil de ${row.actions.student_name}`
                                                                            }
                                                                            title={
                                                                                reviewCount >
                                                                                0
                                                                                    ? `Solicitudes pendientes: ${reviewLabels.join(', ')}`
                                                                                    : 'Ver perfil'
                                                                            }
                                                                            className="relative inline-flex size-8 items-center justify-center rounded-lg border border-border text-upel-blue transition-colors hover:bg-upel-cloud dark:hover:bg-muted"
                                                                        >
                                                                            <Eye className="size-3.5" />
                                                                            {reviewCount >
                                                                            0 ? (
                                                                                <span className="absolute -top-1.5 -right-1.5 flex min-h-4 min-w-4 items-center justify-center rounded-full bg-red-600 px-1 text-[0.6rem] font-extrabold text-white">
                                                                                    {reviewCount >
                                                                                    9
                                                                                        ? '9+'
                                                                                        : reviewCount}
                                                                                </span>
                                                                            ) : null}
                                                                        </Link>
                                                                        {row
                                                                            .actions
                                                                            .edit_url ? (
                                                                            <Link
                                                                                href={
                                                                                    row
                                                                                        .actions
                                                                                        .edit_url
                                                                                }
                                                                                aria-label={`Editar perfil de ${row.actions.student_name}`}
                                                                                title="Editar perfil"
                                                                                className="inline-flex size-8 items-center justify-center rounded-lg border border-border text-upel-navy transition-colors hover:bg-upel-cloud dark:text-foreground dark:hover:bg-muted"
                                                                            >
                                                                                <Pencil className="size-3.5" />
                                                                            </Link>
                                                                        ) : null}
                                                                        {row
                                                                            .actions
                                                                            .delete_url ? (
                                                                            <button
                                                                                type="button"
                                                                                onClick={() =>
                                                                                    setRowToDelete(
                                                                                        row,
                                                                                    )
                                                                                }
                                                                                aria-label={`Eliminar cuenta de ${row.actions.student_name}`}
                                                                                title="Eliminar cuenta"
                                                                                className="inline-flex size-8 items-center justify-center rounded-lg border border-red-200 text-red-700 transition-colors hover:bg-red-50"
                                                                            >
                                                                                <Trash2 className="size-3.5" />
                                                                            </button>
                                                                        ) : null}
                                                                        {reviewCount >
                                                                        0 ? (
                                                                            <Link
                                                                                href={
                                                                                    row
                                                                                        .actions
                                                                                        .view_url
                                                                                }
                                                                                title={`Solicitudes pendientes: ${reviewLabels.join(', ')}`}
                                                                                className="inline-flex max-w-44 items-center gap-1 rounded-full bg-amber-100 px-2.5 py-1 text-[0.6rem] font-bold text-amber-800 transition-colors hover:bg-amber-200"
                                                                            >
                                                                                <span className="truncate">
                                                                                    Revisión{' '}
                                                                                    {
                                                                                        reviewLabels[0]
                                                                                    }
                                                                                </span>
                                                                                {reviewCount >
                                                                                1 ? (
                                                                                    <span className="shrink-0">
                                                                                        +
                                                                                        {reviewCount -
                                                                                            1}
                                                                                    </span>
                                                                                ) : null}
                                                                            </Link>
                                                                        ) : null}
                                                                    </div>
                                                                ) : null}
                                                            </td>
                                                        );
                                                    }

                                                    const value =
                                                        row.cells[column.key] ??
                                                        '—';
                                                    const tone =
                                                        row.tones?.[column.key];

                                                    return (
                                                        <td
                                                            key={column.key}
                                                            className="max-w-[320px] px-5 py-3.5 align-middle text-xs font-medium text-foreground"
                                                        >
                                                            {row.url &&
                                                            column.key ===
                                                                'student' ? (
                                                                <Link
                                                                    href={
                                                                        row.url
                                                                    }
                                                                    className="font-bold text-upel-blue hover:underline"
                                                                >
                                                                    {value}
                                                                </Link>
                                                            ) : tone ? (
                                                                <ToneBadge
                                                                    tone={
                                                                        tone as Tone
                                                                    }
                                                                >
                                                                    {value}
                                                                </ToneBadge>
                                                            ) : (
                                                                <span className="leading-relaxed">
                                                                    {value}
                                                                </span>
                                                            )}
                                                        </td>
                                                    );
                                                })}
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>

                            {isStudents && pageCount > 1 ? (
                                <div className="flex flex-wrap items-center justify-between gap-3 border-t border-border px-5 py-4">
                                    <p className="text-xs text-muted-foreground">
                                        Página {currentPage} de {pageCount}
                                    </p>
                                    <div className="flex items-center gap-2">
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            disabled={currentPage <= 1}
                                            onClick={() =>
                                                setPage((value) =>
                                                    Math.max(1, value - 1),
                                                )
                                            }
                                        >
                                            Anterior
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            disabled={currentPage >= pageCount}
                                            onClick={() =>
                                                setPage((value) =>
                                                    Math.min(
                                                        pageCount,
                                                        value + 1,
                                                    ),
                                                )
                                            }
                                        >
                                            Siguiente
                                        </Button>
                                    </div>
                                </div>
                            ) : null}
                        </>
                    )}
                </section>
            </div>
        </>
    );
}
