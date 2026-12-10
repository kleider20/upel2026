import { Head, Link, router } from '@inertiajs/react';
import { History, RotateCcw } from 'lucide-react';
import { PageHeader } from '@/components/portal/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';

type FolderFileRow = {
    name: string;
    path: string;
    size: number;
    human_size: string;
    is_previewable: boolean;
    preview_url: string;
};

type FolderRow = {
    name: string;
    path: string;
    files: FolderFileRow[];
};

type PapeleraEntry = {
    id: number;
    code: string;
    applicant: string;
    formatted_id_number: string;
    id_number: string;
    campus_id: number;
    campus: string | null;
    deleted_at: string | null;
    original_folder: string | null;
    trash_folder: string | null;
    documents_count: number;
    revisions_count: number;
    physical_present: boolean;
    missing: boolean;
    retention_days: number;
    days_in_trash: number;
    days_remaining: number;
    expires_at: string | null;
    expired: boolean;
    folders: FolderRow[];
};

type PapeleraHistoryItem = {
    id: number;
    message: string;
    level: string;
    context: Record<string, unknown>;
    created_at: string | null;
};

type Props = {
    entries: PapeleraEntry[];
    history: PapeleraHistoryItem[];
    retention_days: number;
    campus_id: number | null;
    can_view_all: boolean;
    orphans_papelera_path: string;
    index_url: string;
    restore_url: string;
};

const formatDate = (value: string | null): string => {
    if (!value) {
        return '—';
    }

    const date = new Date(value);

    return Number.isNaN(date.getTime()) ? value : date.toLocaleString('es-VE');
};

const restoreUrl = (template: string, id: number): string => template.replace('__ID__', String(id));

/**
 * Papelera del directorio documental.
 *
 * Expedientes movidos a papelera con `admissions` + `admission_documents` +
 * `admission_document_revisions`, restauración, `missing`, historial y
 * cuenta regresiva de 90 días hasta la purga automática.
 */
