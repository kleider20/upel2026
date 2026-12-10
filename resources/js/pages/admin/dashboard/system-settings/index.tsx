import type { FormEvent } from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Building2, Save } from 'lucide-react';
import InputError from '@/components/input-error';
import { PageHeader } from '@/components/portal/page-header';
import { dashboard as adminDashboard } from '@/routes/admin';
import { update as updateNucleo } from '@/routes/admin/system-settings/campus';

type Campus = {
    id: number;
    code: string;
    name: string;
    full_name: string;
    is_active: boolean;
};

type Props = {
    campuses: Campus[];
    current_campus_id: number | null;
};

/** Configuración del núcleo activo, sin variables de entorno. */
export default function AdminSystemSettingsPage({ campuses, current_campus_id }: Props) {
    const form = useForm({ campus_id: String(current_campus_id ?? campuses[0]?.id ?? '') });
    const selected = campuses.find((n) => String(n.id) === form.data.campus_id);

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.put(updateNucleo().url, { preserveScroll: true });
    };

    return (
        <>
            <Head title="Configuración del núcleo" />

            <div className="space-y-6">
                <PageHeader
                    eyebrow="Sistema"
                    title="Configuración del núcleo"
                    description="El núcleo elegido determina qué datos se muestran en los portales y en los documentos generados."
                    actions={
                        <Link
                            href={adminDashboard()}
                            className="inline-flex items-center gap-2 rounded-xl border border-border bg-white px-4 py-2.5 text-xs font-bold text-upel-navy transition-colors hover:bg-upel-cloud dark:bg-card dark:text-foreground"
                        >
                            <ArrowLeft className="h-4 w-4" />
                            Volver al panel
                        </Link>
                    }
                />

                <form
                    onSubmit={submit}
                    className="grid gap-6 lg:grid-cols-[1fr_320px]"
                >
                    <section className="space-y-5 rounded-2xl border border-border/70 bg-white p-6 shadow-sm dark:bg-card">
                        <div>
                            <label
                                htmlFor="campus_id"
                                className="mb-1.5 block text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase"
                            >
                                Núcleo activo
                            </label>
                            <select
                                id="campus_id"
                                value={form.data.campus_id}
                                onChange={(e) => form.setData('campus_id', e.target.value)}
                                className="h-11 w-full rounded-xl border border-border bg-upel-cloud/50 px-3 text-sm font-semibold text-foreground focus:border-upel-blue focus:outline-none dark:bg-muted/40"
                            >
                                {campuses.map((campus) => (
                                    <option key={campus.id} value={campus.id}>
                                        {campus.code} — {campus.name}
                                    </option>
                                ))}
                            </select>
                            <InputError message={form.errors.campus_id} className="mt-1 text-xs" />
                        </div>

                        <button
                            type="submit"
                            disabled={form.processing}
                            className="inline-flex items-center gap-2 rounded-xl bg-upel-navy px-4 py-2.5 text-xs font-bold text-white transition-colors hover:bg-upel-navy/90 disabled:opacity-60"
                        >
                            <Save className="h-4 w-4" />
                            Guardar configuración
                        </button>
                    </section>

                    <aside className="rounded-2xl border border-border/70 bg-white p-5 shadow-sm dark:bg-card">
                        <div className="flex items-center gap-2 text-upel-blue">
                            <Building2 className="h-4 w-4" />
                            <p className="text-[0.65rem] font-bold tracking-[0.14em] uppercase">
                                Entidad Académica
                            </p>
                        </div>
                        <p className="mt-4 font-display text-lg font-bold text-upel-navy dark:text-foreground">
                            {selected?.full_name ?? '—'}
                        </p>
                        <dl className="mt-4 space-y-2 border-t border-border pt-4 text-xs">
                            <div className="flex justify-between gap-3">
                                <dt className="text-muted-foreground">Código</dt>
                                <dd className="font-bold text-upel-navy dark:text-foreground">{selected?.code ?? '—'}</dd>
                            </div>
                            <div className="flex justify-between gap-3">
                                <dt className="text-muted-foreground">Nombre</dt>
                                <dd className="font-bold text-upel-navy dark:text-foreground">{selected?.name ?? '—'}</dd>
                            </div>
                            <div className="flex justify-between gap-3">
                                <dt className="text-muted-foreground">Estado</dt>
                                <dd className="font-bold text-upel-navy dark:text-foreground">{selected?.is_active ? 'Activa' : 'Inactiva'}</dd>
                            </div>
                        </dl>
                        <p className="mt-4 rounded-xl bg-upel-cloud/70 px-3 py-2.5 text-[0.65rem] leading-relaxed text-muted-foreground dark:bg-muted/30">
                            {campuses.length} núcleos registrados. El cambio se guarda
                            en la base de datos, no en el archivo .env.
                        </p>
                    </aside>
                </form>
            </div>
        </>
    );
}