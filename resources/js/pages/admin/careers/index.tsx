import { useState } from 'react';
import type { FormEvent } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import { Column } from 'primereact/column';
import { DataTable } from 'primereact/datatable';
import {
    ArrowLeft,
    Filter,
    Pencil,
    Plus,
    Search,
    Trash2,
    X,
} from 'lucide-react';
import { PageHeader } from '@/components/portal/page-header';
import {
    ToneBadge,
    type Tone,
    toneClasses,
} from '@/components/portal/tone-badge';
import { cn } from '@/lib/utils';
import { ConfirmDialog } from '@/components/ui/confirm-dialog';
import { dashboard as adminDashboard } from '@/routes/admin';
import {
    create as careersCreate,
    index as careersIndex,
} from '@/routes/admin/careers';

type CareerOffering = {
    id: number;
    modality: string;
    modality_label: string;
    schedule: string;
    schedule_label: string;
    shift: string;
    shift_label: string;
    is_active: boolean;
};

type CampusOption = {
    id: number;
    name: string;
    code: string;
};

type CareerRow = {
    id: number;
    name: string;
    code: string;
    description: string | null;
    degree: string;
    program_label: string;
    icon: string | null;
    image_url: string | null;
    duration_periods: number;
    is_active: boolean;
    subjects_count: number;
    students_count: number;
    campuses: CampusOption[];
    offerings: CareerOffering[];
    edit_url: string;
    delete_url: string;
};

type Option = {
    value: string;
    label: string;
};

type Stat = {
    label: string;
    value: string;
    tone: string;
};

type Props = {
    careers: CareerRow[];
    filters: {
        search: string | null;
        modality: string | null;
        schedule: string | null;
        campus_id: number | null;
    };
    modalities: Option[];
    schedules: Option[];
    campuses: CampusOption[];
    sees_all_campuses: boolean;
    stats: Stat[];
    can_manage: boolean;
};

const modalityTone: Record<string, Tone> = {
    online: 'blue',
    presencial: 'green',
    mixta: 'gold',
};

/**
 * EN: Administrative careers listing with campus filter and PrimeReact DataTable.
 * ES: Listado administrativo de carreras con filtro por sede y DataTable de PrimeReact.
 */
