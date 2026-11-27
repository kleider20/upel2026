import { useState } from 'react';
import { Form } from '@inertiajs/react';
import SecurityController from '@/actions/App/Http/Controllers/Settings/SecurityController';
import StudentSecurityController from '@/actions/App/Http/Controllers/Student/StudentSecurityController';
import {
    Check,
    Copy,
    KeyRound,
    Loader2,
    Mail,
    RefreshCw,
    ShieldCheck,
    Smartphone,
} from 'lucide-react';
import { REGEXP_ONLY_DIGITS } from 'input-otp';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { PageHeader } from '@/components/portal/page-header';
import { ToneBadge } from '@/components/portal/tone-badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/components/ui/input-otp';
import { OTP_MAX_LENGTH, useTwoFactorAuth } from '@/hooks/use-two-factor-auth';
import {
    confirm as confirmTwoFactor,
    disable as disableTwoFactor,
    enable as enableTwoFactor,
    regenerateRecoveryCodes,
} from '@/routes/two-factor';

type Props = {
    email: string;
    passwordRules: string;
    canManageTwoFactor: boolean;
    twoFactorEnabled: boolean;
    requiresConfirmation: boolean;
};

const labelClass =
    'mb-1.5 block text-[0.66rem] font-bold tracking-wide text-muted-foreground uppercase';

const panelClass =
    'rounded-2xl border border-border/80 bg-white p-6 shadow-sm dark:bg-card';

const fieldClass =
    'h-10 w-full rounded-xl border border-border bg-upel-cloud/50 px-3 text-xs font-semibold text-foreground placeholder:text-muted-foreground focus:border-upel-blue focus:bg-white focus:outline-none dark:bg-muted/40 dark:focus:bg-card';

/**
 * Apartado de seguridad del portal estudiantil.
 */