export default function AdminDocumentDirectoryTrash({
    entries,
    history,
    retention_days,
    orphans_papelera_path,
    index_url,
    restore_url,
}: Props) {
    const restore = (entry: PapeleraEntry) => {
        router.post(restoreUrl(restore_url, entry.id), {}, { preserveScroll: true });
    };

    return (
        <>
            <Head title="Papelera" />

            <div className="space-y-6">
                <PageHeader
                    eyebrow="Directorio documental"
                    title="Papelera"
                    description={`Expedientes movidos a papelera. Se purgan automáticamente a los ${retention_days} días. La restauración recupera el expediente, sus documentos, revisiones y archivos físicos; las colisiones no sobrescriben y van a en_revision.`}
                    actions={
                        <Link href={index_url}>
                            <Button variant="outline" size="sm">Volver al directorio</Button>
                        </Link>
                    }
                />

                <div className="flex flex-wrap items-center gap-3 text-xs text-muted-foreground">
                    <Badge variant="outline">Retención: {retention_days} días</Badge>
                    <span className="font-mono">{orphans_papelera_path}</span>
                </div>

                <section className="overflow-hidden rounded-2xl border border-border/70 bg-white shadow-sm dark:bg-card">
                    {entries.length === 0 ? (
                        <div className="p-8 text-center text-xs font-semibold text-muted-foreground">
                            La papelera está vacía.
                        </div>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[900px] border-collapse text-left text-sm">
                                <thead>
                                    <tr className="bg-upel-cloud/70 dark:bg-muted/50">
                                        {['Expediente', 'Aspirante', 'Núcleo', 'Carpeta original', 'Documentos', 'En papelera', 'Cuenta regresiva', 'Estado', 'Acciones'].map((label) => (
                                            <th key={label} className="px-5 py-3 text-[0.62rem] font-bold tracking-[0.14em] text-muted-foreground uppercase">
                                                {label}
                                            </th>
                                        ))}
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-border">
                                    {entries.map((entry) => (
                                        <tr key={entry.id} className="hover:bg-upel-cloud/40 dark:hover:bg-muted/30">
                                            <td className="px-5 py-3.5">
                                                <div className="text-xs font-bold text-foreground">{entry.code}</div>
                                                <div className="font-mono text-[0.68rem] text-muted-foreground">{entry.formatted_id_number}</div>
                                            </td>
                                            <td className="px-5 py-3.5 text-xs text-foreground">{entry.applicant}</td>
                                            <td className="px-5 py-3.5 text-xs text-foreground">{entry.campus ?? '—'}</td>
                                            <td className="max-w-[320px] px-5 py-3.5">
                                                <div className="truncate font-mono text-[0.68rem] text-muted-foreground" title={entry.original_folder ?? ''}>{entry.original_folder ?? '—'}</div>
                                                <div className="mt-2 space-y-1.5">
                                                    {(entry.folders ?? []).map((folder) => (
                                                        <details key={folder.path} className="rounded-lg border border-border/70 bg-upel-cloud/20 px-2 py-1.5 dark:bg-muted/20">
                                                            <summary className="cursor-pointer text-[0.66rem] font-bold text-foreground">{folder.name}/ <span className="font-semibold text-muted-foreground">({folder.files.length})</span></summary>
                                                            {folder.files.length === 0 ? (
                                                                <p className="mt-1 text-[0.62rem] text-muted-foreground">Vacía</p>
                                                            ) : (
                                                                <ul className="mt-1 space-y-1">
                                                                    {folder.files.map((file) => (
                                                                        <li key={file.path} className="flex items-center justify-between gap-2 text-[0.62rem]">
                                                                            <span className="truncate text-muted-foreground" title={file.name}>{file.name}</span>
                                                                            {file.is_previewable ? <a href={file.preview_url} target="_blank" rel="noreferrer" className="font-bold text-upel-navy hover:underline dark:text-foreground">Ver</a> : null}
                                                                        </li>
                                                                    ))}
                                                                </ul>
                                                            )}
                                                        </details>
                                                    ))}
                                                </div>
                                            </td>
                                            <td className="px-5 py-3.5 text-xs text-foreground">
                                                {entry.documents_count} doc. / {entry.revisions_count} rev.
                                            </td>
                                            <td className="px-5 py-3.5 text-xs text-foreground">{formatDate(entry.deleted_at)}</td>
                                            <td className="px-5 py-3.5">
                                                <span className={`text-xs font-bold ${entry.days_remaining <= 7 ? 'text-red-600' : 'text-foreground'}`}>
                                                    {entry.days_remaining} día(s)
                                                </span>
                                                <div className="text-[0.62rem] text-muted-foreground">{formatDate(entry.expires_at)}</div>
                                            </td>
                                            <td className="px-5 py-3.5">
                                                <div className="flex flex-wrap gap-1">
                                                    {entry.missing && <Badge variant="destructive">missing</Badge>}
                                                    {!entry.physical_present && <Badge variant="outline">sin físico</Badge>}
                                                    {entry.expired && <Badge variant="destructive">vencido</Badge>}
                                                </div>
                                            </td>
                                            <td className="px-5 py-3.5">
                                                <div className="flex flex-wrap gap-1.5">
                                                    <Button type="button" size="sm" onClick={() => restore(entry)}>
                                                        <RotateCcw className="size-3.5" /> Restaurar
                                                    </Button>
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </section>

                <section className="overflow-hidden rounded-2xl border border-border/70 bg-white shadow-sm dark:bg-card">
                    <div className="flex items-center gap-2 border-b border-border px-5 py-3">
                        <History className="size-4" />
                        <h2 className="text-xs font-bold tracking-[0.14em] text-muted-foreground uppercase">Historial de papelera</h2>
                    </div>
                    {history.length === 0 ? (
                        <div className="p-8 text-center text-xs font-semibold text-muted-foreground">Sin movimientos registrados.</div>
                    ) : (
                        <ul className="divide-y divide-border">
                            {history.map((item) => (
                                <li key={item.id} className="px-5 py-3">
                                    <div className="flex items-center justify-between gap-3">
                                        <span className="text-xs font-semibold text-foreground">{item.message}</span>
                                        <span className="text-[0.62rem] text-muted-foreground">{formatDate(item.created_at)}</span>
                                    </div>
                                    <pre className="mt-1 max-h-24 overflow-auto text-[0.62rem] text-muted-foreground">{JSON.stringify(item.context, null, 2)}</pre>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            </div>
        </>
    );
}
