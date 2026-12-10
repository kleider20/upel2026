import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, Building2, Pencil, Plus, Trash2, UserPlus } from 'lucide-react';
import { useState } from 'react';
import { EmptyState } from '@/components/portal/empty-state';
import { PageHeader } from '@/components/portal/page-header';
import { ToneBadge } from '@/components/portal/tone-badge';
import { Button } from '@/components/ui/button';
import { ConfirmDialog } from '@/components/ui/confirm-dialog';
import { dashboard as adminDashboard } from '@/routes/admin';
import { create, destroy, edit } from '@/routes/admin/campuses';
import { create as decanoCreate } from '@/routes/admin/campuses/dean';

type CampusRow = {
    id: number;
    code: string;
    name: string;
    full_name: string;
    slug: string;
    state: string | null;
    municipality: string | null;
    parish: string | null;
    is_active: boolean;
    is_master: boolean;
    is_principal: boolean;
    users_count: number;
};

type Props = {
    campuses: CampusRow[];
};

export default function AdminCampusesIndex({ campuses }: Props) {
    const [campusToDelete, setCampusToDelete] = useState<CampusRow | null>(null);
    const [deleting, setDeleting] = useState(false);

    const confirmRemove = () => {
        if (!campusToDelete) return;
        setDeleting(true);
        router.delete(destroy(campusToDelete.id), {
            preserveScroll: true,
            onSuccess: () => setCampusToDelete(null),
            onFinish: () => setDeleting(false),
        });
    };

    return (
        <>
            <Head title="Sedes" />

            <ConfirmDialog
                open={campusToDelete !== null}
                onOpenChange={(open) => { if (!open) setCampusToDelete(null); }}
                title={campusToDelete ? `¿Eliminar sede "${campusToDelete.name}"?` : 'Eliminar sede'}
                description="Esta acción eliminará la sede seleccionada. Revisa que no tenga información asociada antes de continuar."
                confirmLabel={deleting ? 'Eliminando...' : 'Sí, eliminar sede'}
                variant="destructive"
                processing={deleting}
                onConfirm={confirmRemove}
            />

            <div className="space-y-6">
                <PageHeader
                    eyebrow="Sistema"
                    title="Sedes"
                    description="Crea y administra las sedes (núcleos) y sus decanos. La ubicación se elige por estado, municipio y parroquia."
                    actions={
                        <div className="flex flex-wrap items-center gap-2">
                            <Link
                                href={adminDashboard()}
                                className="inline-flex items-center gap-2 rounded-xl border border-border bg-white px-4 py-2.5 text-xs font-bold text-upel-navy transition-colors hover:bg-upel-cloud dark:bg-card dark:text-foreground"
                            >
                                <ArrowLeft className="h-4 w-4" />
                                Volver al panel
                            </Link>
                            <Link href={create()}>
                                <Button className="gap-2">
                                    <Plus className="h-4 w-4" />
                                    Nueva sede
                                </Button>
                            </Link>
                        </div>
                    }
                />

                {campuses.length === 0 ? (
                    <EmptyState
                        icon={Building2}
                        title="Sin sedes todavía"
                        description="Crea la primera sede desde el panel; el superadministrador no necesita tocar el archivo .env."
                    />
                ) : (
                    <div className="overflow-x-auto rounded-2xl border border-border/70 bg-white shadow-sm dark:bg-card">
                        <table className="w-full min-w-[900px] text-sm">
                            <thead>
                                <tr className="border-b border-border text-left text-[0.65rem] uppercase tracking-wide text-muted-foreground">
                                    <th className="px-4 py-3">Código</th>
                                    <th className="px-4 py-3">Nombre</th>
                                    <th className="px-4 py-3">Ubicación</th>
                                    <th className="px-4 py-3">Usuarios</th>
                                    <th className="px-4 py-3">Estado</th>
                                    <th className="px-4 py-3 text-right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                {campuses.map((campus) => (
                                    <tr key={campus.id} className="border-b border-border/60 last:border-0">
                                        <td className="px-4 py-3 font-mono text-xs font-bold text-upel-navy dark:text-foreground">{campus.code}</td>
                                        <td className="px-4 py-3">
                                            <div className="flex items-center gap-2">
                                                <Building2 className="h-4 w-4 text-upel-blue" />
                                                <span className="font-semibold">{campus.name}</span>
                                                {campus.is_master ? <ToneBadge tone="gold">Sede maestra</ToneBadge> : null}
                                                {campus.is_principal ? <ToneBadge tone="blue">Principal</ToneBadge> : null}
                                            </div>
                                            <p className="text-xs text-muted-foreground">{campus.full_name}</p>
                                        </td>
                                        <td className="px-4 py-3 text-xs text-muted-foreground">
                                            {[campus.parish, campus.municipality, campus.state].filter(Boolean).join(' · ') || '—'}
                                        </td>
                                        <td className="px-4 py-3">{campus.users_count}</td>
                                        <td className="px-4 py-3">
                                            <ToneBadge tone={campus.is_active ? 'green' : 'red'}>{campus.is_active ? 'Activa' : 'Inactiva'}</ToneBadge>
                                        </td>
                                        <td className="px-4 py-3">
                                            <div className="flex items-center justify-end gap-2">
                                                <Link href={decanoCreate(campus.id)}>
                                                    <Button variant="outline" size="sm" className="gap-1.5">
                                                        <UserPlus className="h-3.5 w-3.5" />
                                                        Decano
                                                    </Button>
                                                </Link>
                                                <Link href={edit(campus.id)}>
                                                    <Button variant="outline" size="sm" className="gap-1.5">
                                                        <Pencil className="h-3.5 w-3.5" />
                                                        Editar
                                                    </Button>
                                                </Link>
                                                <Button variant="outline" size="sm" className="gap-1.5 text-red-600" onClick={() => setCampusToDelete(campus)}>
                                                    <Trash2 className="h-3.5 w-3.5" />
                                                    Eliminar
                                                </Button>
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>
        </>
    );
}
