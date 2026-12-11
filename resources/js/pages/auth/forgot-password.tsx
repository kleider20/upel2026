import { Head, Link, useForm } from '@inertiajs/react';
import { Loader2, Mail, ShieldCheck } from 'lucide-react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { FlashMessages } from '@/components/flash-messages';
import { UpelLogo } from '@/components/landing/brand';
import { login } from '@/routes';
import { email } from '@/routes/password';

/**
 * Recuperación de contraseña con el mismo diseño del acceso institucional.
 */
export default function ForgotPassword({ status }: { status?: string }) {
    const form = useForm({
        email: '',
    });

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.post(email().url);
    };

    return (
        <>
            <Head title="Recuperar contraseña" />
            <FlashMessages />

            <div className="relative flex min-h-screen w-full items-center justify-center bg-[linear-gradient(135deg,#0a2540_0%,#113a63_50%,#1e5fa8_100%)] p-4 sm:p-6 lg:p-8">
                <div
                    className="upel-grid pointer-events-none absolute inset-0 opacity-40"
                    aria-hidden="true"
                />

                <div className="relative w-full max-w-md overflow-hidden rounded-[24px] border border-white/15 bg-white shadow-[0_40px_100px_-30px_rgba(10,37,64,0.65)]">
                    <div className="relative bg-[linear-gradient(125deg,#0a2540_0%,#113a63_60%,#1e5fa8_100%)] px-6 pt-6 pb-7 text-white">
                        <div className="relative">
                            <Link
                                href="/"
                                className="inline-block transition-opacity hover:opacity-85"
                            >
                                <UpelLogo variant="light" className="h-10" />
                            </Link>
                            <h1 className="mt-4 font-display text-2xl font-bold text-white">
                                Recuperar contraseña
                            </h1>
                            <p className="mt-1 text-sm text-white/70">
                                Ingresa tu correo para recibir un enlace de
                                restablecimiento de contraseña.
                            </p>
                        </div>
                    </div>

                    <div className="bg-white px-6 py-6">
                        {status && (
                            <div className="mb-4 rounded-xl bg-emerald-50 px-3.5 py-2.5 text-center text-xs font-semibold text-emerald-800">
                                {status}
                            </div>
                        )}

                        <form onSubmit={submit} className="space-y-4">
                            <div>
                                <label
                                    htmlFor="forgot-email"
                                    className="mb-1.5 block text-[0.72rem] font-extrabold text-upel-navy"
                                >
                                    Correo electrónico
                                </label>
                                <div className="relative">
                                    <Mail
                                        className="pointer-events-none absolute top-1/2 left-3 z-10 size-4 -translate-y-1/2 text-upel-slate"
                                        aria-hidden="true"
                                    />
                                    <input
                                        id="forgot-email"
                                        type="email"
                                        name="email"
                                        required
                                        autoFocus
                                        autoComplete="email"
                                        value={form.data.email}
                                        onChange={(event) =>
                                            form.setData('email', event.target.value)
                                        }
                                        placeholder="nombre@correo.com"
                                        aria-invalid={Boolean(form.errors.email)}
                                        className="h-11 w-full rounded-[11px] border border-upel-mist bg-upel-cloud/50 pr-3 pl-9 text-sm font-medium text-upel-navy placeholder:text-upel-slate/50 focus:border-upel-blue focus:bg-white focus:outline-none"
                                    />
                                </div>
                                <InputError message={form.errors.email} className="mt-1" />
                            </div>

                            <button
                                type="submit"
                                disabled={form.processing}
                                className="inline-flex w-full items-center justify-center gap-2 rounded-[13px] bg-upel-navy px-5 py-3 text-sm font-extrabold text-white transition-all duration-300 hover:bg-upel-navy-800 disabled:cursor-wait disabled:opacity-70"
                            >
                                {form.processing ? (
                                    <Loader2 className="size-4 animate-spin" aria-hidden="true" />
                                ) : (
                                    <ShieldCheck className="size-4" aria-hidden="true" />
                                )}
                                {form.processing ? 'Enviando...' : 'Enviar enlace de restablecimiento'}
                            </button>
                        </form>

                        <div className="mt-5 border-t border-upel-mist pt-4 text-center text-[0.72rem] font-semibold text-upel-slate">
                            <span>O vuelve a </span>
                            <Link
                                href={login()}
                                className="font-bold text-upel-blue transition-colors hover:text-upel-navy"
                            >
                                iniciar sesión
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </>
    );
}

ForgotPassword.layout = null;
