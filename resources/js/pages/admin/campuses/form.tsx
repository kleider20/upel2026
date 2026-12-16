import { useMemo, useState, type FormEvent } from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, Save } from 'lucide-react';
import InputError from '@/components/input-error';
import { InitialPasswordModal } from '@/components/admin/initial-password-modal';
import { PageHeader } from '@/components/portal/page-header';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { dashboard as adminDashboard } from '@/routes/admin';
import { index as nucleosIndex, store, update } from '@/routes/admin/campuses';

type Parish = { id: number; name: string };
type Municipality = { id: number; name: string; parishes: Parish[] };
type StateGeo = { id: number; name: string; code: string; municipalities: Municipality[] };

type CampusRecord = {
    id: number;
    name: string;
    full_name: string;
    state_id: number | null;
    municipality_id: number | null;
    parish_id: number | null;
    phone: string | null;
    contact_email: string | null;
    address: string | null;
    schedule: string | null;
    is_active: boolean;
    is_master: boolean;
    seal_image_url?: string | null;
};

type Props = {
    campus: CampusRecord | null;
    geography: StateGeo[];
    can_manage: boolean;
};

const inputClass =
    'h-11 w-full rounded-xl border border-border bg-upel-cloud/50 px-3 text-sm font-semibold text-foreground focus:border-upel-blue focus:outline-none dark:bg-muted/40';

