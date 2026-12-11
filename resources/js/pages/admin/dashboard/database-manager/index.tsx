import { useState } from 'react';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft, Database, Download, HardDrive, RefreshCw, ShieldCheck, Trash2 } from 'lucide-react';
import { ToneBadge, type Tone } from '@/components/portal/tone-badge';
import { ConfirmDialog } from '@/components/ui/confirm-dialog';
import { dashboard as adminDashboard } from '@/routes/admin';
import {
    backup as backupRoute,
    checkHealth as checkHealthRoute,
    syncGlobal as syncGlobalRoute,
    switchMethod as switchRoute,
} from '@/routes/admin/database-manager';

type Connection = {
    id: number;
    name: string;
    display_name: string;
    status: string;
    is_active: boolean;
    auto_fallback: boolean;
    is_healthy: boolean;
    health_error: string | null;
    size: number;
    last_modified: string | null;
};

type BackupRow = {
    id: number;
    name: string;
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

type StorageMode = 'local' | 'b2' | 'both';

type Props = {
    connections: Connection[];
    backups: BackupRow[];
    storage_settings?: {
        database_storage_mode: StorageMode;
        db_backups_storage_mode: StorageMode;
    };
};

function humanSize(bytes: number): string {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${Math.round(bytes / 1024)} KB`;

    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

/** Database management panel. | Panel de gestión de base de datos. */
export default function AdminDatabaseManagerPage({ connections, backups, storage_settings }: Props) {
    const [runOpen, setRunOpen] = useState(false);
    // EN: Defensive default prevents crashes when the Inertia payload is stale or partial.
    // ES: Valor por defecto defensivo evita fallos cuando el payload de Inertia está desactualizado o parcial.
    const resolvedStorage = storage_settings ?? { database_storage_mode: 'local' as const, db_backups_storage_mode: 'local' as const };
    const storageForm = useForm({
        database_storage_mode: resolvedStorage.database_storage_mode,
        db_backups_storage_mode: resolvedStorage.db_backups_storage_mode,
    });
    const [running, setRunning] = useState(false);
    const [backupToDelete, setBackupToDelete] = useState<BackupRow | null>(null);
    const [deleting, setDeleting] = useState(false);

    const runBackup = () => {
        setRunning(true);
        router.post(backupRoute().url, {}, {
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
            <Head title="Gestión de base de datos" />

            <div className="space-y-6">
                <div className="rounded-2xl border border-border/70 bg-white p-6 shadow-sm dark:bg-card">
                    <div className="w-full">
                        <p className="text-[0.68rem] font-bold tracking-[0.18em] text-upel-blue uppercase">Sistema</p>
                        <h1 className="mt-2 font-display text-3xl leading-tight font-bold text-upel-navy sm:text-4xl dark:text-foreground">
                            Gestión de base de datos
                        </h1>
                        <p className="mt-2 text-sm leading-relaxed text-muted-foreground">
                            Verifica la salud de la base de datos, crea respaldos manuales y administra el historial de respaldos de base de datos.
                        </p>
                    </div>
                    <div className="mt-4 flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            onClick={() => router.post(checkHealthRoute().url, {}, { preserveScroll: true })}
                            className="inline-flex items-center gap-2 rounded-xl border border-border bg-white px-4 py-2.5 text-xs font-bold text-upel-navy transition-colors hover:bg-upel-cloud dark:bg-card dark:text-foreground"
                        >
                            <RefreshCw className="h-4 w-4" />
                            Verificar salud
                        </button>
                        <button
                            type="button"
                            onClick={() => setRunOpen(true)}
                            className="inline-flex items-center gap-2 rounded-xl bg-upel-navy px-4 py-2.5 text-xs font-bold text-white transition-colors hover:bg-upel-navy/90"
                        >
                            <HardDrive className="h-4 w-4" />
                            Crear respaldo de Base de Datos
                        </button>
                        <button
                            type="button"
                            onClick={() => router.post(syncGlobalRoute().url, {}, { preserveScroll: true })}
                            className="inline-flex items-center gap-2 rounded-xl border border-border bg-white px-4 py-2.5 text-xs font-bold text-upel-navy transition-colors hover:bg-upel-cloud dark:bg-card dark:text-foreground"
                        >
                            <Database className="h-4 w-4" />
                            Sincronizar global
                        </button>
                        <button
                            type="button"
                            onClick={() => router.post('/administracion/panel/gestor-base-datos/sincronizar-almacenamiento', {}, { preserveScroll: true })}
                            className="inline-flex items-center gap-2 rounded-xl border border-border bg-white px-4 py-2.5 text-xs font-bold text-upel-navy transition-colors hover:bg-upel-cloud dark:bg-card dark:text-foreground"
                        >
                            <RefreshCw className="h-4 w-4" />
                            Sincronizar con almacenamiento
                        </button>
                        <Link
                            href="/administracion/panel/respaldos/papelera"
                            className="inline-flex items-center gap-2 rounded-xl border border-border bg-white px-4 py-2.5 text-xs font-bold text-upel-navy transition-colors hover:bg-upel-cloud dark:bg-card dark:text-foreground"
                        >
                            <Trash2 className="h-4 w-4" />
                            Papelera de respaldos
                        </Link>
                        <Link
                            href={adminDashboard()}
                            className="inline-flex items-center gap-2 rounded-xl border border-border bg-white px-4 py-2.5 text-xs font-bold text-upel-navy transition-colors hover:bg-upel-cloud dark:bg-card dark:text-foreground"
                        >
                            <ArrowLeft className="h-4 w-4" />
                            Volver al panel
                        </Link>
                    </div>
                </div>

                <section className="rounded-2xl border border-border/70 bg-white p-5 shadow-sm dark:bg-card">
                    <h2 className="text-sm font-extrabold text-upel-navy dark:text-foreground">Destino de Almacenamiento de Base de Datos</h2>
                    <p className="mt-1 text-[0.7rem] text-muted-foreground">Configura de forma independiente dónde se guardan los snapshots/sincronizaciones y los respaldos ZIP de base de datos.</p>
                    <form onSubmit={(e) => { e.preventDefault(); storageForm.post('/administracion/panel/gestor-base-datos/almacenamiento', { preserveScroll: true }); }} className="mt-4 grid gap-4 md:grid-cols-2">
                        <div>
                            <label className="mb-1.5 block text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase">Snapshots / Sincronización de Base de Datos</label>
                            <select value={storageForm.data.database_storage_mode} onChange={(e) => storageForm.setData('database_storage_mode', e.target.value as StorageMode)} className="h-10 w-full rounded-xl border border-border bg-white px-3 text-sm dark:bg-muted">
                                <option value="local">Local</option>
                                <option value="b2">Backblaze B2 (respaldos-upel2026)</option>
                                <option value="both">Ambos (Local + B2)</option>
                            </select>
                            <p className="mt-1 text-[0.65rem] text-muted-foreground">Aplica a sincronizaciones/snapshots de base de datos.</p>
                        </div>
                        <div>
                            <label className="mb-1.5 block text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase">Respaldos de Base de Datos</label>
                            <select value={storageForm.data.db_backups_storage_mode} onChange={(e) => storageForm.setData('db_backups_storage_mode', e.target.value as StorageMode)} className="h-10 w-full rounded-xl border border-border bg-white px-3 text-sm dark:bg-muted">
                                <option value="local">Local (storage/app/backup/database/)</option>
                                <option value="b2">Backblaze B2 (respaldos-upel2026)</option>
                                <option value="both">Ambos (Local + B2)</option>
                            </select>
                            <p className="mt-1 text-[0.65rem] text-muted-foreground">Aplica a los ZIP de respaldo de base de datos.</p>
                        </div>
                        <div className="md:col-span-2">
                            <button type="submit" disabled={storageForm.processing} className="inline-flex h-10 items-center gap-2 rounded-xl bg-upel-navy px-4 text-xs font-bold text-white hover:bg-upel-navy/90 disabled:opacity-60">
                                {storageForm.processing ? 'Guardando...' : 'Guardar configuración de almacenamiento'}
                            </button>
                        </div>
                    </form>
                </section>

                <div className="rounded-2xl border border-amber-300 bg-amber-50 px-5 py-4 text-xs leading-relaxed text-amber-900 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
                    La base principal es la única fuente de verdad. Los respaldos manuales se guardan como ZIP en <code>backup/database/</code> (local o Backblaze B2 según configuración). La sincronización global aplica al snapshot SQLite legado.
                </div>

                <section className="overflow-hidden rounded-2xl border border-border/70 bg-white shadow-sm dark:bg-card">
                    <div className="border-b border-border px-5 py-4">
                        <h2 className="text-sm font-extrabold text-upel-navy dark:text-foreground">
                            Estado de la base de datos
                        </h2>
                    </div>
                    <div className="divide-y divide-border">
                        {connections.map((connection) => (
                            <div
                                key={connection.id}
                                className="flex flex-wrap items-center justify-between gap-4 px-5 py-4"
                            >
                                <div className="flex items-center gap-3">
                                    <Database className="h-5 w-5 text-upel-blue" />
                                    <div>
                                        <p className="text-sm font-bold text-upel-navy dark:text-foreground">
                                            {connection.display_name}
                                        </p>
                                        <p className="text-[0.68rem] text-muted-foreground">
                                            {humanSize(connection.size)}
                                            {connection.last_modified ? ` · ${connection.last_modified}` : ''}
                                            {connection.health_error ? ` · ${connection.health_error}` : ''}
                                        </p>
                                    </div>
                                </div>
                                <div className="flex flex-wrap items-center gap-2">
                                    {connection.is_active && <ToneBadge tone="blue">Activa</ToneBadge>}
                                    <ToneBadge tone={connection.is_healthy ? 'green' : ('red' as Tone)}>
                                        {connection.is_healthy ? 'Saludable' : 'Error'}
                                    </ToneBadge>
                                    {connection.auto_fallback && (
                                        <span className="inline-flex items-center gap-1 text-[0.65rem] font-bold text-muted-foreground">
                                            <ShieldCheck className="h-3.5 w-3.5" />
                                            Auto fallback
                                        </span>
                                    )}
                                    {!connection.is_active && (
                                        <button
                                            type="button"
                                            onClick={() => router.put(switchRoute().url, { name: connection.name }, { preserveScroll: true })}
                                            className="rounded-lg border border-border px-3 py-1.5 text-[0.68rem] font-bold text-upel-navy hover:bg-upel-cloud dark:text-foreground"
                                        >
                                            Marcar activa
                                        </button>
                                    )}
                                </div>
                            </div>
                        ))}
                    </div>
                </section>

                <section className="overflow-hidden rounded-2xl border border-border/70 bg-white shadow-sm dark:bg-card">
                    <div className="border-b border-border px-5 py-4">
                        <h2 className="text-sm font-extrabold text-upel-navy dark:text-foreground">Historial de respaldos de base de datos</h2>
                        <p className="mt-0.5 text-[0.7rem] text-muted-foreground">Solo respaldos de tipo Base de datos (backup/database/*.zip).</p>
                    </div>
                    {backups.length === 0 ? (
                        <div className="px-5 py-10 text-center text-xs text-muted-foreground">Aún no hay respaldos de base de datos registrados.</div>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[920px] border-collapse text-left">
                                <thead>
                                    <tr className="bg-upel-cloud/70 dark:bg-muted/50">
                                        <th className="px-4 py-3 text-[0.62rem] font-bold tracking-[0.14em] text-muted-foreground uppercase">Fecha</th>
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
                                        <tr key={backup.id} className="border-t border-border align-top">
                                            <td className="px-4 py-3 text-xs text-foreground">{backup.created_at ?? '—'}</td>
                                            <td className="px-4 py-3">
                                                <p className="text-xs font-semibold text-foreground">{backup.name}</p>
                                                <p className="mt-0.5 text-[0.62rem] text-muted-foreground">{backup.path}</p>
                                                {backup.error_message ? <p className="mt-1 max-w-md text-[0.65rem] text-red-600">{backup.error_message}</p> : null}
                                            </td>
                                            <td className="px-4 py-3 text-xs text-muted-foreground">{backup.origin_label}{backup.user_name ? ` · ${backup.user_name}` : ''}</td>
                                            <td className="px-4 py-3 text-xs text-muted-foreground">{backup.disk_label}</td>
                                            <td className="px-4 py-3 text-xs text-muted-foreground">{humanSize(backup.size_bytes)}</td>
                                            <td className="px-4 py-3">
                                                <ToneBadge tone={backup.status === 'completed' ? 'green' : 'red'}>
                                                    {backup.status_label}
                                                </ToneBadge>
                                            </td>
                                            <td className="px-4 py-3">
                                                <div className="flex justify-end gap-2">
                                                    {backup.status === 'completed' ? (
                                                        <a
                                                            href={backup.download_url}
                                                            className="inline-flex items-center gap-1.5 rounded-lg border border-border px-2.5 py-1.5 text-[0.66rem] font-bold text-foreground hover:bg-upel-cloud dark:hover:bg-muted"
                                                        >
                                                            <Download className="h-3.5 w-3.5" />
                                                            Descargar
                                                        </a>
                                                    ) : (
                                                        <span className="inline-flex cursor-not-allowed items-center gap-1.5 rounded-lg border border-border px-2.5 py-1.5 text-[0.66rem] font-bold text-muted-foreground opacity-50">
                                                            <Download className="h-3.5 w-3.5" />
                                                            Descargar
                                                        </span>
                                                    )}
                                                    <button
                                                        type="button"
                                                        onClick={() => setBackupToDelete(backup)}
                                                        className="inline-flex items-center gap-1.5 rounded-lg border border-red-200 px-2.5 py-1.5 text-[0.66rem] font-bold text-red-600 hover:bg-red-50 dark:border-red-500/30 dark:hover:bg-red-500/10"
                                                    >
                                                        <Trash2 className="h-3.5 w-3.5" />
                                                        Eliminar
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
                title="¿Crear respaldo de Base de Datos?"
                description="Se generará un respaldo de la base de datos en formato .zip y se guardará en backup/database/ en el disco configurado."
                confirmLabel={running ? 'Creando respaldo...' : 'Sí, crear respaldo'}
                variant="primary"
                processing={running}
                onConfirm={runBackup}
            />

            <ConfirmDialog
                open={backupToDelete !== null}
                onOpenChange={(open) => { if (!open) setBackupToDelete(null); }}
                title="¿Enviar respaldo a la papelera?"
                description={backupToDelete ? `Se enviará "${backupToDelete.name}" a la papelera. Podrás restaurarlo durante el período de retención configurado.` : ''}
                confirmLabel={deleting ? 'Enviando...' : 'Sí, enviar a la papelera'}
                variant="destructive"
                processing={deleting}
                onConfirm={confirmDelete}
            />
        </>
    );
}