export function MiSeguridad({
    email,
    passwordRules,
    canManageTwoFactor,
    twoFactorEnabled,
    requiresConfirmation,
}: Props) {
    const [showSetup, setShowSetup] = useState(false);
    const [code, setCode] = useState('');
    const [codesVisible, setCodesVisible] = useState(false);
    const [copied, setCopied] = useState(false);

    const {
        qrCodeSvg,
        manualSetupKey,
        recoveryCodesList,
        errors,
        clearSetupData,
        clearTwoFactorAuthData,
        fetchSetupData,
        fetchRecoveryCodes,
    } = useTwoFactorAuth();

    const copyKey = async () => {
        if (manualSetupKey === null) {
            return;
        }

        await navigator.clipboard.writeText(manualSetupKey);
        setCopied(true);
        window.setTimeout(() => setCopied(false), 1800);
    };

    const closeSetup = () => {
        if (twoFactorEnabled) {
            clearSetupData();
        }

        setShowSetup(false);
        setCode('');
    };

    return (
        <div className="space-y-6">
            <PageHeader
                eyebrow="Mi cuenta"
                title="Seguridad de la cuenta"
                description="Gestiona tu contraseña y protege el acceso a tu portal con la verificación en dos pasos."
            />

            <section className={panelClass}>
                <div className="flex items-start gap-3">
                    <span className="flex size-10 shrink-0 items-center justify-center rounded-xl bg-upel-navy/5 text-upel-navy ring-1 ring-upel-navy/10 dark:bg-white/5 dark:text-foreground">
                        <KeyRound className="size-5" aria-hidden="true" />
                    </span>
                    <div>
                        <h2 className="font-display text-base font-bold text-upel-navy dark:text-foreground">
                            Cambiar contraseña
                        </h2>
                        <p className="mt-1 text-xs text-muted-foreground">
                            Usa una contraseña larga y única. Deberás ingresar
                            tu contraseña actual para confirmar el cambio.
                        </p>
                    </div>
                </div>

                <Form
                    {...SecurityController.update.form()}
                    options={{ preserveScroll: true }}
                    resetOnError={[
                        'password',
                        'password_confirmation',
                        'current_password',
                    ]}
                    resetOnSuccess
                    className="mt-5 grid gap-4 sm:grid-cols-3"
                >
                    {({ errors: formErrors, processing }) => (
                        <>
                            <div>
                                <label
                                    htmlFor="security-current-password"
                                    className={labelClass}
                                >
                                    Contraseña actual
                                </label>
                                <PasswordInput
                                    id="security-current-password"
                                    name="current_password"
                                    autoComplete="current-password"
                                    className={fieldClass}
                                    placeholder="Contraseña actual"
                                />
                                <InputError
                                    message={formErrors.current_password}
                                    className="mt-1 text-xs"
                                />
                            </div>

                            <div>
                                <label
                                    htmlFor="security-new-password"
                                    className={labelClass}
                                >
                                    Nueva contraseña
                                </label>
                                <PasswordInput
                                    id="security-new-password"
                                    name="password"
                                    autoComplete="new-password"
                                    className={fieldClass}
                                    placeholder="Nueva contraseña"
                                    passwordrules={passwordRules}
                                />
                                <InputError
                                    message={formErrors.password}
                                    className="mt-1 text-xs"
                                />
                            </div>

                            <div>
                                <label
                                    htmlFor="security-password-confirmation"
                                    className={labelClass}
                                >
                                    Confirmar contraseña
                                </label>
                                <PasswordInput
                                    id="security-password-confirmation"
                                    name="password_confirmation"
                                    autoComplete="new-password"
                                    className={fieldClass}
                                    placeholder="Confirmar contraseña"
                                    passwordrules={passwordRules}
                                />
                                <InputError
                                    message={formErrors.password_confirmation}
                                    className="mt-1 text-xs"
                                />
                            </div>

                            <div className="sm:col-span-3">
                                <Button type="submit" disabled={processing}>
                                    {processing ? (
                                        <Loader2
                                            className="size-4 animate-spin"
                                            aria-hidden="true"
                                        />
                                    ) : (
                                        <KeyRound
                                            className="size-4"
                                            aria-hidden="true"
                                        />
                                    )}
                                    Actualizar contraseña
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </section>

            <section className={panelClass}>
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div className="flex items-start gap-3">
                        <span className="flex size-10 shrink-0 items-center justify-center rounded-xl bg-upel-blue/10 text-upel-blue ring-1 ring-upel-blue/15 dark:bg-white/5">
                            <Smartphone className="size-5" aria-hidden="true" />
                        </span>
                        <div>
                            <h2 className="font-display text-base font-bold text-upel-navy dark:text-foreground">
                                Verificación en dos pasos
                            </h2>
                            <p className="mt-1 text-xs text-muted-foreground">
                                Añade una capa extra de protección con un código
                                temporal desde tu teléfono.
                            </p>
                        </div>
                    </div>
                    <ToneBadge tone={twoFactorEnabled ? 'green' : 'slate'}>
                        {twoFactorEnabled ? 'Activada' : 'Desactivada'}
                    </ToneBadge>
                </div>

                {canManageTwoFactor ? (
                    <div className="mt-5 space-y-4">
                        {twoFactorEnabled ? (
                            <>
                                <p className="text-xs leading-relaxed text-muted-foreground">
                                    Al iniciar sesión te pediremos el código de
                                    6 dígitos de tu aplicación autenticadora.
                                </p>

                                <div className="flex flex-wrap items-center gap-2">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() => {
                                            void fetchRecoveryCodes();
                                            setCodesVisible(true);
                                        }}
                                    >
                                        Ver códigos de recuperación
                                    </Button>

                                    <Form
                                        {...disableTwoFactor.form()}
                                        options={{ preserveScroll: true }}
                                        onSuccess={() => {
                                            clearTwoFactorAuthData();
                                            setCodesVisible(false);
                                        }}
                                    >
                                        {({ processing }) => (
                                            <Button
                                                type="submit"
                                                variant="destructive"
                                                disabled={processing}
                                            >
                                                Desactivar 2FA
                                            </Button>
                                        )}
                                    </Form>
                                </div>

                                {codesVisible ? (
                                    <div className="rounded-xl border border-border bg-upel-cloud/40 p-4 dark:bg-muted/40">
                                        <p className="mb-3 text-[0.68rem] font-bold text-upel-navy dark:text-foreground">
                                            Códigos de recuperación
                                        </p>
                                        {errors.length > 0 ? (
                                            <p className="text-xs font-semibold text-red-600">
                                                No se pudieron cargar los
                                                códigos.
                                            </p>
                                        ) : (
                                            <div className="grid gap-1 font-mono text-xs text-foreground">
                                                {recoveryCodesList.length >
                                                0 ? (
                                                    recoveryCodesList.map(
                                                        (item, index) => (
                                                            <span key={index}>
                                                                {item}
                                                            </span>
                                                        ),
                                                    )
                                                ) : (
                                                    <span className="text-muted-foreground">
                                                        Cargando…
                                                    </span>
                                                )}
                                            </div>
                                        )}
                                        {recoveryCodesList.length > 0 ? (
                                            <Form
                                                {...regenerateRecoveryCodes.form()}
                                                options={{
                                                    preserveScroll: true,
                                                }}
                                                onSuccess={() =>
                                                    void fetchRecoveryCodes()
                                                }
                                            >
                                                {({ processing }) => (
                                                    <Button
                                                        type="submit"
                                                        variant="secondary"
                                                        className="mt-3"
                                                        disabled={processing}
                                                    >
                                                        <RefreshCw
                                                            className="size-3.5"
                                                            aria-hidden="true"
                                                        />
                                                        Generar nuevos códigos
                                                    </Button>
                                                )}
                                            </Form>
                                        ) : null}
                                    </div>
                                ) : null}
                            </>
                        ) : (
                            <div className="flex flex-wrap items-center gap-3">
                                <Form
                                    {...enableTwoFactor.form()}
                                    options={{ preserveScroll: true }}
                                    onSuccess={() => {
                                        void fetchSetupData();
                                        setShowSetup(true);
                                    }}
                                >
                                    {({ processing }) => (
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                        >
                                            <ShieldCheck
                                                className="size-4"
                                                aria-hidden="true"
                                            />
                                            Activar verificación en dos pasos
                                        </Button>
                                    )}
                                </Form>
                                <span className="text-[0.68rem] text-muted-foreground">
                                    Necesitarás una aplicación autenticadora.
                                </span>
                            </div>
                        )}
                    </div>
                ) : (
                    <p className="mt-4 text-xs text-muted-foreground">
                        La verificación en dos pasos no está disponible en este
                        momento.
                    </p>
                )}
            </section>

            <Dialog
                open={showSetup}
                onOpenChange={(open) => !open && closeSetup()}
            >
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle className="font-display text-lg font-bold text-upel-navy dark:text-foreground">
                            Configura tu aplicación autenticadora
                        </DialogTitle>
                        <DialogDescription className="text-xs text-muted-foreground">
                            Escanea el código QR con tu aplicación o copia la
                            clave manual. Luego ingresa el código de 6 dígitos
                            para confirmar.
                        </DialogDescription>
                    </DialogHeader>

                    <div className="flex flex-col items-center gap-4">
                        <div className="flex size-52 items-center justify-center rounded-xl border border-border bg-white p-3">
                            {qrCodeSvg ? (
                                <div
                                    className="size-full [&_svg]:size-full"
                                    dangerouslySetInnerHTML={{
                                        __html: qrCodeSvg,
                                    }}
                                />
                            ) : (
                                <Loader2
                                    className="size-6 animate-spin text-upel-blue"
                                    aria-hidden="true"
                                />
                            )}
                        </div>

                        {manualSetupKey ? (
                            <div className="flex w-full items-stretch overflow-hidden rounded-xl border border-border">
                                <input
                                    type="text"
                                    readOnly
                                    value={manualSetupKey}
                                    aria-label="Clave de configuración manual"
                                    className="h-10 w-full bg-upel-cloud/50 px-3 font-mono text-xs text-foreground outline-none dark:bg-muted/40"
                                />
                                <button
                                    type="button"
                                    onClick={() => void copyKey()}
                                    className="border-l border-border px-3 text-upel-navy transition-colors hover:bg-upel-cloud dark:text-foreground"
                                    aria-label="Copiar clave"
                                >
                                    {copied ? (
                                        <Check
                                            className="size-4"
                                            aria-hidden="true"
                                        />
                                    ) : (
                                        <Copy
                                            className="size-4"
                                            aria-hidden="true"
                                        />
                                    )}
                                </button>
                            </div>
                        ) : null}

                        {errors.length > 0 ? (
                            <p className="text-xs font-semibold text-red-600">
                                {errors.join(' ')}
                            </p>
                        ) : null}

                        {requiresConfirmation ? (
                            <Form
                                {...confirmTwoFactor.form()}
                                options={{ preserveScroll: true }}
                                onSuccess={() => {
                                    closeSetup();
                                    void fetchRecoveryCodes();
                                    setCodesVisible(true);
                                }}
                                resetOnError
                                className="flex w-full flex-col items-center gap-3"
                            >
                                {({
                                    errors: confirmErrors,
                                    processing,
                                }: {
                                    errors?: {
                                        confirmTwoFactorAuthentication?: {
                                            code?: string;
                                        };
                                    };
                                    processing: boolean;
                                }) => (
                                    <>
                                        <InputOTP
                                            id="security-otp"
                                            name="code"
                                            maxLength={OTP_MAX_LENGTH}
                                            pattern={REGEXP_ONLY_DIGITS}
                                            value={code}
                                            onChange={setCode}
                                            disabled={processing}
                                            autoFocus
                                        >
                                            <InputOTPGroup>
                                                {Array.from(
                                                    { length: OTP_MAX_LENGTH },
                                                    (_, index) => (
                                                        <InputOTPSlot
                                                            key={index}
                                                            index={index}
                                                        />
                                                    ),
                                                )}
                                            </InputOTPGroup>
                                        </InputOTP>
                                        <InputError
                                            message={
                                                confirmErrors
                                                    ?.confirmTwoFactorAuthentication
                                                    ?.code
                                            }
                                        />
                                        <Button
                                            type="submit"
                                            className="w-full"
                                            disabled={
                                                processing ||
                                                code.length < OTP_MAX_LENGTH
                                            }
                                        >
                                            Confirmar y activar
                                        </Button>
                                    </>
                                )}
                            </Form>
                        ) : (
                            <Button type="button" onClick={closeSetup}>
                                Cerrar
                            </Button>
                        )}
                    </div>
                </DialogContent>
            </Dialog>

            <section className={panelClass}>
                <div className="flex items-start gap-3">
                    <span className="flex size-10 shrink-0 items-center justify-center rounded-xl bg-upel-gold/15 text-[#8a6c0d] ring-1 ring-upel-gold/30 dark:text-upel-gold-light">
                        <Mail className="size-5" aria-hidden="true" />
                    </span>
                    <div>
                        <h2 className="font-display text-base font-bold text-upel-navy dark:text-foreground">
                            Restablecer contraseña
                        </h2>
                        <p className="mt-1 text-xs text-muted-foreground">
                            Enviaremos un enlace de restablecimiento a{' '}
                            <strong className="font-bold text-upel-navy dark:text-foreground">
                                {email}
                            </strong>
                            . Tu sesión actual permanecerá abierta.
                        </p>
                    </div>
                </div>

                <Form
                    {...StudentSecurityController.sendResetLink.form()}
                    options={{ preserveScroll: true }}
                    className="mt-5"
                >
                    {({ processing }) => (
                        <Button
                            type="submit"
                            variant="outline"
                            disabled={processing}
                        >
                            Enviar enlace de restablecimiento
                        </Button>
                    )}
                </Form>
            </section>
        </div>
    );
}