export default function AdminCampusForm({ campus, geography }: Props) {
    const isEdit = campus !== null;

    const form = useForm({
        state_id: campus?.state_id ? String(campus.state_id) : '',
        municipality_id: campus?.municipality_id ? String(campus.municipality_id) : '',
        parish_id: campus?.parish_id ? String(campus.parish_id) : '',
        name: campus?.name ?? '',
        full_name: campus?.full_name ?? '',
        phone: campus?.phone ?? '',
        contact_email: campus?.contact_email ?? '',
        address: campus?.address ?? '',
        schedule: campus?.schedule ?? '',
        is_active: campus?.is_active ?? true,
        is_master: campus?.is_master ?? false,
        seal_image: null as File | null,
        decano: { name: '', email: '' },
    });

    const state = useMemo(
        () => geography.find((e) => String(e.id) === form.data.state_id) ?? null,
        [geography, form.data.state_id],
    );

    const municipality = useMemo(
        () => state?.municipalities.find((m) => String(m.id) === form.data.municipality_id) ?? null,
        [state, form.data.municipality_id],
    );

    const onState = (value: string) => {
        form.setData((data) => ({ ...data, state_id: value, municipality_id: '', parish_id: '' }));
    };

    const onMunicipality = (value: string) => {
        form.setData((data) => ({ ...data, municipality_id: value, parish_id: '' }));
    };

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (isEdit && campus) {
            form.transform((data) => ({ ...data, _method: 'put' }));
            form.post(update(campus.id).url, { preserveScroll: true, forceFormData: true });
        } else {
            form.post(store.url(), { preserveScroll: true, forceFormData: true });
        }
    };

    return (
        <>
            <Head title={isEdit ? 'Editar sede' : 'Nueva sede'} />

            <div className="space-y-6">
                <PageHeader
                    eyebrow="Sistema"
                    title={isEdit ? 'Editar sede' : 'Nueva sede'}
                    description="Elige la ubicación por estado, municipio y parroquia. La sede es un campus; la parroquia es su ubicación, no su identidad."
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

                <form onSubmit={submit} className="space-y-6">
                    <section className="space-y-5 rounded-2xl border border-border/70 bg-white p-6 shadow-sm dark:bg-card">
                        <h2 className="text-sm font-bold text-upel-navy dark:text-foreground">Ubicación</h2>

                        <div className="grid gap-4 sm:grid-cols-3">
                            <Field label="Estado" name="state_id" error={form.errors.state_id}>
                                <select
                                    id="state_id"
                                    value={form.data.state_id}
                                    onChange={(e) => onState(e.target.value)}
                                    className={inputClass}
                                >
                                    <option value="">Selecciona un estado</option>
                                    {geography.map((e) => (
                                        <option key={e.id} value={e.id}>{e.name}</option>
                                    ))}
                                </select>
                            </Field>

                            <Field label="Municipio" name="municipality_id" error={form.errors.municipality_id}>
                                <select
                                    id="municipality_id"
                                    value={form.data.municipality_id}
                                    onChange={(e) => onMunicipality(e.target.value)}
                                    disabled={!state}
                                    className={inputClass}
                                >
                                    <option value="">Selecciona un municipio</option>
                                    {(state?.municipalities ?? []).map((m) => (
                                        <option key={m.id} value={m.id}>{m.name}</option>
                                    ))}
                                </select>
                            </Field>

                            <Field label="Parroquia" name="parish_id" error={form.errors.parish_id}>
                                <select
                                    id="parish_id"
                                    value={form.data.parish_id}
                                    onChange={(e) => form.setData('parish_id', e.target.value)}
                                    disabled={!municipality}
                                    className={inputClass}
                                >
                                    <option value="">Selecciona una parroquia</option>
                                    {(municipality?.parishes ?? []).map((p) => (
                                        <option key={p.id} value={p.id}>{p.name}</option>
                                    ))}
                                </select>
                            </Field>
                        </div>
                    </section>

                    <section className="space-y-5 rounded-2xl border border-border/70 bg-white p-6 shadow-sm dark:bg-card">
                        <h2 className="text-sm font-bold text-upel-navy dark:text-foreground">Datos de la sede</h2>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field label="Nombre de la sede" name="name" error={form.errors.name}>
                                <input
                                    id="name"
                                    value={form.data.name}
                                    onChange={(e) => form.setData('name', e.target.value)}
                                    placeholder="Ej. La Guaira – Macuto"
                                    className={inputClass}
                                />
                            </Field>

                            <Field label="Nombre completo" name="full_name" error={form.errors.full_name}>
                                <input
                                    id="full_name"
                                    value={form.data.full_name}
                                    onChange={(e) => form.setData('full_name', e.target.value)}
                                    placeholder="Ej. Escuela de Artes La Guaira - Macuto"
                                    className={inputClass}
                                />
                            </Field>

                            <Field label="Teléfono" name="phone" error={form.errors.phone}>
                                <input id="phone" value={form.data.phone} onChange={(e) => form.setData('phone', e.target.value)} className={inputClass} />
                            </Field>

                            <Field label="Correo de contacto" name="contact_email" error={form.errors.contact_email}>
                                <input id="contact_email" type="email" value={form.data.contact_email} onChange={(e) => form.setData('contact_email', e.target.value)} className={inputClass} />
                            </Field>

                            <Field label="Dirección" name="address" error={form.errors.address}>
                                <input id="address" value={form.data.address} onChange={(e) => form.setData('address', e.target.value)} className={inputClass} />
                            </Field>

                            <Field label="Horario" name="schedule" error={form.errors.schedule}>
                                <input id="schedule" value={form.data.schedule} onChange={(e) => form.setData('schedule', e.target.value)} className={inputClass} />
                            </Field>
                        </div>

                        <label className="flex items-center gap-2 text-sm font-semibold text-upel-navy dark:text-foreground">
                            <Checkbox checked={form.data.is_active} onCheckedChange={(v) => form.setData('is_active', v === true)} />
                            Sede activa
                        </label>

                        <label className="flex items-center gap-2 text-sm font-semibold text-upel-navy dark:text-foreground">
                            <Checkbox checked={form.data.is_master} onCheckedChange={(v) => form.setData('is_master', v === true)} />
                            Sede maestra (Rectorado)
                        </label>
                        <p className="text-xs text-muted-foreground">
                            Solo puede existir una sede maestra. Al marcarla, se desmarca automáticamente la anterior.
                        </p>
                    </section>

                    <section className="space-y-4 rounded-2xl border border-border/70 bg-white p-6 shadow-sm dark:bg-card">
                        <h2 className="text-sm font-bold text-upel-navy dark:text-foreground">Sello institucional</h2>
                        <p className="text-xs text-muted-foreground">Imagen PNG/JPG/WEBP. Se eliminará el fondo blanco para estamparlo en constancias oficiales.</p>
                        {campus?.seal_image_url ? <img src={campus.seal_image_url} alt="Sello actual" className="h-24 rounded-md border bg-white p-2" /> : null}
                        <input type="file" accept="image/png,image/jpeg,image/webp" onChange={(e) => form.setData('seal_image', e.target.files?.[0] ?? null)} className={inputClass} />
                        <InputError message={(form.errors as Record<string, string>).seal_image} />
                    </section>

                    {!isEdit ? (
                        <section className="space-y-5 rounded-2xl border border-border/70 bg-white p-6 shadow-sm dark:bg-card">
                            <h2 className="text-sm font-bold text-upel-navy dark:text-foreground">Decano (opcional)</h2>
                            <p className="text-xs text-muted-foreground">
                                Si completas estos datos, se crea la sede y el decano en una transacción. Se enviará una contraseña temporal de un solo uso con cambio obligatorio.
                            </p>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <Field label="Nombre del decano" name="decano.name" error={form.errors['decano.name']}>
                                    <input
                                        id="decano_name"
                                        value={form.data.decano.name}
                                        onChange={(e) => form.setData('decano', { ...form.data.decano, name: e.target.value })}
                                        className={inputClass}
                                    />
                                </Field>

                                <Field label="Correo del decano" name="decano.email" error={form.errors['decano.email']}>
                                    <input
                                        id="decano_email"
                                        type="email"
                                        value={form.data.decano.email}
                                        onChange={(e) => form.setData('decano', { ...form.data.decano, email: e.target.value })}
                                        className={inputClass}
                                    />
                                </Field>
                            </div>
                        </section>
                    ) : null}

                    <div className="flex items-center justify-end gap-3">
                        <Button type="submit" disabled={form.processing} className="gap-2">
                            <Save className="h-4 w-4" />
                            {isEdit ? 'Guardar cambios' : 'Crear sede'}
                        </Button>
                    </div>
                </form>
            </div>

            <InitialPasswordModal />
        </>
    );
}

function Field({
    label,
    name,
    error,
    children,
}: {
    label: string;
    name: string;
    error?: string;
    children: React.ReactNode;
}) {
    return (
        <div>
            <label htmlFor={name.replace(/\W/g, '_')} className="mb-1.5 block text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase">
                {label}
            </label>
            {children}
            <InputError message={error} className="mt-1 text-xs" />
        </div>
    );
}
