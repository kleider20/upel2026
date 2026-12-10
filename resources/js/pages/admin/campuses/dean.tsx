import { type FormEvent } from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, UserPlus } from 'lucide-react';
import InputError from '@/components/input-error';
import { InitialPasswordModal } from '@/components/admin/initial-password-modal';
import { PageHeader } from '@/components/portal/page-header';
import { Button } from '@/components/ui/button';
import { index as nucleosIndex } from '@/routes/admin/campuses';
import { store as storeDecano } from '@/routes/admin/campuses/dean';

type Campus = {
    id: number;
    code: string;
    name: string;
    full_name: string;
    state: string | null;
    municipality: string | null;
    parish: string | null;
    address: string | null;
    schedule: string | null;
};

type Props = {
    campus: Campus;
};

const inputClass =
    'h-11 w-full rounded-xl border border-border bg-upel-cloud/50 px-3 text-sm font-semibold text-foreground focus:border-upel-blue focus:outline-none dark:bg-muted/40';

export default function AdminCampusDean({ campus }: Props) {
    const form = useForm({ name: '', email: '' });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.post(storeDecano(campus.id).url, { preserveScroll: true });
    };

    return (
        <>
            <Head title="Nuevo decano" />

            <div className="space-y-6">
                <PageHeader
                    eyebrow="Sedes"
                    title="Nuevo decano"
                    description={`Crea el decano de la sede ${campus.name}. Se emite una contraseña temporal de un solo uso con cambio obligatorio.`}
                    actions={
                        <Link
                            href={nucleosIndex()}
                            className="inline-flex items-center gap-2 rounded-xl border border-border bg-white px-4 py-2.5 text-xs font-bold text-upel-navy transition-colors hover:bg-upel-cloud dark:bg-card dark:text-foreground"
                        >
                            <ArrowLeft className="h-4 w-4" />
                            Volver a sedes
                        </Link>
                    }
                />

                <div className="grid gap-6 lg:grid-cols-[1fr_320px]">
                    <form onSubmit={submit} className="space-y-5 rounded-2xl border border-border/70 bg-white p-6 shadow-sm dark:bg-card">
                        <div>
                            <label className="mb-1.5 block text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase">Nombre</label>
                            <input value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} className={inputClass} />
                            <InputError message={form.errors.name} className="mt-1 text-xs" />
                        </div>

                        <div>
                            <label className="mb-1.5 block text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase">Correo</label>
                            <input type="email" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} className={inputClass} />
                            <InputError message={form.errors.email} className="mt-1 text-xs" />
                        </div>

                        <Button type="submit" disabled={form.processing} className="gap-2">
                            <UserPlus className="h-4 w-4" />
                            Crear decano
                        </Button>
                    </form>

                    <aside className="rounded-2xl border border-border/70 bg-white p-5 shadow-sm dark:bg-card">
                        <p className="text-[0.65rem] font-bold tracking-[0.14em] uppercase text-upel-blue">Sede</p>
                        <p className="mt-3 font-display text-lg font-bold text-upel-navy dark:text-foreground">{campus.name}</p>
                        <p className="mt-1 text-xs font-bold text-muted-foreground">{campus.code}</p>
                        <dl className="mt-4 space-y-2 border-t border-border pt-4 text-xs">
                            <div className="flex justify-between gap-3"><dt className="text-muted-foreground">Ubicación</dt><dd>{[campus.parish, campus.municipality, campus.state].filter(Boolean).join(' · ') || '—'}</dd></div>
                        </dl>
                        <p className="mt-4 text-[0.65rem] leading-relaxed text-muted-foreground">
                            El decano completa teléfono, correo, dirección y horario de la sede; la ubicación la define el superadministrador por parroquia.
                        </p>
                    </aside>
                </div>
            </div>

            <InitialPasswordModal />
        </>
    );
}
