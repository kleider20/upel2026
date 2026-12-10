import { Head, Link, useForm } from '@inertiajs/react';
import { CalendarClock, Clock3, Database, FolderArchive, HardDrive, Save, ShieldCheck, Trash2 } from 'lucide-react';
import { PageHeader } from '@/components/portal/page-header';
import { ToneBadge } from '@/components/portal/tone-badge';

type Props = {
    settings: {
        enabled: boolean;
        frequency: 'daily' | 'weekly' | 'monthly';
        time: string;
        retention_count: number;
        auto_files: 'none' | 'private' | 'public' | 'both';
        disk: string;
        trash_retention_days: 15 | 30;
        disk_label: string;
    };
    disk_options: Array<{ value: 'local' | 'b2_backups'; label: string; description: string }>;
    b2: {
        bucket: string;
        region: string;
        endpoint: string;
        configured: boolean;
    };
    summary: {
        database: number;
        files_private: number;
        files_public: number;
        trashed: number;
        last_backup_at: string | null;
    };
};

const frequencyLabel: Record<Props['settings']['frequency'], string> = {
    daily: 'Diario',
    weekly: 'Semanal',
    monthly: 'Mensual',
};

const autoFilesLabel: Record<Props['settings']['auto_files'], string> = {
    none: 'Solo Base de Datos',
    private: 'Base de Datos + Private',
    public: 'Base de Datos + Public',
    both: 'Todo: Base de Datos + Private + Public',
};

