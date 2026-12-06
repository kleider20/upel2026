import { useState } from 'react';
import { Head, router } from '@inertiajs/react';
import {
    AlertTriangle,
    CheckCircle2,
    CloudUpload,
    Database,
    HardDrive,
    Lock,
    RefreshCw,
    ShieldCheck,
} from 'lucide-react';
import { PageHeader } from '@/components/portal/page-header';
import { ToneBadge } from '@/components/portal/tone-badge';
import { run as runBackup, testConnection } from '@/routes/admin/backups';

type BackupStatus = {
    configured: boolean;
    disk: string;
    bucket: string;
    endpoint: string;
    backup_name: string;
    encrypted: boolean;
    connected: boolean;
    connection_error: string | null;
    total_backups: number;
    total_size: number;
    last_backup_at: string | null;
    last_backup_human: string | null;
    last_backup_size: number | null;
    max_age_days: number;
    healthy: boolean;
    recent_backups: {
        path: string;
        date: string;
        date_human: string;
        size: number;
    }[];
    dumper: {
        driver: string;
        binary: string | null;
        available: boolean;
    };
    schedule: {
        run: string;
        clean: string;
        monitor: string;
    };
};

function humanSize(bytes: number | null): string {
    if (bytes === null) {
        return '—';
    }

    if (bytes < 1024) {
        return `${bytes} B`;
    }

    if (bytes < 1024 * 1024) {
        return `${Math.round(bytes / 1024)} KB`;
    }

    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

/** Estado de los respaldos cifrados de la base de datos en Backblaze B2. */
export default function AdminBackupsPage({ status }: { status: BackupStatus }) {
    const [busy, setBusy] = useState<'run' | 'test' | null>(null);

    const run = () => {
        setBusy('run');
        router.post(runBackup().url, {}, { preserveScroll: true, onFinish: () => setBusy(null) });
    };

    const test = () => {
        setBusy('test');
        router.post(testConnection().url, {}, { preserveScroll: true, onFinish: () => setBusy(null) });
    };

    const problem =
        !status.configured || !status.connected || !status.encrypted || !status.dumper.available;

    return (
        <>
            <Head title="Respaldos" />

            <div className="space-y-6">
                <PageHeader
                    eyebrow="Sistema"
                    title="Respaldos cifrados"
                    description="Copia diaria de la base de datos en Backblaze B2. Los expedientes se protegen aparte con versionado y Object Lock."
                    actions={
                        <div className="flex flex-wrap gap-2">
                            <button
                                type="button"
                                onClick={test}
                                disabled={busy !== null}
                                className="inline-flex items-center gap-2 rounded-xl border border-border bg-white px-4 py-2.5 text-xs font-bold text-upel-navy transition-colors hover:bg-upel-cloud disabled:cursor-not-allowed disabled:opacity-60 dark:bg-card dark:text-foreground"
                            >
                                <RefreshCw className={`h-4 w-4 ${busy === 'test' ? 'animate-spin' : ''}`} />
                                Probar conexión
                            </button>
                            <button
                                type="button"
                                onClick={run}
                                disabled={busy !== null || problem}
                                className="inline-flex items-center gap-2 rounded-xl bg-upel-navy px-4 py-2.5 text-xs font-bold text-white transition-colors hover:bg-upel-navy/90 disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <CloudUpload className={`h-4 w-4 ${busy === 'run' ? 'animate-bounce' : ''}`} />
                                Respaldar ahora
                            </button>
                        </div>
                    }
                />

                {problem ? (
                    <div className="flex gap-3 rounded-2xl border border-amber-300 bg-amber-50 px-5 py-4 text-xs leading-relaxed text-amber-900 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
                        <AlertTriangle className="mt-0.5 h-4 w-4 shrink-0" />
                        <div>
                            <p className="font-bold">El respaldo no está operativo.</p>
                            <p className="mt-1">
                                {!status.configured
                                    ? 'Faltan B2_ACCESS_KEY_ID, B2_SECRET_ACCESS_KEY, B2_BUCKET o B2_ENDPOINT en el entorno.'
                                    : !status.encrypted
                                      ? 'Define BACKUP_PASSWORD: el respaldo debe ir cifrado.'
                                      : !status.dumper.available
                                        ? `El servidor no tiene el binario ${status.dumper.binary} para volcar ${status.dumper.driver}.`
                                        : `No se pudo leer el destino: ${status.connection_error ?? 'error desconocido'}`}
                            </p>
                        </div>
                    </div>
                ) : null}

                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <article className="rounded-2xl border border-border/70 bg-white p-5 shadow-sm dark:bg-card">
                        <div className="flex items-center justify-between">
                            <p className="text-[0.68rem] font-bold tracking-[0.14em] text-muted-foreground uppercase">
                                Último respaldo
                            </p>
                            <ToneBadge tone={status.healthy ? 'green' : 'red'}>
                                {status.healthy ? 'Al día' : 'Pendiente'}
                            </ToneBadge>
                        </div>
                        <p className="mt-3 text-lg font-extrabold text-upel-navy dark:text-foreground">
                            {status.last_backup_human ?? 'Sin respaldos'}
                        </p>
                        <p className="mt-1 text-[0.7rem] text-muted-foreground">
                            {status.last_backup_at
                                ? new Date(status.last_backup_at).toLocaleString('es-VE')
                                : `Se espera uno cada día; alerta tras ${status.max_age_days} día(s).`}
                        </p>
                    </article>

                    <article className="rounded-2xl border border-border/70 bg-white p-5 shadow-sm dark:bg-card">
                        <p className="text-[0.68rem] font-bold tracking-[0.14em] text-muted-foreground uppercase">
                            Copias conservadas
                        </p>
                        <p className="mt-3 text-3xl font-extrabold text-upel-navy dark:text-foreground">
                            {status.total_backups}
                        </p>
                        <p className="mt-1 text-[0.7rem] text-muted-foreground">
                            {humanSize(status.total_size)} en total
                        </p>
                    </article>

                    <article className="rounded-2xl border border-border/70 bg-white p-5 shadow-sm dark:bg-card">
                        <p className="text-[0.68rem] font-bold tracking-[0.14em] text-muted-foreground uppercase">
                            Cifrado
                        </p>
                        <div className="mt-3 flex items-center gap-2">
                            <Lock className="h-5 w-5 text-upel-blue" />
                            <p className="text-sm font-extrabold text-upel-navy dark:text-foreground">
                                {status.encrypted ? 'AES activo' : 'Sin contraseña'}
                            </p>
                        </div>
                        <p className="mt-1 text-[0.7rem] text-muted-foreground">
                            {status.encrypted
                                ? 'BACKUP_PASSWORD configurada.'
                                : 'Define BACKUP_PASSWORD antes de respaldar.'}
                        </p>
                    </article>

                    <article className="rounded-2xl border border-border/70 bg-white p-5 shadow-sm dark:bg-card">
                        <p className="text-[0.68rem] font-bold tracking-[0.14em] text-muted-foreground uppercase">
                            Destino
                        </p>
                        <div className="mt-3 flex items-center gap-2">
                            <ShieldCheck
                                className={`h-5 w-5 ${status.connected ? 'text-upel-green' : 'text-red-500'}`}
                            />
                            <p className="text-sm font-extrabold text-upel-navy dark:text-foreground">
                                {status.connected ? 'Conectado' : 'Sin conexión'}
                            </p>
                        </div>
                        <p className="mt-1 truncate text-[0.7rem] text-muted-foreground" title={status.bucket}>
                            {status.disk} · {status.bucket || 'sin bucket'}
                        </p>
                    </article>
                </div>

                <section className="overflow-hidden rounded-2xl border border-border/70 bg-white shadow-sm dark:bg-card">
                    <div className="flex flex-wrap items-center justify-between gap-3 border-b border-border px-5 py-4">
                        <div>
                            <h2 className="text-sm font-extrabold text-upel-navy dark:text-foreground">
                                Últimas copias
                            </h2>
                            <p className="mt-0.5 text-[0.7rem] text-muted-foreground">
                                Prefijo {status.backup_name}/ en {status.endpoint || 'endpoint sin configurar'}
                            </p>
                        </div>
                        <ToneBadge tone="navy">
                            <Database className="mr-1 h-3.5 w-3.5" />
                            Solo base de datos
                        </ToneBadge>
                    </div>

                    {status.recent_backups.length === 0 ? (
                        <div className="px-5 py-10 text-center text-xs text-muted-foreground">
                            Todavía no hay respaldos en el bucket.
                        </div>
                    ) : (
                        <div className="divide-y divide-border">
                            {status.recent_backups.map((backup) => (
                                <div
                                    key={backup.path}
                                    className="flex flex-wrap items-center justify-between gap-3 px-5 py-3"
                                >
                                    <div className="flex min-w-0 items-center gap-3">
                                        <HardDrive className="h-4 w-4 shrink-0 text-upel-blue" />
                                        <div className="min-w-0">
                                            <p className="truncate text-xs font-bold text-upel-navy dark:text-foreground">
                                                {backup.path.split('/').pop()}
                                            </p>
                                            <p className="text-[0.68rem] text-muted-foreground">
                                                {backup.date_human}
                                            </p>
                                        </div>
                                    </div>
                                    <span className="text-[0.7rem] font-bold text-muted-foreground">
                                        {humanSize(backup.size)}
                                    </span>
                                </div>
                            ))}
                        </div>
                    )}
                </section>

                <div className="grid gap-4 lg:grid-cols-2">
                    <section className="rounded-2xl border border-border/70 bg-white p-5 shadow-sm dark:bg-card">
                        <h2 className="text-sm font-extrabold text-upel-navy dark:text-foreground">
                            Programación
                        </h2>
                        <ul className="mt-3 space-y-2 text-xs text-muted-foreground">
                            <li className="flex items-center gap-2">
                                <CheckCircle2 className="h-4 w-4 text-upel-green" />
                                Respaldo diario a las {status.schedule.run}.
                            </li>
                            <li className="flex items-center gap-2">
                                <CheckCircle2 className="h-4 w-4 text-upel-green" />
                                Limpieza de copias antiguas a las {status.schedule.clean}.
                            </li>
                            <li className="flex items-center gap-2">
                                <CheckCircle2 className="h-4 w-4 text-upel-green" />
                                Monitoreo de salud a las {status.schedule.monitor}.
                            </li>
                            <li className="flex items-center gap-2">
                                {status.dumper.available ? (
                                    <CheckCircle2 className="h-4 w-4 text-upel-green" />
                                ) : (
                                    <AlertTriangle className="h-4 w-4 text-red-500" />
                                )}
                                Volcado {status.dumper.driver}
                                {status.dumper.binary ? ` con ${status.dumper.binary}` : ' nativo'}.
                            </li>
                        </ul>
                    </section>

                    <section className="rounded-2xl border border-border/70 bg-white p-5 shadow-sm dark:bg-card">
                        <h2 className="text-sm font-extrabold text-upel-navy dark:text-foreground">
                            Restauración
                        </h2>
                        <p className="mt-3 text-xs leading-relaxed text-muted-foreground">
                            Descarga la copia desde el panel de Backblaze, descomprímela con la contraseña de
                            <code className="mx-1 rounded bg-upel-cloud px-1 py-0.5 text-[0.68rem] dark:bg-muted">
                                BACKUP_PASSWORD
                            </code>
                            y restaura el volcado en una base vacía. Hazlo con la aplicación en mantenimiento y
                            verifica el acceso antes de reabrir el portal.
                        </p>
                        <p className="mt-3 text-[0.68rem] text-muted-foreground">
                            Los expedientes y sus imágenes no viajan en este respaldo: su bucket conserva
                            versiones anteriores y objetos bloqueados.
                        </p>
                    </section>
                </div>

                <p className="text-[0.68rem] text-muted-foreground">
                    Pantalla de solo superadministración ·{' '}
                    <button
                        type="button"
                        onClick={() => router.reload({ only: ['status'] })}
                        className="font-bold text-upel-blue hover:underline"
                    >
                        actualizar estado
                    </button>
                </p>
            </div>
        </>
    );
}