export default function AdminCareersIndex({
    careers,
    filters,
    modalities,
    schedules,
    campuses,
    sees_all_campuses,
    stats,
    can_manage,
}: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [modality, setModality] = useState(filters.modality ?? '');
    const [schedule, setSchedule] = useState(filters.schedule ?? '');
    const [campusId, setCampusId] = useState(filters.campus_id ? String(filters.campus_id) : '');

    const applyFilters = (
        nextSearch: string,
        nextModality: string,
        nextSchedule: string,
        nextCampusId: string,
    ) => {
        const params: Record<string, string> = {};

        if (nextSearch.trim() !== '') {
            params.search = nextSearch.trim();
        }

        if (nextModality !== '') {
            params.modality = nextModality;
        }

        if (nextSchedule !== '') {
            params.schedule = nextSchedule;
        }

        if (sees_all_campuses && nextCampusId !== '') {
            params.campus_id = nextCampusId;
        }

        router.get(careersIndex.url(), params, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const submitSearch = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        applyFilters(search, modality, schedule, campusId);
    };

    const clearFilters = () => {
        setSearch('');
        setModality('');
        setSchedule('');
        setCampusId('');
        applyFilters('', '', '', '');
    };

    const [careerToDelete, setCareerToDelete] = useState<CareerRow | null>(null);
    const [deleting, setDeleting] = useState(false);

    const confirmDeleteCareer = () => {
        if (!careerToDelete) return;
        setDeleting(true);
        router.delete(careerToDelete.delete_url, {
            preserveScroll: true,
            onSuccess: () => setCareerToDelete(null),
            onFinish: () => setDeleting(false),
        });
    };

    const hasFilters =
        search.trim() !== '' || modality !== '' || schedule !== '' || (sees_all_campuses && campusId !== '');

    const careerBody = (row: CareerRow) => (
        <div className="flex min-w-[260px] items-start gap-3">
            {row.image_url ? (
                <img
                    src={row.image_url}
                    alt={`Imagen de ${row.name}`}
                    className="h-11 w-14 shrink-0 rounded-lg object-cover ring-1 ring-border"
                />
            ) : (
                <span className="flex size-11 shrink-0 items-center justify-center rounded-lg bg-upel-cloud text-xl ring-1 ring-border dark:bg-muted">
                    <span aria-hidden="true">{row.icon ?? '🎓'}</span>
                </span>
            )}
            <div className="min-w-0">
                <p className="text-xs font-bold text-foreground">{row.name}</p>
                <p className="mt-0.5 text-[0.65rem] text-muted-foreground">
                    {row.code} · {row.degree} · {row.program_label}
                </p>
            </div>
        </div>
    );

    const campusesBody = (row: CareerRow) => {
        if (row.campuses.length === 0) {
            return (
                <span className="inline-flex rounded-lg bg-upel-cloud px-2 py-1 text-[0.62rem] font-semibold text-muted-foreground ring-1 ring-border dark:bg-muted">
                    Institucional / Sin oferta asignada
                </span>
            );
        }

        return (
            <ul className="flex max-w-[260px] flex-wrap gap-1.5">
                {row.campuses.map((campus) => (
                    <li
                        key={campus.id}
                        className="inline-flex items-center rounded-lg bg-upel-blue/8 px-2 py-1 text-[0.62rem] font-bold text-upel-blue ring-1 ring-upel-blue/15 ring-inset dark:bg-upel-blue/15 dark:text-blue-200"
                        title={campus.name}
                    >
                        {campus.code ? `${campus.code} · ${campus.name}` : campus.name}
                    </li>
                ))}
            </ul>
        );
    };

    const offeringsBody = (row: CareerRow) => {
        if (row.offerings.length === 0) {
            return <span className="text-[0.65rem] font-semibold text-muted-foreground">Sin ofertas</span>;
        }

        return (
            <ul className="flex max-w-[360px] flex-wrap gap-1.5">
                {row.offerings.map((offering) => (
                    <li
                        key={offering.id}
                        className={cn(
                            'inline-flex flex-wrap items-center gap-1 rounded-lg px-2 py-1 text-[0.62rem] font-bold ring-1 ring-inset',
                            offering.is_active
                                ? (toneClasses[modalityTone[offering.modality] ?? 'blue'] ?? toneClasses.blue)
                                : 'bg-upel-cloud text-muted-foreground ring-border dark:bg-muted',
                        )}
                    >
                        <span>{offering.modality_label}</span>
                        <span aria-hidden="true" className="opacity-40">·</span>
                        <span className="font-semibold">{offering.schedule_label}</span>
                        <span aria-hidden="true" className="opacity-40">·</span>
                        <span className="font-semibold">{offering.shift_label}</span>
                    </li>
                ))}
            </ul>
        );
    };

    const statusBody = (row: CareerRow) => (
        <ToneBadge tone={row.is_active ? 'green' : 'slate'}>
            {row.is_active ? 'Activa' : 'Inactiva'}
        </ToneBadge>
    );

    const actionsBody = (row: CareerRow) => {
        if (!can_manage) {
            return <span className="text-[0.65rem] font-semibold text-muted-foreground">Solo lectura</span>;
        }

        return (
            <div className="flex items-center gap-2">
                <Link
                    href={row.edit_url}
                    className="inline-flex items-center gap-1.5 rounded-lg border border-border px-2.5 py-1.5 text-[0.65rem] font-bold text-upel-navy transition-colors hover:bg-upel-cloud dark:text-foreground dark:hover:bg-muted"
                >
                    <Pencil className="size-3.5" aria-hidden="true" />
                    Editar
                </Link>
                <button
                    type="button"
                    onClick={() => setCareerToDelete(row)}
                    className="inline-flex items-center gap-1.5 rounded-lg border border-red-200 px-2.5 py-1.5 text-[0.65rem] font-bold text-red-600 transition-colors hover:bg-red-50 dark:border-red-500/30 dark:text-red-300 dark:hover:bg-red-500/10"
                >
                    <Trash2 className="size-3.5" aria-hidden="true" />
                    Eliminar
                </button>
            </div>
        );
    };

    return (
        <>
            <Head title="Carreras" />

            <ConfirmDialog
                open={careerToDelete !== null}
                onOpenChange={(open) => { if (!open) setCareerToDelete(null); }}
                title={careerToDelete ? `¿Eliminar carrera "${careerToDelete.name}"?` : 'Eliminar carrera'}
                description="Esta acción eliminará la carrera seleccionada y no se puede deshacer."
                confirmLabel={deleting ? 'Eliminando...' : 'Sí, eliminar carrera'}
                variant="destructive"
                processing={deleting}
                onConfirm={confirmDeleteCareer}
            />

            <div className="space-y-6">
                <PageHeader
                    eyebrow="Gestión académica"
                    title="Carreras"
                    description="Administra la oferta académica y define en qué modalidades, horarios y turnos se imparte cada carrera."
                    actions={
                        <div className="flex flex-wrap items-center gap-2">
                            {can_manage ? (
                                <Link
                                    href={careersCreate()}
                                    className="inline-flex h-10 items-center gap-2 rounded-xl bg-[#0B2C5F] px-4 text-sm font-medium text-white shadow-sm transition-colors hover:bg-[#09224B]"
                                >
                                    <Plus className="h-3.5 w-3.5" />
                                    Agregar carrera
                                </Link>
                            ) : null}
                            <Link
                                href={adminDashboard()}
                                className="inline-flex h-10 items-center gap-2 rounded-xl border border-border bg-card px-4 text-sm font-medium text-foreground shadow-sm transition-colors hover:bg-muted"
                            >
                                <ArrowLeft className="h-3.5 w-3.5" />
                                Volver al panel
                            </Link>
                        </div>
                    }
                />

                <section aria-label="Resumen de carreras" className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    {stats.map((stat) => (
                        <div key={stat.label} className="rounded-2xl border border-border/70 bg-white p-5 shadow-sm dark:bg-card">
                            <p className="text-[0.66rem] font-bold tracking-[0.14em] text-muted-foreground uppercase">{stat.label}</p>
                            <p className="mt-2 font-display text-2xl leading-none font-bold text-upel-navy dark:text-foreground">{stat.value}</p>
                            <span className={cn('mt-3 inline-flex h-1.5 w-10 rounded-full', toneClasses[stat.tone as Tone] ?? toneClasses.blue)} aria-hidden="true" />
                        </div>
                    ))}
                </section>

                <section className="flex max-h-[calc(100vh-21rem)] min-h-[24rem] flex-col overflow-hidden rounded-2xl border border-border/70 bg-white shadow-sm dark:bg-card">
                    <div className="border-b border-border px-5 py-4">
                        <form onSubmit={submitSearch} className="flex flex-col gap-3 lg:flex-row lg:items-end">
                            <div className="flex-1">
                                <label htmlFor="career-search" className="mb-1.5 block text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase">Buscar</label>
                                <div className="relative">
                                    <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" aria-hidden="true" />
                                    <input
                                        id="career-search"
                                        type="search"
                                        value={search}
                                        onChange={(event) => setSearch(event.target.value)}
                                        placeholder="Nombre o código de la carrera"
                                        className="h-10 w-full rounded-xl border border-border bg-upel-cloud/50 pr-3 pl-9 text-xs font-medium text-foreground placeholder:text-muted-foreground focus:border-upel-blue focus:bg-white focus:outline-none dark:bg-muted/40 dark:focus:bg-card"
                                    />
                                </div>
                            </div>

                            {sees_all_campuses ? (
                                <div className="lg:w-64">
                                    <label htmlFor="career-campus" className="mb-1.5 block text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase">Sede / Núcleo</label>
                                    <select
                                        id="career-campus"
                                        value={campusId}
                                        onChange={(event) => setCampusId(event.target.value)}
                                        className="h-10 w-full rounded-xl border border-border bg-upel-cloud/50 px-3 text-xs font-semibold text-foreground focus:border-upel-blue focus:bg-white focus:outline-none dark:bg-muted/40 dark:focus:bg-card"
                                    >
                                        <option value="">Todas las sedes</option>
                                        {campuses.map((campus) => (
                                            <option key={campus.id} value={String(campus.id)}>
                                                {campus.code ? `${campus.code} - ${campus.name}` : campus.name}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                            ) : null}

                            <div className="lg:w-56">
                                <label htmlFor="career-modality" className="mb-1.5 block text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase">Modalidad</label>
                                <select
                                    id="career-modality"
                                    value={modality}
                                    onChange={(event) => setModality(event.target.value)}
                                    className="h-10 w-full rounded-xl border border-border bg-upel-cloud/50 px-3 text-xs font-semibold text-foreground focus:border-upel-blue focus:bg-white focus:outline-none dark:bg-muted/40 dark:focus:bg-card"
                                >
                                    <option value="">Todas</option>
                                    {modalities.map((option) => (
                                        <option key={option.value} value={option.value}>{option.label}</option>
                                    ))}
                                </select>
                            </div>

                            <div className="lg:w-52">
                                <label htmlFor="career-schedule" className="mb-1.5 block text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase">Horario</label>
                                <select
                                    id="career-schedule"
                                    value={schedule}
                                    onChange={(event) => setSchedule(event.target.value)}
                                    className="h-10 w-full rounded-xl border border-border bg-upel-cloud/50 px-3 text-xs font-semibold text-foreground focus:border-upel-blue focus:bg-white focus:outline-none dark:bg-muted/40 dark:focus:bg-card"
                                >
                                    <option value="">Todos</option>
                                    {schedules.map((option) => (
                                        <option key={option.value} value={option.value}>{option.label}</option>
                                    ))}
                                </select>
                            </div>

                            <div className="flex items-center gap-2">
                                <button type="submit" className="inline-flex h-10 items-center justify-center gap-2 rounded-xl bg-[#0B2C5F] px-4 text-sm font-medium text-white shadow-sm transition-colors hover:bg-[#09224B]">
                                    <Filter className="size-3.5" aria-hidden="true" />
                                    Filtrar
                                </button>
                                {hasFilters ? (
                                    <button type="button" onClick={clearFilters} className="inline-flex h-10 items-center justify-center gap-1.5 rounded-xl border border-border bg-card px-4 text-sm font-medium text-foreground transition-colors hover:bg-muted">
                                        <X className="size-3.5" aria-hidden="true" />
                                        Limpiar
                                    </button>
                                ) : null}
                            </div>
                        </form>
                    </div>

                    <div className="flex flex-wrap items-center justify-between gap-3 border-b border-border px-5 py-3">
                        <p className="text-xs text-muted-foreground">
                            {careers.length === 0 ? 'Sin carreras' : `${careers.length} carreras`}
                        </p>
                        <span className="rounded-full bg-upel-cloud px-3 py-1 text-[0.65rem] font-bold text-muted-foreground ring-1 ring-border dark:bg-muted">
                            Listado de carreras
                        </span>
                    </div>

                    <DataTable
                        value={careers}
                        dataKey="id"
                        paginator
                        rows={50}
                        rowsPerPageOptions={[10, 25, 50, 100]}
                        removableSort
                        scrollable
                        scrollHeight="flex"
                        emptyMessage="No se encontraron carreras con los filtros aplicados."
                        paginatorTemplate="FirstPageLink PrevPageLink PageLinks NextPageLink LastPageLink CurrentPageReport RowsPerPageDropdown"
                        currentPageReportTemplate="Mostrando {first} a {last} de {totalRecords}"
                        pt={{ root: { className: 'flex min-h-0 flex-1 flex-col overflow-hidden bg-card text-sm text-foreground' } }}
                    >
                        <Column field="name" header="Carrera" body={careerBody} sortable style={{ minWidth: '18rem' }} />
                        {sees_all_campuses ? (
                            <Column header="Sede / Núcleo" body={campusesBody} style={{ minWidth: '14rem' }} />
                        ) : null}
                        <Column header="Ofertas académicas" body={offeringsBody} style={{ minWidth: '18rem' }} />
                        <Column field="duration_periods" header="Duración" sortable body={(row: CareerRow) => <span className="text-xs font-semibold text-foreground">{row.duration_periods} periodos</span>} style={{ minWidth: '8rem' }} />
                        <Column field="subjects_count" header="Materias" sortable body={(row: CareerRow) => <span className="text-xs font-medium text-muted-foreground">{row.subjects_count}</span>} style={{ minWidth: '7rem' }} />
                        <Column field="students_count" header="Estudiantes" sortable body={(row: CareerRow) => <span className="text-xs font-medium text-muted-foreground">{row.students_count}</span>} style={{ minWidth: '7rem' }} />
                        <Column field="is_active" header="Estado" sortable body={statusBody} style={{ minWidth: '7rem' }} />
                        <Column header="Acciones" body={actionsBody} style={{ minWidth: '11rem' }} />
                    </DataTable>
                </section>
            </div>
        </>
    );
}