export default function AdminBackupsSchedulePage({ settings, disk_options, b2, summary }: Props) {
    const form = useForm({
        enabled: settings.enabled,
        frequency: settings.frequency,
        time: settings.time,
        retention_count: settings.retention_count,
        auto_files: settings.auto_files ?? 'both',
        disk: (settings.disk === 'backup' ? 'local' : (settings.disk === 'b2' ? 'b2_backups' : settings.disk)) as 'local' | 'b2_backups',
        trash_retention_days: settings.trash_retention_days,
    });

    const saveSettings = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/administracion/panel/respaldos/configuracion', { preserveScroll: true });
    };

    return (
        <>
            <Head title="Programar respaldos" />

            <div className="space-y-6">
                <PageHeader
                    eyebrow="Sistema"
                    title="Programar respaldos"
                    description="Configura y monitorea la programación automática de respaldos. Los respaldos manuales y el historial se gestionan en los módulos de Base de Datos y Gestión de archivos."
                    actions={
                        <div className="flex flex-wrap gap-2">
                            <Link
                                href="/administracion/panel/gestor-base-datos"
                                className="inline-flex items-center gap-2 rounded-xl border border-border bg-white px-4 py-2.5 text-xs font-bold text-upel-navy transition-colors hover:bg-upel-cloud dark:bg-card dark:text-foreground"
                            >
                                <Database className="h-4 w-4" />
                                Gestión de base de datos
                            </Link>
                            <Link
                                href="/administracion/panel/gestion-archivos"
                                className="inline-flex items-center gap-2 rounded-xl border border-border bg-white px-4 py-2.5 text-xs font-bold text-upel-navy transition-colors hover:bg-upel-cloud dark:bg-card dark:text-foreground"
                            >
                                <FolderArchive className="h-4 w-4" />
                                Gestión de archivos
                            </Link>
                            <Link
                                href="/administracion/panel/respaldos/papelera"
                                className="inline-flex items-center gap-2 rounded-xl border border-border bg-white px-4 py-2.5 text-xs font-bold text-upel-navy transition-colors hover:bg-upel-cloud dark:bg-card dark:text-foreground"
                            >
                                <Trash2 className="h-4 w-4" />
                                Papelera ({summary.trashed})
                            </Link>
                        </div>
                    }
                />

                <div className="grid gap-4 lg:grid-cols-3">
                    <section className="rounded-2xl border border-border/70 bg-white p-5 shadow-sm dark:bg-card lg:col-span-2">
                        <div className="flex items-center justify-between gap-3">
                            <div>
                                <h2 className="text-sm font-extrabold text-upel-navy dark:text-foreground">Configuración automática</h2>
                                <p className="mt-1 text-[0.7rem] text-muted-foreground">
                                    Define cuándo y qué respaldar automáticamente. La base de datos siempre se incluye cuando hay respaldo automático.
                                </p>
                            </div>
                            <ToneBadge tone={form.data.enabled ? 'green' : 'amber'}>
                                {form.data.enabled ? 'Automático activo' : 'Automático desactivado'}
                            </ToneBadge>
                        </div>

                        <form onSubmit={saveSettings} className="mt-5 grid gap-4 sm:grid-cols-2">
                            <label className="flex items-center gap-3 rounded-xl border border-border px-4 py-3 text-sm font-semibold text-foreground sm:col-span-2">
                                <input
                                    type="checkbox"
                                    checked={form.data.enabled}
                                    onChange={(e) => form.setData('enabled', e.target.checked)}
                                    className="size-4 rounded border-border"
                                />
                                Activar respaldos automáticos
                            </label>

                            <div>
                                <label className="mb-1.5 block text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase">Frecuencia</label>
                                <select
                                    value={form.data.frequency}
                                    onChange={(e) => form.setData('frequency', e.target.value as Props['settings']['frequency'])}
                                    className="h-10 w-full rounded-xl border border-border bg-white px-3 text-sm dark:bg-muted"
                                >
                                    <option value="daily">Diario</option>
                                    <option value="weekly">Semanal</option>
                                    <option value="monthly">Mensual</option>
                                </select>
                            </div>

                            <div>
                                <label className="mb-1.5 block text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase">Hora de ejecución</label>
                                <input
                                    type="time"
                                    value={form.data.time}
                                    onChange={(e) => form.setData('time', e.target.value)}
                                    className="h-10 w-full rounded-xl border border-border bg-white px-3 text-sm dark:bg-muted"
                                />
                            </div>

                            <div>
                                <label className="mb-1.5 block text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase">Qué respaldar automáticamente</label>
                                <select
                                    value={form.data.auto_files}
                                    onChange={(e) => form.setData('auto_files', e.target.value as Props['settings']['auto_files'])}
                                    className="h-10 w-full rounded-xl border border-border bg-white px-3 text-sm dark:bg-muted"
                                >
                                    <option value="none">{autoFilesLabel.none}</option>
                                    <option value="private">{autoFilesLabel.private}</option>
                                    <option value="public">{autoFilesLabel.public}</option>
                                    <option value="both">{autoFilesLabel.both}</option>
                                </select>
                            </div>

                            <div>
                                <label className="mb-1.5 block text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase">Almacenamiento de respaldos</label>
                                <select
                                    value={form.data.disk}
                                    onChange={(e) => form.setData('disk', e.target.value as 'local' | 'b2_backups')}
                                    className="h-10 w-full rounded-xl border border-border bg-white px-3 text-sm dark:bg-muted"
                                >
                                    {disk_options.map((option) => (
                                        <option key={option.value} value={option.value}>
                                            {option.label}
                                        </option>
                                    ))}
                                </select>
                                <p className="mt-1 text-[0.65rem] text-muted-foreground">
                                    {form.data.disk === 'b2_backups'
                                        ? `Backblaze B2 · Bucket: ${b2.bucket || 'no configurado'} · Endpoint: ${b2.endpoint || 'no configurado'}`
                                        : 'Local (servidor) · storage/app/backup'}
                                </p>
                            </div>

                            <div>
                                <label className="mb-1.5 block text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase">Retención máxima</label>
                                <input
                                    type="number"
                                    min={1}
                                    max={100}
                                    value={form.data.retention_count}
                                    onChange={(e) => form.setData('retention_count', Number(e.target.value))}
                                    className="h-10 w-full rounded-xl border border-border bg-white px-3 text-sm dark:bg-muted"
                                />
                                <p className="mt-1 text-[0.65rem] text-muted-foreground">Últimos N respaldos completados a conservar por tipo.</p>
                            </div>

                            <div>
                                <label className="mb-1.5 block text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase">Retención de papelera</label>
                                <select
                                    value={form.data.trash_retention_days}
                                    onChange={(e) => form.setData('trash_retention_days', Number(e.target.value) as 15 | 30)}
                                    className="h-10 w-full rounded-xl border border-border bg-white px-3 text-sm dark:bg-muted"
                                >
                                    <option value={15}>15 días</option>
                                    <option value={30}>30 días</option>
                                </select>
                                <p className="mt-1 text-[0.65rem] text-muted-foreground">
                                    Tiempo que un respaldo permanece en la papelera antes de eliminarse permanentemente.
                                </p>
                            </div>

                            <div className="flex items-end sm:col-span-2">
                                <button
                                    type="submit"
                                    disabled={form.processing}
                                    className="inline-flex h-10 items-center gap-2 rounded-xl bg-upel-navy px-4 text-xs font-bold text-white hover:bg-upel-navy/90 disabled:opacity-60"
                                >
                                    <Save className="h-4 w-4" />
                                    {form.processing ? 'Guardando...' : 'Guardar configuración'}
                                </button>
                            </div>
                        </form>
                    </section>

                    <section className="rounded-2xl border border-border/70 bg-white p-5 shadow-sm dark:bg-card">
                        <h2 className="text-sm font-extrabold text-upel-navy dark:text-foreground">Estado del scheduler</h2>
                        <div className="mt-4 space-y-4 text-sm">
                            <div className="flex items-start gap-3">
                                <ShieldCheck className="mt-0.5 h-4 w-4 text-upel-blue" />
                                <div>
                                    <p className="font-semibold text-foreground">Estado</p>
                                    <p className="text-xs text-muted-foreground">{form.data.enabled ? 'Activo' : 'Desactivado'}</p>
                                </div>
                            </div>
                            <div className="flex items-start gap-3">
                                <HardDrive className="mt-0.5 h-4 w-4 text-upel-blue" />
                                <div>
                                    <p className="font-semibold text-foreground">Disco activo</p>
                                    <p className="text-xs text-muted-foreground">{settings.disk_label}</p>
                                    {form.data.disk === 'b2_backups' ? (
                                        <p className="mt-1 text-[0.65rem] text-muted-foreground">
                                            B2_BUCKET: {b2.bucket || '—'} · B2_ENDPOINT: {b2.endpoint || '—'}
                                        </p>
                                    ) : null}
                                </div>
                            </div>
                            <div className="flex items-start gap-3">
                                <Clock3 className="mt-0.5 h-4 w-4 text-upel-blue" />
                                <div>
                                    <p className="font-semibold text-foreground">Programación</p>
                                    <p className="text-xs text-muted-foreground">
                                        {form.data.enabled
                                            ? `${frequencyLabel[form.data.frequency]} a las ${form.data.time} · ${autoFilesLabel[form.data.auto_files]}`
                                            : 'Desactivada'}
                                    </p>
                                </div>
                            </div>
                            <div className="flex items-start gap-3">
                                <CalendarClock className="mt-0.5 h-4 w-4 text-upel-blue" />
                                <div>
                                    <p className="font-semibold text-foreground">Último respaldo completado</p>
                                    <p className="text-xs text-muted-foreground">{summary.last_backup_at ?? 'Sin registros'}</p>
                                </div>
                            </div>
                        </div>

                        <div className="mt-5 rounded-xl border border-border/70 bg-upel-cloud/40 p-3 text-[0.68rem] text-muted-foreground dark:bg-muted/30">
                            <p className="font-semibold text-foreground">Historial por módulo</p>
                            <p className="mt-1">BD: {summary.database} completado(s).</p>
                            <p>Private: {summary.files_private} completado(s).</p>
                            <p>Public: {summary.files_public} completado(s).</p>
                            <p>En papelera: {summary.trashed} respaldo(s).</p>
                        </div>
                    </section>
                </div>
            </div>
        </>
    );
}
