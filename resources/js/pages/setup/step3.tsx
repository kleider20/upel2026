import type { FormEvent } from 'react';
import { Head, useForm } from '@inertiajs/react';
import PasswordInput from '@/components/password-input';
import { store as storeStep3 } from '@/routes/setup/step3';

const inputClass =
    'h-10 w-full rounded-xl border border-border bg-upel-cloud/50 px-3 text-sm font-semibold text-upel-navy focus:border-upel-blue focus:outline-none dark:bg-muted/40 dark:text-foreground';
const labelClass =
    'mb-1 block text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase';

/** Paso 3 del asistente: cuenta del decano. */
export default function SetupStep3({
    nucleo,
}: {
    nucleo: { nombre?: string };
}) {
    const form = useForm({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.post(storeStep3().url);
    };

    return (
        <>
            <Head title="Configuración inicial · Paso 3" />
            <div className="flex min-h-screen items-center justify-center bg-upel-cloud px-4 py-10">
                <form
                    onSubmit={submit}
                    className="w-full max-w-xl space-y-5 rounded-[24px] border border-border/70 bg-white p-8 shadow-xl dark:bg-card"
                >
                    <div>
                        <p className="text-xs font-extrabold tracking-[0.16em] text-upel-blue uppercase">
                            Paso 3 de 3
                        </p>
                        <h1 className="mt-2 font-display text-2xl font-bold text-upel-navy dark:text-foreground">
                            Cuenta del decano
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Núcleo: {nucleo.nombre ?? '—'}
                        </p>
                    </div>

                    <div>
                        <label htmlFor="name" className={labelClass}>
                            Nombre completo
                        </label>
                        <input
                            id="name"
                            value={form.data.name}
                            onChange={(e) =>
                                form.setData('name', e.target.value)
                            }
                            className={inputClass}
                        />
                    </div>
                    <div>
                        <label htmlFor="email" className={labelClass}>
                            Correo
                        </label>
                        <input
                            id="email"
                            type="email"
                            value={form.data.email}
                            onChange={(e) =>
                                form.setData('email', e.target.value)
                            }
                            className={inputClass}
                        />
                    </div>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label htmlFor="password" className={labelClass}>
                                Contraseña
                            </label>
                            <PasswordInput
                                id="password"
                                value={form.data.password}
                                onChange={(e) =>
                                    form.setData('password', e.target.value)
                                }
                                className={inputClass}
                            />
                        </div>
                        <div>
                            <label
                                htmlFor="password_confirmation"
                                className={labelClass}
                            >
                                Confirmar
                            </label>
                            <PasswordInput
                                id="password_confirmation"
                                value={form.data.password_confirmation}
                                onChange={(e) =>
                                    form.setData(
                                        'password_confirmation',
                                        e.target.value,
                                    )
                                }
                                className={inputClass}
                            />
                        </div>
                    </div>

                    <button
                        type="submit"
                        disabled={form.processing}
                        className="w-full rounded-xl bg-upel-navy px-4 py-3 text-sm font-bold text-white disabled:opacity-60"
                    >
                        Finalizar configuración
                    </button>
                </form>
            </div>
        </>
    );
}
