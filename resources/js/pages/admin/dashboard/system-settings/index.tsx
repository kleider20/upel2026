import type { FormEvent } from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Building2, Save } from 'lucide-react';
import InputError from '@/components/input-error';
import { PageHeader } from '@/components/portal/page-header';
import { dashboard as adminDashboard } from '@/routes/admin';
import { update as updateNucleo } from '@/routes/admin/system-settings/nucleo';

type Nucleo = {
    id: number;
    codigo: string;
    nombre: string;
    nombre_completo: string;
    tipo: string;
    activo: boolean;
};

type Props = {
    nucleos: Nucleo[];
    current_nucleo_id: number | null;
};

/** Configuración del núcleo activo, sin variables de entorno. */
export default function AdminSystemSettingsPage({ nucleos, current_nucleo_id }: Props) {
    const form = useForm({ nucleo_id: String(current_nucleo_id ?? nucleos[0]?.id ?? '') });
    const selected = nucleos.find((n) => String(n.id) === form.data.nucleo_id);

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
                                htmlFor="nucleo_id"
                                className="mb-1.5 block text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase"
                            >
                                Núcleo activo
                            </label>
                            <select
                                id="nucleo_id"
                                value={form.data.nucleo_id}
                                onChange={(e) => form.setData('nucleo_id', e.target.value)}
                                className="h-11 w-full rounded-xl border border-border bg-upel-cloud/50 px-3 text-sm font-semibold text-foreground focus:border-upel-blue focus:outline-none dark:bg-muted/40"
                            >
                                {nucleos.map((nucleo) => (
                                    <option key={nucleo.id} value={nucleo.id}>
                                        {nucleo.codigo} · {nucleo.nombre}
                                    </option>
                                ))}
                            </select>
                            <InputError message={form.errors.nucleo_id} className="mt-1 text-xs" />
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
                            {selected?.nombre_completo ?? '—'}
                        </p>
                        <dl className="mt-4 space-y-2 border-t border-border pt-4 text-xs">
                            <div className="flex justify-between gap-3">
                                <dt className="text-muted-foreground">Código</dt>
                                <dd className="font-bold text-upel-navy dark:text-foreground">{selected?.codigo ?? '—'}</dd>
                            </div>
                            <div className="flex justify-between gap-3">
                                <dt className="text-muted-foreground">Nombre</dt>
                                <dd className="font-bold text-upel-navy dark:text-foreground">{selected?.nombre ?? '—'}</dd>
                            </div>
                            <div className="flex justify-between gap-3">
                                <dt className="text-muted-foreground">Jerarquía</dt>
                                <dd className="font-bold text-upel-navy dark:text-foreground">{selected?.tipo ?? '—'}</dd>
                            </div>
                        </dl>
                        <p className="mt-4 rounded-xl bg-upel-cloud/70 px-3 py-2.5 text-[0.65rem] leading-relaxed text-muted-foreground dark:bg-muted/30">
                            {nucleos.length} núcleos registrados. El cambio se guarda
                            en la base de datos, no en el archivo .env.
                        </p>
                    </aside>
                </form>
            </div>
        </>
    );
}
