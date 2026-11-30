import type { FormEvent } from 'react';
import { Head, useForm } from '@inertiajs/react';
import { store as storeStep1 } from '@/routes/setup/step1';

type Nucleo = {
    nombre?: string;
    codigo?: string;
    nombre_completo?: string;
    telefono?: string;
    email_contacto?: string;
    direccion?: string;
    horario?: string;
};

const inputClass = 'h-10 w-full rounded-xl border border-border bg-upel-cloud/50 px-3 text-sm font-semibold text-upel-navy focus:border-upel-blue focus:outline-none dark:bg-muted/40 dark:text-foreground';
const labelClass = 'mb-1 block text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase';

/** Paso 1 del asistente: datos del núcleo. */
export default function SetupStep1({ nucleo }: { nucleo: Nucleo }) {
    const form = useForm({
        nombre: nucleo.nombre ?? '',
        codigo: nucleo.codigo ?? '',
        nombre_completo: nucleo.nombre_completo ?? '',
        telefono: nucleo.telefono ?? '',
        email_contacto: nucleo.email_contacto ?? '',
        direccion: nucleo.direccion ?? '',
        horario: nucleo.horario ?? '',
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.post(storeStep1().url);
    };

    return (
        <>
            <Head title="Configuración inicial · Paso 1" />
            <div className="flex min-h-screen items-center justify-center bg-upel-cloud px-4 py-10">
                <form
                    onSubmit={submit}
                    className="w-full max-w-xl space-y-5 rounded-[24px] border border-border/70 bg-white p-8 shadow-xl dark:bg-card"
                >
                    <div>
                        <p className="text-xs font-extrabold tracking-[0.16em] text-upel-blue uppercase">
                            Paso 1 de 3
                        </p>
                        <h1 className="mt-2 font-display text-2xl font-bold text-upel-navy dark:text-foreground">
                            Datos del núcleo
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Define la identidad de la Entidad Académica de esta instalación.
                        </p>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label htmlFor="nombre" className={labelClass}>Nombre</label>
                            <input id="nombre" value={form.data.nombre} onChange={(e) => form.setData('nombre', e.target.value)} className={inputClass} />
                        </div>
                        <div>
                            <label htmlFor="codigo" className={labelClass}>Código</label>
                            <input id="codigo" value={form.data.codigo} onChange={(e) => form.setData('codigo', e.target.value.toUpperCase())} className={inputClass} placeholder="LG" />
                        </div>
                        <div className="sm:col-span-2">
                            <label htmlFor="nombre_completo" className={labelClass}>Nombre completo</label>
                            <input id="nombre_completo" value={form.data.nombre_completo} onChange={(e) => form.setData('nombre_completo', e.target.value)} className={inputClass} placeholder="EA La Guaira" />
                        </div>
                        <div>
                            <label htmlFor="telefono" className={labelClass}>Teléfono</label>
                            <input id="telefono" value={form.data.telefono} onChange={(e) => form.setData('telefono', e.target.value)} className={inputClass} />
                        </div>
                        <div>
                            <label htmlFor="email_contacto" className={labelClass}>Correo de contacto</label>
                            <input id="email_contacto" type="email" value={form.data.email_contacto} onChange={(e) => form.setData('email_contacto', e.target.value)} className={inputClass} />
                        </div>
                        <div className="sm:col-span-2">
                            <label htmlFor="direccion" className={labelClass}>Dirección</label>
                            <input id="direccion" value={form.data.direccion} onChange={(e) => form.setData('direccion', e.target.value)} className={inputClass} />
                        </div>
                        <div className="sm:col-span-2">
                            <label htmlFor="horario" className={labelClass}>Horario de atención</label>
                            <input id="horario" value={form.data.horario} onChange={(e) => form.setData('horario', e.target.value)} className={inputClass} placeholder="Lunes a viernes 8:00 AM - 4:00 PM" />
                        </div>
                    </div>

                    <button type="submit" disabled={form.processing} className="w-full rounded-xl bg-upel-navy px-4 py-3 text-sm font-bold text-white disabled:opacity-60">
                        Continuar
                    </button>
                </form>
            </div>
        </>
    );
}
