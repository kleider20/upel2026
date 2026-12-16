import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { PageHeader } from '@/components/portal/page-header';
import PasskeyVerify from '@/components/passkey-verify';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import StudentLayout from '@/layouts/student-layout';
import { store } from '@/routes/password/confirm';
import {
    index as confirmOptions,
    store as confirmStore,
} from '@/actions/Laravel/Passkeys/Http/Controllers/PasskeyConfirmationController';

/**
 * Confirmación de contraseña dentro del portal estudiantil.
 */
export default function StudentConfirmPassword() {
    return (
        <>
            <Head title="Confirmar contraseña · Portal Estudiantil UPEL" />

            {/* EN: Explicit tab fallback: the confirm-password URL lives
                outside the student nav tree, so URL derivation cannot resolve
                it. ES: Pestaña explícita de respaldo: la URL de confirmar
                contraseña vive fuera del árbol de navegación estudiantil, así
                que la derivación por URL no puede resolverla. */}
            <StudentLayout activeTab="seguridad">
                <div className="mx-auto w-full max-w-2xl space-y-6">
                    <PageHeader
                        eyebrow="Acceso seguro"
                        title="Confirma tu contraseña"
                        description="Esta es un área protegida. Confirma tu contraseña para continuar."
                    />

                    <section className="rounded-2xl border border-border/80 bg-white p-6 shadow-sm dark:bg-card">
                        <PasskeyVerify
                            routes={{
                                options: confirmOptions(),
                                submit: confirmStore(),
                            }}
                            label="Confirmar con passkey"
                            loadingLabel="Confirmando…"
                            separator="O confirma con tu contraseña"
                        />

                        <Form {...store.form()} resetOnSuccess={['password']}>
                            {({ processing, errors }) => (
                                <div className="space-y-5">
                                    <div>
                                        <label
                                            htmlFor="confirm-password"
                                            className="mb-1.5 block text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase"
                                        >
                                            Contraseña
                                        </label>
                                        <PasswordInput
                                            id="confirm-password"
                                            name="password"
                                            placeholder="Tu contraseña"
                                            autoComplete="current-password"
                                            autoFocus
                                        />
                                        <InputError
                                            message={errors.password}
                                            className="mt-1 text-xs"
                                        />
                                    </div>

                                    <Button
                                        className="w-full"
                                        disabled={processing}
                                        data-test="confirm-password-button"
                                    >
                                        {processing ? <Spinner /> : null}
                                        Confirmar contraseña
                                    </Button>
                                </div>
                            )}
                        </Form>
                    </section>
                </div>
            </StudentLayout>
        </>
    );
}
