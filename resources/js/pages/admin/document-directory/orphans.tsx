import { useState, type FormEvent } from 'react';
import { Head, router, useForm } from '@inertiajs/react';
import { Eye, Trash2 } from 'lucide-react';
import { PageHeader } from '@/components/portal/page-header';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { ConfirmDialog } from '@/components/ui/confirm-dialog';
import {
    apply as applyDocument,
    discard as discardDocument,
    preview as previewDocument,
} from '@/routes/admin/document-directory';

type OrphanFile = {
    path: string;
    name: string;
    size: number;
    nucleo_id: number | null;
};

type Props = {
    files: OrphanFile[];
    admissions: { id: number; label: string }[];
    types: { value: string; label: string }[];
    discard_url: string;
    apply_url: string;
    preview_url_base: string;
};

const humanSize = (bytes: number): string => {
    if (bytes < 1024) {
        return `${bytes} B`;
    }

    if (bytes < 1024 * 1024) {
        return `${Math.round(bytes / 1024)} KB`;
    }

    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
};

/**
 * Comparación entre el disco y la BD. Accesible solo para superadministrador.
 */
export default function AdminDocumentDirectoryOrphans({
    files,
    admissions,
    types,
    discard_url,
    apply_url,
}: Props) {
    const [fileToDiscard, setFileToDiscard] = useState<OrphanFile | null>(null);
    const [discarding, setDiscarding] = useState(false);

    const confirmDiscard = () => {
        if (!fileToDiscard) return;
        setDiscarding(true);
        router.post(discard_url, { path: fileToDiscard.path }, {
            preserveScroll: true,
            onSuccess: () => setFileToDiscard(null),
            onFinish: () => setDiscarding(false),
        });
    };
    const [selected, setSelected] = useState<OrphanFile | null>(null);
    const applyForm = useForm({ path: '', admission_id: 0, type: types[0]?.value ?? '' });

    const submitApply = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        applyForm.post(apply_url, {
            preserveScroll: true,
            onSuccess: () => {
                setSelected(null);
                applyForm.reset();
            },
        });
    };

    return (
        <>
            <Head title="Archivos huérfanos" />

            <div className="space-y-6">
                <PageHeader
                    eyebrow="Directorio documental"
                    title="Archivos huérfanos"
                    description="Archivos presentes en el disco que no tienen registro en la base de datos. Puedes adjuntarlos a un expediente o eliminarlos permanentemente del servidor."
                />

                <section className="overflow-hidden rounded-2xl border border-border/70 bg-white shadow-sm dark:bg-card">
                    {files.length === 0 ? (
                        <div className="p-8 text-center text-xs font-semibold text-muted-foreground">
                            No hay archivos huérfanos.
                        </div>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[760px] border-collapse text-left text-sm">
                                <thead>
                                    <tr className="bg-upel-cloud/70 dark:bg-muted/50">
                                        {['Archivo', 'Ruta', 'Tamaño', 'Núcleo', 'Acciones'].map((label) => (
                                            <th key={label} className="px-5 py-3 text-[0.62rem] font-bold tracking-[0.14em] text-muted-foreground uppercase">
                                                {label}
                                            </th>
                                        ))}
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-border">
                                    {files.map((file) => (
                                        <tr key={file.path} className="hover:bg-upel-cloud/40 dark:hover:bg-muted/30">
                                            <td className="px-5 py-3.5 text-xs font-bold text-foreground">{file.name}</td>
                                            <td className="max-w-[360px] truncate px-5 py-3.5 font-mono text-[0.68rem] text-muted-foreground" title={file.path}>{file.path}</td>
                                            <td className="px-5 py-3.5 text-xs text-foreground">{humanSize(file.size)}</td>
                                            <td className="px-5 py-3.5 text-xs text-foreground">{file.nucleo_id ?? '—'}</td>
                                            <td className="px-5 py-3.5">
                                                <div className="flex flex-wrap gap-1.5">
                                                    <a
                                                        href={previewDocument.url({ query: { path: file.path } })}
                                                        target="_blank"
                                                        rel="noreferrer"
                                                        className="inline-flex items-center gap-1.5 rounded-lg border border-border px-2.5 py-2 text-[0.66rem] font-bold text-upel-navy hover:bg-upel-cloud dark:text-foreground dark:hover:bg-muted"
                                                    >
                                                        <Eye className="size-3.5" />
                                                        Ver
                                                    </a>
                                                    <Dialog
                                                        open={selected?.path === file.path}
                                                        onOpenChange={(open) => { if (!open) setSelected(null); }}
                                                    >
                                                        <DialogTrigger asChild>
                                                            <button
                                                                type="button"
                                                                onClick={() => {
                                                                    applyForm.setData({ path: file.path, admission_id: 0, type: types[0]?.value ?? '' });
                                                                    setSelected(file);
                                                                }}
                                                                className="rounded-lg border border-border px-2.5 py-2 text-[0.66rem] font-bold text-upel-navy hover:bg-upel-cloud dark:text-foreground dark:hover:bg-muted"
                                                            >
                                                                Adjuntar
                                                            </button>
                                                        </DialogTrigger>
                                                        <DialogContent>
                                                            <DialogTitle>Adjuntar documento</DialogTitle>
                                                            <DialogDescription>
                                                                El archivo se moverá al expediente elegido y quedará registrado en la BD.
                                                            </DialogDescription>
                                                            <form onSubmit={submitApply} className="space-y-4">
                                                                <div>
                                                                    <label htmlFor={`admission-${file.name}`} className="mb-1 block text-xs font-bold text-foreground">Expediente</label>
                                                                    <select
                                                                        id={`admission-${file.name}`}
                                                                        value={applyForm.data.admission_id}
                                                                        onChange={(event) => applyForm.setData('admission_id', Number(event.target.value))}
                                                                        className="h-10 w-full rounded-xl border border-border bg-white px-3 text-xs dark:bg-muted"
                                                                    >
                                                                        <option value={0}>Selecciona un expediente</option>
                                                                        {admissions.map((admission) => (
                                                                            <option key={admission.id} value={admission.id}>{admission.label}</option>
                                                                        ))}
                                                                    </select>
                                                                </div>
                                                                <div>
                                                                    <label htmlFor={`type-${file.name}`} className="mb-1 block text-xs font-bold text-foreground">Tipo de documento</label>
                                                                    <select
                                                                        id={`type-${file.name}`}
                                                                        value={applyForm.data.type}
                                                                        onChange={(event) => applyForm.setData('type', event.target.value)}
                                                                        className="h-10 w-full rounded-xl border border-border bg-white px-3 text-xs dark:bg-muted"
                                                                    >
                                                                        {types.map((type) => (
                                                                            <option key={type.value} value={type.value}>{type.label}</option>
                                                                        ))}
                                                                    </select>
                                                                </div>
                                                                <DialogFooter className="gap-2">
                                                                    <button type="button" onClick={() => setSelected(null)} className="rounded-xl border border-border px-4 py-2.5 text-xs font-bold hover:bg-upel-cloud dark:hover:bg-muted">Cancelar</button>
                                                                    <button type="submit" disabled={applyForm.processing || applyForm.data.admission_id === 0} className="rounded-xl bg-upel-navy px-4 py-2.5 text-xs font-bold text-white disabled:opacity-50">Adjuntar</button>
                                                                </DialogFooter>
                                                            </form>
                                                        </DialogContent>
                                                    </Dialog>
                                                    <button
                                                        type="button"
                                                        onClick={() => setFileToDiscard(file)}
                                                        className="inline-flex items-center gap-1.5 rounded-lg border border-red-200 px-2.5 py-2 text-[0.66rem] font-bold text-red-700 hover:bg-red-50 dark:border-red-900/50 dark:text-red-400 dark:hover:bg-red-950/40"
                                                    >
                                                        <Trash2 className="size-3.5" />
                                                        Descartar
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
                open={fileToDiscard !== null}
                onOpenChange={(open) => { if (!open) setFileToDiscard(null); }}
                title={fileToDiscard ? `¿Descartar "${fileToDiscard.name}"?` : 'Descartar archivo'}
                description="Se eliminará permanentemente el archivo huérfano del servidor. Esta acción no se puede deshacer."
                confirmLabel={discarding ? 'Descartando...' : 'Sí, descartar archivo'}
                variant="destructive"
                processing={discarding}
                onConfirm={confirmDiscard}
            />
        </>
    );
}
