import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, Database, HardDrive, RefreshCw, ShieldCheck } from 'lucide-react';
import { PageHeader } from '@/components/portal/page-header';
import { ToneBadge, type Tone } from '@/components/portal/tone-badge';
import { dashboard as adminDashboard } from '@/routes/admin';
import { index as backupsIndex } from '@/routes/admin/backups';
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

function humanSize(bytes: number): string {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${Math.round(bytes / 1024)} KB`;

    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

/** Panel de respaldos: nunca conmuta la conexión en caliente. */
export default function AdminDatabaseManagerPage({ connections }: { connections: Connection[] }) {
    return (
        <>
            <Head title="Bases de datos" />

            <div className="space-y-6">
                <PageHeader
                    eyebrow="Sistema"
                    title="Bases de datos y respaldos"
                    description="La base principal es la única fuente de verdad. Los respaldos se gestionan en el módulo unificado de respaldos (BD y archivos)."
                    actions={
                        <div className="flex flex-wrap gap-2">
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
                                onClick={() => router.post(backupRoute().url, {}, { preserveScroll: true })}
                                className="inline-flex items-center gap-2 rounded-xl bg-upel-navy px-4 py-2.5 text-xs font-bold text-white transition-colors hover:bg-upel-navy/90"
                            >
                                <HardDrive className="h-4 w-4" />
                                Crear respaldo BD
                            </button>
                            <Link
                                href={backupsIndex.url()}
                                className="inline-flex items-center gap-2 rounded-xl border border-upel-navy/20 bg-white px-4 py-2.5 text-xs font-bold text-upel-navy transition-colors hover:bg-upel-cloud dark:bg-card dark:text-foreground"
                            >
                                <Database className="h-4 w-4" />
                                Respaldos (BD y archivos)
                            </Link>
                            <button
                                type="button"
                                onClick={() => router.post(syncGlobalRoute().url, {}, { preserveScroll: true })}
                                className="inline-flex items-center gap-2 rounded-xl border border-border bg-white px-4 py-2.5 text-xs font-bold text-upel-navy transition-colors hover:bg-upel-cloud dark:bg-card dark:text-foreground"
                            >
                                <Database className="h-4 w-4" />
                                Sincronizar global
                            </button>
                            <Link
                                href={adminDashboard()}
                                className="inline-flex items-center gap-2 rounded-xl border border-border bg-white px-4 py-2.5 text-xs font-bold text-upel-navy transition-colors hover:bg-upel-cloud dark:bg-card dark:text-foreground"
                            >
                                <ArrowLeft className="h-4 w-4" />
                                Volver al panel
                            </Link>
                        </div>
                    }
                />

                <div className="rounded-2xl border border-amber-300 bg-amber-50 px-5 py-4 text-xs leading-relaxed text-amber-900 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
                    Los respaldos se crean con VACUUM INTO cada hora y se conservan
                    48 copias horarias y 30 diarias. Si la base principal falla,
                    restaura manualmente con <code>php artisan db:restore</code> en
                    modo mantenimiento. No se cambia la conexión dentro de un request.
                </div>

                <section className="overflow-hidden rounded-2xl border border-border/70 bg-white shadow-sm dark:bg-card">
                    <div className="border-b border-border px-5 py-4">
                        <h2 className="text-sm font-extrabold text-upel-navy dark:text-foreground">
                            Archivos de base de datos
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
            </div>
        </>
    );
}
