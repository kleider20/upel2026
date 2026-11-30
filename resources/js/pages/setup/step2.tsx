import type { FormEvent } from 'react';
import { Head, useForm } from '@inertiajs/react';
import { store as storeStep2 } from '@/routes/setup/step2';

type Nucleo = { nombre?: string; codigo?: string };
type NucleoOption = { id: number; nombre: string };

const inputClass = 'h-10 w-full rounded-xl border border-border bg-upel-cloud/50 px-3 text-sm font-semibold text-upel-navy focus:border-upel-blue focus:outline-none dark:bg-muted/40 dark:text-foreground';
const labelClass = 'mb-1 block text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase';

/** Paso 2 del asistente: jerarquía del núcleo. */
export default function SetupStep2({ nucleo, nucleos }: { nucleo: Nucleo; nucleos: NucleoOption[] }) {
    const form = useForm({
        tipo: 'principal',
        nucleo_padre_id: '',
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.post(storeStep2().url);
    };

    return (
        <>
            <Head title="Configuración inicial · Paso 2" />
            <div className="flex min-h-screen items-center justify-center bg-upel-cloud px-4 py-10">
                <form onSubmit={submit} className="w-full max-w-xl space-y-5 rounded-[24px] border border-border/70 bg-white p-8 shadow-xl dark:bg-card">
                    <div>
                        <p className="text-xs font-extrabold tracking-[0.16em] text-upel-blue uppercase">Paso 2 de 3</p>
                        <h1 className="mt-2 font-display text-2xl font-bold text-upel-navy dark:text-foreground">Jerarquía</h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Núcleo: {nucleo.nombre ?? '—'} ({nucleo.codigo ?? '—'})
                        </p>
                    </div>

                    <div>
                        <label htmlFor="tipo" className={labelClass}>Tipo de núcleo</label>
                        <select id="tipo" value={form.data.tipo} onChange={(e) => form.setData('tipo', e.target.value)} className={inputClass}>
                            <option value="principal">Principal</option>
                            <option value="secundario">Secundario</option>
                            <option value="independiente">Independiente</option>
                        </select>
                    </div>

                    {form.data.tipo === 'secundario' && (
                        <div>
                            <label htmlFor="nucleo_padre_id" className={labelClass}>Núcleo principal</label>
                            <select
                                id="nucleo_padre_id"
                                value={form.data.nucleo_padre_id}
                                onChange={(e) => form.setData('nucleo_padre_id', e.target.value)}
                                className={inputClass}
                            >
                                <option value="">Selecciona un núcleo principal</option>
                                {nucleos.map((option) => (
                                    <option key={option.id} value={option.id}>{option.nombre}</option>
                                ))}
                            </select>
                        </div>
                    )}

                    <button type="submit" disabled={form.processing} className="w-full rounded-xl bg-upel-navy px-4 py-3 text-sm font-bold text-white disabled:opacity-60">
                        Continuar
                    </button>
                </form>
            </div>
        </>
    );
}
