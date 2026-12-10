import { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, CalendarClock, Database, FolderArchive, HardDrive, RotateCcw, Trash2 } from 'lucide-react';
import { PageHeader } from '@/components/portal/page-header';
import { ToneBadge } from '@/components/portal/tone-badge';
import { ConfirmDialog } from '@/components/ui/confirm-dialog';

type TrashRow = {
    id: number;
    name: string;
    type: string;
    type_label: string;
    disk: string;
    disk_label: string;
    path: string;
    size_bytes: number;
    created_by: string;
    created_at: string | null;
    deleted_by: string;
    deleted_at: string | null;
    purge_after: string | null;
    days_left: number;
    restore_url: string;
    force_delete_url: string;
};

type Props = {
    retention_days: number;
    backups: TrashRow[];
    index_url: string;
    file_backups_url: string;
};

function humanSize(bytes: number | null | undefined): string {
    if (!bytes) return '0 B';
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${Math.round(bytes / 1024)} KB`;

    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

export default function AdminBackupTrashPage({ retention_days, backups, index_url, file_backups_url }: Props) {
    const [restoring, setRestoring] = useState<TrashRow | null>(null);
    const [purging, setPurging] = useState<TrashRow | null>(null);
    const [processing, setProcessing] = useState(false);

    const confirmRestore = () => {
        if (!restoring) return;

        setProcessing(true);
        router.post(
            restoring.restore_url,
            {},
            {
                preserveScroll: true,
                onSuccess: () => setRestoring(null),
                onFinish: () => setProcessing(false),
            },
        );
    };

    const confirmPurge = () => {
        if (!purging) return;

        setProcessing(true);
        router.delete(purging.force_delete_url, {
            preserveScroll: true,
            onSuccess: () => setPurging(null),
            onFinish: () => setProcessing(false),
        });
    };

    return (
        <>
            <Head title="Papelera de respaldos" />

            <div className="space-y-6">
                <PageHeader
                    eyebrow="Sistema"
                    title="Papelera de respaldos"
                    description={`Los respaldos eliminados se conservan ${retention_days} días antes de borrarse definitivamente. Puedes restaurarlos o eliminarlos permanentemente; toda eliminación queda registrada en la auditoría.`}
                    actions={
                        <div className="flex flex-wrap gap-2">
                            <Link
                                href={index_url}
                                className="inline-flex items-center gap-2 rounded-xl border border-border bg-white px-4 py-2.5 text-xs font-bold text-upel-navy transition-colors hover:bg-upel-cloud dark:bg-card dark:text-foreground"
                            >
                                <Database className="h-4 w-4" />
                                Gestión de base de datos
                            </Link>
                            <Link
                                href={file_backups_url}
                                className="inline-flex items-center gap-2 rounded-xl border border-border bg-white px-4 py-2.5 text-xs font-bold text-upel-navy transition-colors hover:bg-upel-cloud dark:bg-card dark:text-foreground"
                            >
                                <FolderArchive className="h-4 w-4" />
                                Gestión de archivos
                            </Link>
                            <Link
                                href="/administracion/panel/respaldos"
                                className="inline-flex items-center gap-2 rounded-xl border border-border bg-white px-4 py-2.5 text-xs font-bold text-upel-navy transition-colors hover:bg-upel-cloud dark:bg-card dark:text-foreground"
                            >
                                <ArrowLeft className="h-4 w-4" />
                                Programar respaldos
                            </Link>
                        </div>
                    }
                />

                <div className="rounded-2xl border border-amber-300 bg-amber-50 px-5 py-4 text-xs leading-relaxed text-amber-900 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
                    <p className="flex items-center gap-2 font-semibold">
                        <CalendarClock className="h-4 w-4" />
                        Retención configurada: {retention_days} días
                    </p>
                    <p className="mt-1">
                        Al vencer el plazo, la purga automática elimina el archivo ZIP y el registro, dejando constancia en la auditoría con el actor
                        <strong> “Sistema automático”</strong>.
                    </p>
                </div>

                <section className="overflow-hidden rounded-2xl border border-border/70 bg-white shadow-sm dark:bg-card">
                    <div className="border-b border-border px-5 py-4">
                        <h2 className="text-sm font-extrabold text-upel-navy dark:text-foreground">Respaldos en papelera</h2>
                        <p className="mt-0.5 text-[0.7rem] text-muted-foreground">
                            {backups.length === 0 ? 'No hay respaldos en papelera.' : `${backups.length} respaldo(s) pendiente(s) de restauración o purga.`}
                        </p>
                    </div>

                    {backups.length === 0 ? (
                        <div className="px-5 py-10 text-center text-xs text-muted-foreground">La papelera está vacía.</div>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[1100px] border-collapse text-left">
                                <thead>
                                    <tr className="bg-upel-cloud/70 dark:bg-muted/50">
                                        <th className="px-4 py-3 text-[0.62rem] font-bold tracking-[0.14em] text-muted-foreground uppercase">Archivo</th>
                                        <th className="px-4 py-3 text-[0.62rem] font-bold tracking-[0.14em] text-muted-foreground uppercase">Tipo</th>
                                        <th className="px-4 py-3 text-[0.62rem] font-bold tracking-[0.14em] text-muted-foreground uppercase">Tamaño</th>
                                        <th className="px-4 py-3 text-[0.62rem] font-bold tracking-[0.14em] text-muted-foreground uppercase">Creado por</th>
                                        <th className="px-4 py-3 text-[0.62rem] font-bold tracking-[0.14em] text-muted-foreground uppercase">Eliminado por</th>
                                        <th className="px-4 py-3 text-[0.62rem] font-bold tracking-[0.14em] text-muted-foreground uppercase">Purga</th>
                                        <th className="px-4 py-3 text-right text-[0.62rem] font-bold tracking-[0.14em] text-muted-foreground uppercase">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {backups.map((backup) => (
                                        <tr key={backup.id} className="border-t border-border align-top">
                                            <td className="px-4 py-3">
                                                <p className="text-xs font-semibold text-foreground">{backup.name}</p>
                                                <p className="mt-0.5 text-[0.62rem] text-muted-foreground">{backup.path}</p>
                                                <p className="mt-0.5 inline-flex items-center gap-1 text-[0.62rem] text-muted-foreground">
                                                    <HardDrive className="h-3 w-3" />
                                                    {backup.disk_label}
                                                </p>
                                            </td>
                                            <td className="px-4 py-3">
                                                <ToneBadge tone={backup.type === 'files_public' ? 'blue' : backup.type === 'files_private' ? 'amber' : 'green'}>
                                                    {backup.type_label}
                                                </ToneBadge>
                                            </td>
                                            <td className="px-4 py-3 text-xs text-muted-foreground">{humanSize(backup.size_bytes)}</td>
                                            <td className="px-4 py-3 text-xs text-muted-foreground">
                                                <p className="font-semibold text-foreground">{backup.created_by}</p>
                                                <p>{backup.created_at ?? '—'}</p>
                                            </td>
                                            <td className="px-4 py-3 text-xs text-muted-foreground">
                                                <p className="font-semibold text-foreground">{backup.deleted_by}</p>
                                                <p>{backup.deleted_at ?? '—'}</p>
                                            </td>
                                            <td className="px-4 py-3 text-xs text-muted-foreground">
                                                <p className="font-semibold text-amber-700 dark:text-amber-300">
                                                    Se eliminará de forma permanente en {backup.days_left} día(s)
                                                </p>
                                                <p>Fecha exacta: {backup.purge_after ?? '—'}</p>
                                            </td>
                                            <td className="px-4 py-3">
                                                <div className="flex justify-end gap-2">
                                                    <button
                                                        type="button"
                                                        onClick={() => setRestoring(backup)}
                                                        className="inline-flex items-center gap-1.5 rounded-lg border border-border px-2.5 py-1.5 text-[0.66rem] font-bold text-foreground hover:bg-upel-cloud dark:hover:bg-muted"
                                                    >
                                                        <RotateCcw className="h-3.5 w-3.5" />
                                                        Restaurar
                                                    </button>
                                                    <button
                                                        type="button"
                                                        onClick={() => setPurging(backup)}
                                                        className="inline-flex items-center gap-1.5 rounded-lg border border-red-200 px-2.5 py-1.5 text-[0.66rem] font-bold text-red-600 hover:bg-red-50 dark:border-red-500/30 dark:hover:bg-red-500/10"
                                                    >
                                                        <Trash2 className="h-3.5 w-3.5" />
                                                        Eliminar permanentemente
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
                open={restoring !== null}
                onOpenChange={(open) => {
                    if (!open) setRestoring(null);
                }}
                title="¿Restaurar respaldo?"
                description={restoring ? `El respaldo "${restoring.name}" volverá al historial y podrá descargarse de nuevo.` : ''}
                confirmLabel={processing ? 'Restaurando...' : 'Sí, restaurar'}
                variant="primary"
                processing={processing}
                onConfirm={confirmRestore}
            />

            <ConfirmDialog
                open={purging !== null}
                onOpenChange={(open) => {
                    if (!open) setPurging(null);
                }}
                title="¿Eliminar permanentemente?"
                description={purging ? `Se eliminará el archivo "${purging.name}" del almacenamiento y el registro de la base de datos. Esta acción no se puede deshacer y quedará registrada en la auditoría.` : ''}
                confirmLabel={processing ? 'Eliminando...' : 'Sí, eliminar permanentemente'}
                variant="destructive"
                processing={processing}
                onConfirm={confirmPurge}
            />
        </>
    );
}
