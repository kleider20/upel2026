import { useState } from 'react';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { Archive, Download, FolderArchive, FolderOpen, HardDrive, Trash2 } from 'lucide-react';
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

type StorageMode = 'local' | 'b2' | 'both';

type Props = {
    disk: string;
    disk_label: string;
    document_disk: string;
    backups: BackupRow[];
    trashed_count: number;
    trash_url: string;
    storage_settings?: {
        documents_storage_mode: StorageMode;
        file_backups_storage_mode: StorageMode;
    };
};

type RunType = 'files_private' | 'files_public' | 'all';

function humanSize(bytes: number | null | undefined): string {
    if (!bytes) return '0 B';
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${Math.round(bytes / 1024)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

const runLabels: Record<RunType, { title: string; description: string; confirm: string }> = {
    files_private: {
        title: '¿Respaldar archivos Private?',
        description: 'Se generará un archivo .zip con el contenido de private/ (documentos y expedientes) y se guardará en backup/archivos/private/.',
        confirm: 'Sí, respaldar Private',
    },
    files_public: {
        title: '¿Respaldar archivos Public?',
        description: 'Se generará un archivo .zip con el contenido de public/ y se guardará en backup/archivos/public/.',
        confirm: 'Sí, respaldar Public',
    },
    all: {
        title: '¿Respaldar Private + Public?',
        description: 'Se generarán dos archivos .zip (private y public) en backup/archivos/. Esto puede tardar según el tamaño de los archivos.',
        confirm: 'Sí, respaldar todo',
    },
};

export default function AdminFileBackupsPage({ disk_label, document_disk, backups, trashed_count, trash_url, storage_settings }: Props) {
    const [runType, setRunType] = useState<RunType | null>(null);
    // EN: Defensive default prevents crashes when the Inertia payload is stale or partial.
    // ES: Valor por defecto defensivo evita fallos cuando el payload de Inertia está desactualizado o parcial.
    const resolvedStorage = storage_settings ?? { documents_storage_mode: 'local' as const, file_backups_storage_mode: 'local' as const };
    const storageForm = useForm({
        documents_storage_mode: resolvedStorage.documents_storage_mode,
        file_backups_storage_mode: resolvedStorage.file_backups_storage_mode,
    });
    const [running, setRunning] = useState(false);
    const [backupToDelete, setBackupToDelete] = useState<BackupRow | null>(null);
    const [deleting, setDeleting] = useState(false);

    const runNow = () => {
        if (!runType) return;
        setRunning(true);
        router.post('/administracion/panel/gestion-archivos/ejecutar', { type: runType }, {
            preserveScroll: true,
            onSuccess: () => setRunType(null),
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

    const selectedRun = runType ? runLabels[runType] : null;

    return (
        <>
            <Head title="Gestión de archivos" />

            <div className="space-y-6">
                <PageHeader
                    eyebrow="Sistema"
                    title="Gestión de archivos"
                    description="Crea y administra respaldos ZIP de archivos private/ y public/. Los archivos se leen desde el disco documental activo y los respaldos se guardan en backup/archivos/."
                    actions={
                        <div className="flex flex-wrap gap-2">
                            <button
                                type="button"
                                onClick={() => setRunType('files_private')}
                                className="inline-flex items-center gap-2 rounded-xl bg-upel-navy px-4 py-2.5 text-xs font-bold text-white transition-colors hover:bg-upel-navy/90"
                            >
                                <FolderArchive className="h-4 w-4" />
                                Respaldar Private
                            </button>
                            <button
                                type="button"
                                onClick={() => setRunType('files_public')}
                                className="inline-flex items-center gap-2 rounded-xl border border-upel-navy/20 bg-white px-4 py-2.5 text-xs font-bold text-upel-navy transition-colors hover:bg-upel-cloud dark:bg-card dark:text-foreground"
                            >
                                <FolderOpen className="h-4 w-4" />
                                Respaldar Public
                            </button>
                            <button
                                type="button"
                                onClick={() => setRunType('all')}
                                className="inline-flex items-center gap-2 rounded-xl border border-border bg-white px-4 py-2.5 text-xs font-bold text-foreground transition-colors hover:bg-upel-cloud dark:bg-card"
                            >
                                <Archive className="h-4 w-4" />
                                Respaldar Todo (Private + Public)
                            </button>
                            <button
                                type="button"
                                onClick={() => router.post('/administracion/panel/gestion-archivos/sincronizar', {}, { preserveScroll: true })}
                                className="inline-flex items-center gap-2 rounded-xl border border-border bg-white px-4 py-2.5 text-xs font-bold text-upel-navy transition-colors hover:bg-upel-cloud dark:bg-card dark:text-foreground"
                            >
                                <FolderArchive className="h-4 w-4" />
                                Sincronizar con almacenamiento
                            </button>
                            <Link
                                href={trash_url}
                                className="inline-flex items-center gap-2 rounded-xl border border-border bg-white px-4 py-2.5 text-xs font-bold text-upel-navy transition-colors hover:bg-upel-cloud dark:bg-card dark:text-foreground"
                            >
                                <Trash2 className="h-4 w-4" />
                                Papelera ({trashed_count})
                            </Link>
                        </div>
                    }
                />

                <div className="grid gap-4 lg:grid-cols-3">
                    <section className="rounded-2xl border border-border/70 bg-white p-5 shadow-sm dark:bg-card lg:col-span-3">
                        <h2 className="text-sm font-extrabold text-upel-navy dark:text-foreground">Destino de Almacenamiento de Archivos</h2>
                        <p className="mt-1 text-[0.7rem] text-muted-foreground">Configura de forma independiente d?nde se guardan los archivos operativos y d?nde se guardan los respaldos ZIP de archivos.</p>
                        <form onSubmit={(e) => { e.preventDefault(); storageForm.post('/administracion/panel/gestion-archivos/almacenamiento', { preserveScroll: true }); }} className="mt-4 grid gap-4 md:grid-cols-2">
                            <div>
                                <label className="mb-1.5 block text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase">Guardar archivos operativos (documents_storage_mode)</label>
                                <select value={storageForm.data.documents_storage_mode} onChange={(e) => storageForm.setData('documents_storage_mode', e.target.value as StorageMode)} className="h-10 w-full rounded-xl border border-border bg-white px-3 text-sm dark:bg-muted">
                                    <option value="local">Local (storage/app/private & public)</option>
                                    <option value="b2">Backblaze B2 (upel2026-private)</option>
                                    <option value="both">Ambos (Local + B2)</option>
                                </select>
                                <p className="mt-1 text-[0.65rem] text-muted-foreground">Aplica a expedientes de admisi?n y estudiantes.</p>
                            </div>
                            <div>
                                <label className="mb-1.5 block text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase">Respaldos de archivos (file_backups_storage_mode)</label>
                                <select value={storageForm.data.file_backups_storage_mode} onChange={(e) => storageForm.setData('file_backups_storage_mode', e.target.value as StorageMode)} className="h-10 w-full rounded-xl border border-border bg-white px-3 text-sm dark:bg-muted">
                                    <option value="local">Local (storage/app/backup/archivos/)</option>
                                    <option value="b2">Backblaze B2 (respaldos-upel2026)</option>
                                    <option value="both">Ambos (Local + B2)</option>
                                </select>
                                <p className="mt-1 text-[0.65rem] text-muted-foreground">Aplica a los ZIP de private/ y public/.</p>
                            </div>
                            <div className="md:col-span-2">
                                <button type="submit" disabled={storageForm.processing} className="inline-flex h-10 items-center gap-2 rounded-xl bg-upel-navy px-4 text-xs font-bold text-white hover:bg-upel-navy/90 disabled:opacity-60">
                                    {storageForm.processing ? 'Guardando...' : 'Guardar configuraci?n de almacenamiento'}
                                </button>
                            </div>
                        </form>
                    </section>
                    <section className="rounded-2xl border border-border/70 bg-white p-5 shadow-sm dark:bg-card lg:col-span-2">
                        <h2 className="text-sm font-extrabold text-upel-navy dark:text-foreground">Accesos rápidos</h2>
                        <p className="mt-1 text-[0.7rem] text-muted-foreground">
                            Revisa el árbol documental real antes o después de generar respaldos.
                        </p>
                        <div className="mt-4 flex flex-wrap gap-2">
                            <Link
                                href="/administracion/panel/directorio-documental"
                                className="inline-flex items-center gap-2 rounded-xl border border-border bg-white px-4 py-2.5 text-xs font-bold text-upel-navy transition-colors hover:bg-upel-cloud dark:bg-card dark:text-foreground"
                            >
                                <FolderOpen className="h-4 w-4" />
                                Directorio Documental
                            </Link>
                            <Link
                                href="/administracion/panel/directorio-documental/papelera"
                                className="inline-flex items-center gap-2 rounded-xl border border-border bg-white px-4 py-2.5 text-xs font-bold text-upel-navy transition-colors hover:bg-upel-cloud dark:bg-card dark:text-foreground"
                            >
                                <Trash2 className="h-4 w-4" />
                                Papelera
                            </Link>
                        </div>
                    </section>

                    <section className="rounded-2xl border border-border/70 bg-white p-5 shadow-sm dark:bg-card">
                        <h2 className="text-sm font-extrabold text-upel-navy dark:text-foreground">Estado</h2>
                        <div className="mt-4 space-y-4 text-sm">
                            <div className="flex items-start gap-3">
                                <HardDrive className="mt-0.5 h-4 w-4 text-upel-blue" />
                                <div>
                                    <p className="font-semibold text-foreground">Disco de respaldos</p>
                                    <p className="text-xs text-muted-foreground">{disk_label}</p>
                                </div>
                            </div>
                            <div className="flex items-start gap-3">
                                <FolderArchive className="mt-0.5 h-4 w-4 text-upel-blue" />
                                <div>
                                    <p className="font-semibold text-foreground">Origen de archivos</p>
                                    <p className="text-xs text-muted-foreground">DOCUMENTS_DISK: {document_disk}</p>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>

                <section className="overflow-hidden rounded-2xl border border-border/70 bg-white shadow-sm dark:bg-card">
                    <div className="border-b border-border px-5 py-4">
                        <h2 className="text-sm font-extrabold text-upel-navy dark:text-foreground">Historial de respaldos de archivos</h2>
                        <p className="mt-0.5 text-[0.7rem] text-muted-foreground">Solo respaldos de tipo Archivos Private y Archivos Public.</p>
                    </div>
                    {backups.length === 0 ? (
                        <div className="px-5 py-10 text-center text-xs text-muted-foreground">Aún no hay respaldos de archivos registrados.</div>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[980px] border-collapse text-left">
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
                                        <tr key={backup.id} className="border-t border-border align-top">
                                            <td className="px-4 py-3 text-xs text-foreground">{backup.created_at ?? '—'}</td>
                                            <td className="px-4 py-3">
                                                <ToneBadge tone={backup.type === 'files_public' ? 'blue' : 'amber'}>
                                                    {backup.type_label}
                                                </ToneBadge>
                                            </td>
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
                                                    ) : null}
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
                open={runType !== null}
                onOpenChange={(open) => { if (!open) setRunType(null); }}
                title={selectedRun?.title ?? 'Crear respaldo'}
                description={selectedRun?.description ?? ''}
                confirmLabel={running ? 'Creando respaldo...' : (selectedRun?.confirm ?? 'Confirmar')}
                variant="primary"
                processing={running}
                onConfirm={runNow}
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
