import { useEffect, useState } from 'react';
import { router, usePage } from '@inertiajs/react';
import { Check, ClipboardCopy, KeyRound, RefreshCw } from 'lucide-react';

type Flash = {
    initial_password_token?: string;
    initial_password_email?: string;
    initial_password_subject?: string;
    initial_password_reveal_url?: string;
    initial_password_regenerate_url?: string;
};

type RevealResponse = {
    email: string;
    password: string;
};

/** Shows the temporary password only once, whether for first access or a rescue. The token is consumed on the server on first read; reloading the page does not show it again. | Muestra la contraseña temporal una sola vez, sea de primer acceso o de un rescate. El token se consume en el servidor en la primera lectura; recargar la página no vuelve a mostrarla. */
export function InitialPasswordModal() {
    const { flash } = usePage<{ flash: Flash }>().props;
    const token = flash.initial_password_token;
    const email = flash.initial_password_email;
    const subject = flash.initial_password_subject;
    const revealUrl = flash.initial_password_reveal_url;
    const regenerateUrl = flash.initial_password_regenerate_url;

    const [revealed, setRevealed] = useState<RevealResponse | null>(null);
    const [error, setError] = useState<string | null>(null);
    const [copied, setCopied] = useState(false);
    const [confirmed, setConfirmed] = useState(false);
    const [dismissedToken, setDismissedToken] = useState<string | null>(null);

    useEffect(() => {
        if (!token || !revealUrl || token === dismissedToken) {
            return;
        }

        setError(null);
        setRevealed(null);
        setCopied(false);
        setConfirmed(false);

        fetch(`${revealUrl}?token=${encodeURIComponent(token)}`, {
            headers: { Accept: 'application/json' },
        })
            .then(async (response) => {
                if (!response.ok) {
                    throw new Error(
                        'La contraseña ya fue consultada o expiró. Puedes generar una nueva.',
                    );
                }

                return (await response.json()) as RevealResponse;
            })
            .then((data) => setRevealed(data))
            .catch((reason: unknown) => {
                setError(
                    reason instanceof Error
                        ? reason.message
                        : 'No se pudo consultar la contraseña.',
                );
            });
    }, [token, revealUrl, dismissedToken]);

    if (!token || !revealUrl || token === dismissedToken) {
        return null;
    }

    const copy = async () => {
        if (revealed === null) {
            return;
        }

        try {
            await navigator.clipboard.writeText(revealed.password);
            setCopied(true);
        } catch {
            setError('No se pudo copiar. Selecciona el texto manualmente.');
        }
    };

    return (
        <div
            className="fixed inset-0 z-[100] flex items-center justify-center bg-upel-navy/70 p-4 backdrop-blur-sm"
            role="dialog"
            aria-modal="true"
            aria-label="Contraseña temporal"
        >
            <div className="w-full max-w-lg rounded-[24px] border border-border bg-white p-6 shadow-2xl dark:bg-card">
                <div className="flex items-center gap-3">
                    <span className="flex h-11 w-11 items-center justify-center rounded-xl bg-upel-gold/15 text-upel-navy">
                        <KeyRound className="h-5 w-5" />
                    </span>
                    <div>
                        <h2 className="font-display text-lg font-bold text-upel-navy dark:text-foreground">
                            Contraseña temporal
                        </h2>
                        <p className="text-xs text-muted-foreground">
                            Se muestra una sola vez. Cópiala y entrégasela a{' '}
                            {subject ?? 'la persona'}.
                        </p>
                    </div>
                </div>

                {error !== null ? (
                    <p className="mt-5 rounded-xl bg-red-50 px-4 py-3 text-xs font-semibold text-red-700 dark:bg-red-500/10 dark:text-red-300">
                        {error}
                    </p>
                ) : revealed === null ? (
                    <p className="mt-5 text-xs text-muted-foreground">
                        Consultando la contraseña…
                    </p>
                ) : (
                    <div className="mt-5 space-y-3">
                        <p className="text-[0.68rem] font-bold text-muted-foreground uppercase">
                            Correo de acceso
                        </p>
                        <p className="text-sm font-semibold text-upel-navy dark:text-foreground">
                            {email ?? revealed.email}
                        </p>
                        <p className="text-[0.68rem] font-bold text-muted-foreground uppercase">
                            Contraseña temporal
                        </p>
                        <div className="flex gap-2">
                            <input
                                readOnly
                                value={revealed.password}
                                onFocus={(event) => event.target.select()}
                                className="h-11 flex-1 rounded-xl border border-border bg-upel-cloud/60 px-3 font-mono text-sm font-bold text-upel-navy dark:bg-muted dark:text-foreground"
                            />
                            <button
                                type="button"
                                onClick={copy}
                                className="inline-flex items-center gap-2 rounded-xl bg-upel-navy px-3 text-xs font-bold text-white hover:bg-upel-navy/90"
                            >
                                {copied ? (
                                    <Check className="h-4 w-4" />
                                ) : (
                                    <ClipboardCopy className="h-4 w-4" />
                                )}
                                {copied ? 'Copiada' : 'Copiar'}
                            </button>
                        </div>
                        <label className="flex cursor-pointer items-center gap-2 text-xs font-semibold text-muted-foreground">
                            <input
                                type="checkbox"
                                checked={confirmed}
                                onChange={(event) => setConfirmed(event.target.checked)}
                                className="h-4 w-4 rounded border-border accent-upel-navy"
                            />
                            Ya la copié y la guardé
                        </label>
                    </div>
                )}

                <div className="mt-6 flex flex-wrap justify-end gap-2">
                    <button
                        type="button"
                        onClick={() => {
                            if (regenerateUrl) {
                                router.post(regenerateUrl, {}, { preserveScroll: true });
                            }
                        }}
                        className="inline-flex items-center gap-2 rounded-xl border border-border px-4 py-2.5 text-xs font-bold text-upel-navy hover:bg-upel-cloud dark:text-foreground dark:hover:bg-muted"
                    >
                        <RefreshCw className="h-3.5 w-3.5" />
                        Generar otra
                    </button>
                    <button
                        type="button"
                        disabled={!confirmed}
                        onClick={() => {
                            setDismissedToken(token ?? null);
                            setRevealed(null);
                        }}
                        className="rounded-xl bg-upel-navy px-4 py-2.5 text-xs font-bold text-white disabled:opacity-40"
                    >
                        Cerrar
                    </button>
                </div>
            </div>
        </div>
    );
}
