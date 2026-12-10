import { useState } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import { Clock3, Database, Download, HardDrive, Loader2, Save, ShieldCheck, Trash2 } from 'lucide-react';
import { PageHeader } from '@/components/portal/page-header';
import { ToneBadge } from '@/components/portal/tone-badge';
import { ConfirmDialog } from '@/components/ui/confirm-dialog';

type BackupRow = {
    id: number;
    name: string;
    type: string;
    type_label: string;
    disk: string;
    disk_label: string;
    path: string;
    size_bytes: number;
    origin: string;
    origin_label: string;
    status: string;
    status_label: string;
    error_message: string | null;
    user_name: string | null;
    created_at: string | null;
    download_url: string;
    delete_url: string;
};

type Props = {
    settings: {
        enabled: boolean;
        frequency: 'daily' | 'weekly' | 'monthly';
        time: string;
        retention_count: number;
        auto_files: 'none' | 'private' | 'public' | 'both';
        disk: string;
        disk_label: string;
    };
    backups: BackupRow[];
};

function humanSize(bytes: number | null | undefined): string {
    if (!bytes) return '0 B';
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${Math.round(bytes / 1024)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

export default function AdminBackupsPage({ settings, backups }: Props) {
    const [runOpen, setRunOpen] = useState(false);
    const [running, setRunning] = useState(false);
    const [backupToDelete, setBackupToDelete] = useState<BackupRow | null>(null);
    const [deleting, setDeleting] = useState(false);

    const [runType, setRunType] = useState<'database' | 'files_private' | 'files_public' | 'all'>('database');

    const form = useForm({
        enabled: settings.enabled,
        frequency: settings.frequency,
        time: settings.time,
        retention_count: settings.retention_count,
        auto_files: settings.auto_files ?? 'both',
    });

    const saveSettings = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/administracion/panel/respaldos/configuracion', { preserveScroll: true });
    };

    const runNow = () => {
        setRunning(true);
        router.post('/administracion/panel/respaldos/ejecutar', { type: runType }, {
            preserveScroll: true,
            onSuccess: () => setRunOpen(false),
            onFinish: () => setRunning(false),
        });
    };

    const confirmDelete = () => {
        if (!backupToDelete) return;
        setDeleting(true);
        router.delete(backupToDelete.delete_url, {
            preserveScroll: true,
            onSuccess: () => setBackupToDelete(null),
            onFinish: () => setDeleting(false),
        });
    };

    return (
        <>
            <Head title="Respaldos" />

            <div className="space-y-6">
                <PageHeader
                    eyebrow="Sistema"
                    title="Respaldos de base de datos"
                    description="Gestiona respaldos manuales y automáticos de la base de datos. En producción se almacenan en Backblaze B2; en desarrollo en disco local."
                    actions={
                        <div className="flex flex-wrap items-center gap-2">
                            <select
                                value={runType}
                                onChange={(e) => setRunType(e.target.value as 'database' | 'files_private' | 'files_public' | 'all')}
                                className="h-10 rounded-xl border border-border bg-white px-3 text-xs font-semibold text-foreground dark:bg-muted"
                                aria-label="Tipo de respaldo"
                            >
                                <option value="database">Base de datos</option>
                                <option value="files_private">Archivos (private/)</option>
                                <option value="files_public">Archivos (public/)</option>
                                <option value="all">Todo (BD + archivos)</option>
                            </select>
                            <button
                                type="button"
                                onClick={() => setRunOpen(true)}
                                className="inline-flex items-center gap-2 rounded-xl bg-upel-navy px-4 py-2.5 text-xs font-bold text-white transition-colors hover:bg-upel-navy/90 disabled:opacity-60"
                            >
                                <Database className="h-4 w-4" />
                                Crear respaldo ahora
                            </button>
                        </div>
                    }
                />

                <div className="grid gap-4 lg:grid-cols-3">
                    <section className="rounded-2xl border border-border/70 bg-white p-5 shadow-sm dark:bg-card lg:col-span-2">
                        <div className="flex items-center justify-between gap-3">
                            <div>
                                <h2 className="text-sm font-extrabold text-upel-navy dark:text-foreground">Configuración automática</h2>
                                <p className="mt-1 text-[0.7rem] text-muted-foreground">Programa respaldos automáticos y define la retención.</p>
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
                                <label className="mb-1.5 block text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase">Retención máxima</label>
                                <input
                                    type="number"
                                    min={1}
                                    max={100}
                                    value={form.data.retention_count}
                                    onChange={(e) => form.setData('retention_count', Number(e.target.value))}
                                    className="h-10 w-full rounded-xl border border-border bg-white px-3 text-sm dark:bg-muted"
                                />
                                <p className="mt-1 text-[0.65rem] text-muted-foreground">Cantidad de respaldos completados a conservar por tipo.</p>
                            </div>

                            <div>
                                <label className="mb-1.5 block text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase">Archivos en automático</label>
                                <select
                                    value={form.data.auto_files}
                                    onChange={(e) => form.setData('auto_files', e.target.value as Props['settings']['auto_files'])}
                                    className="h-10 w-full rounded-xl border border-border bg-white px-3 text-sm dark:bg-muted"
                                >
                                    <option value="both">Private + Public</option>
                                    <option value="private">Solo private/</option>
                                    <option value="public">Solo public/</option>
                                    <option value="none">Ninguno (solo BD)</option>
                                </select>
                            </div>

                            <div className="flex items-end">
                                <button
                                    type="submit"
                                    disabled={form.processing}
                                    className="inline-flex h-10 items-center gap-2 rounded-xl bg-upel-navy px-4 text-xs font-bold text-white hover:bg-upel-navy/90 disabled:opacity-60"
                                >
                                    {form.processing ? <Loader2 className="h-4 w-4 animate-spin" /> : <Save className="h-4 w-4" />}
                                    {form.processing ? 'Guardando...' : 'Guardar configuración'}
                                </button>
                            </div>
                        </form>
                    </section>

                    <section className="rounded-2xl border border-border/70 bg-white p-5 shadow-sm dark:bg-card">
                        <h2 className="text-sm font-extrabold text-upel-navy dark:text-foreground">Estado</h2>
                        <div className="mt-4 space-y-4 text-sm">
                            <div className="flex items-start gap-3">
                                <HardDrive className="mt-0.5 h-4 w-4 text-upel-blue" />
                                <div>
                                    <p className="font-semibold text-foreground">Disco activo</p>
                                    <p className="text-xs text-muted-foreground">{settings.disk_label}</p>
                                </div>
                            </div>
                            <div className="flex items-start gap-3">
                                <Clock3 className="mt-0.5 h-4 w-4 text-upel-blue" />
                                <div>
                                    <p className="font-semibold text-foreground">Programación</p>
                                    <p className="text-xs text-muted-foreground">
                                        {form.data.enabled ? `${form.data.frequency === 'daily' ? 'Diario' : form.data.frequency === 'weekly' ? 'Semanal' : 'Mensual'} a las ${form.data.time}` : 'Desactivada'}
                                    </p>
                                </div>
                            </div>
                            <div className="flex items-start gap-3">
                                <ShieldCheck className="mt-0.5 h-4 w-4 text-upel-blue" />
                                <div>
                                    <p className="font-semibold text-foreground">Retención</p>
                                    <p className="text-xs text-muted-foreground">Últimos {form.data.retention_count} respaldos completados.</p>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>

                <section className="overflow-hidden rounded-2xl border border-border/70 bg-white shadow-sm dark:bg-card">
                    <div className="border-b border-border px-5 py-4">
                        <h2 className="text-sm font-extrabold text-upel-navy dark:text-foreground">Historial de respaldos</h2>
                        <p className="mt-0.5 text-[0.7rem] text-muted-foreground">Últimos respaldos registrados. Los manuales se ejecutan inmediatamente.</p>
                    </div>
                    {backups.length === 0 ? (
                        <div className="px-5 py-10 text-center text-xs text-muted-foreground">Aún no hay respaldos registrados.</div>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[900px] border-collapse text-left">
                                <thead>
                                    <tr className="bg-upel-cloud/70 dark:bg-muted/50">
                                        <th className="px-4 py-3 text-[0.62rem] font-bold tracking-[0.14em] text-muted-foreground uppercase">Fecha</th>
                                        <th className="px-4 py-3 text-[0.62rem] font-bold tracking-[0.14em] text-muted-foreground uppercase">Tipo</th>
                                        <th className="px-4 py-3 text-[0.62rem] font-bold tracking-[0.14em] text-muted-foreground uppercase">Archivo</th>
                                        <th className="px-4 py-3 text-[0.62rem] font-bold tracking-[0.14em] text-muted-foreground uppercase">Origen</th>
                                        <th className="px-4 py-3 text-[0.62rem] font-bold tracking-[0.14em] text-muted-foreground uppercase">Almacenamiento</th>
                                        <th className="px-4 py-3 text-[0.62rem] font-bold tracking-[0.14em] text-muted-foreground uppercase">Tamaño</th>
                                        <th className="px-4 py-3 text-[0.62rem] font-bold tracking-[0.14em] text-muted-foreground uppercase">Estado</th>
                                        <th className="px-4 py-3 text-right text-[0.62rem] font-bold tracking-[0.14em] text-muted-foreground uppercase">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {backups.map((backup) => (
                                        <tr key={backup.id} className="border-t border-border/70 align-middle">
                                            <td className="px-4 py-3 text-xs text-foreground">{backup.created_at ?? '—'}</td>
                                            <td className="px-4 py-3 text-xs text-muted-foreground">{backup.type_label}</td>
                                            <td className="px-4 py-3">
                                                <p className="text-xs font-semibold text-foreground">{backup.name}</p>
                                                <p className="mt-0.5 text-[0.62rem] text-muted-foreground">{backup.path}</p>
                                                {backup.error_message ? <p className="mt-1 max-w-md text-[0.65rem] text-red-600">{backup.error_message}</p> : null}
                                            </td>
                                            <td className="px-4 py-3 text-xs text-muted-foreground">{backup.origin_label}</td>
                                            <td className="px-4 py-3 text-xs text-muted-foreground">{backup.disk_label}</td>
                                            <td className="px-4 py-3 text-xs text-muted-foreground">{humanSize(backup.size_bytes)}</td>
                                            <td className="px-4 py-3">
                                                <ToneBadge tone={backup.status === 'completed' ? 'green' : 'red'}>{backup.status_label}</ToneBadge>
                                            </td>
                                            <td className="px-4 py-3">
                                                <div className="flex justify-end gap-2">
                                                    {backup.status === 'completed' ? (
                                                        <a href={backup.download_url} className="inline-flex items-center gap-1.5 rounded-lg border border-border px-2.5 py-2 text-[0.66rem] font-bold text-upel-navy hover:bg-upel-cloud dark:text-foreground dark:hover:bg-muted">
                                                            <Download className="h-3.5 w-3.5" /> Descargar
                                                        </a>
                                                    ) : null}
                                                    <button type="button" onClick={() => setBackupToDelete(backup)} className="inline-flex items-center gap-1.5 rounded-lg border border-red-200 px-2.5 py-2 text-[0.66rem] font-bold text-red-700 hover:bg-red-50 dark:border-red-900/50 dark:text-red-400 dark:hover:bg-red-950/30">
                                                        <Trash2 className="h-3.5 w-3.5" /> Eliminar
                                                    </button>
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

            <ConfirmDialog
                open={runOpen}
                onOpenChange={setRunOpen}
                title="¿Crear respaldo ahora?"
                description={`Se generará el respaldo seleccionado (${runType === 'database' ? 'Base de datos' : runType === 'all' ? 'BD + archivos private/public' : runType === 'files_private' ? 'Archivos private/' : 'Archivos public/'}) y se guardará en el disco configurado.`}
                confirmLabel={running ? 'Creando respaldo...' : 'Sí, crear respaldo'}
                variant="primary"
                processing={running}
                onConfirm={runNow}
            />

            <ConfirmDialog
                open={backupToDelete !== null}
                onOpenChange={(open) => { if (!open) setBackupToDelete(null); }}
                title={backupToDelete ? `¿Eliminar respaldo "${backupToDelete.name}"?` : 'Eliminar respaldo'}
                description="Se eliminará el archivo del respaldo del almacenamiento y su registro en el historial. Esta acción no se puede deshacer."
                confirmLabel={deleting ? 'Eliminando...' : 'Sí, eliminar respaldo'}
                variant="destructive"
                processing={deleting}
                onConfirm={confirmDelete}
            />
        </>
    );
}
