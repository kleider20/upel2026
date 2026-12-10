import { AlertCircle, CheckCircle2, X } from 'lucide-react';
import { useEffect, useState } from 'react';
import { cn } from '@/lib/utils';

export type ToastBannerTone = 'success' | 'error';

type ToastBannerProps = {
    message: string | null;
    tone?: ToastBannerTone;
    durationMs?: number;
    onClose?: () => void;
};

/**
 * Lightweight floating toast banner (no external deps).
 * Banner flotante ligero tipo toast (sin dependencias externas).
 */
export function ToastBanner({
    message,
    tone = 'success',
    durationMs = 4000,
    onClose,
}: ToastBannerProps) {
    const [open, setOpen] = useState(Boolean(message));

    useEffect(() => {
        setOpen(Boolean(message));
    }, [message]);

    useEffect(() => {
        if (!open || !message) {
            return;
        }

        const timer = window.setTimeout(() => {
            setOpen(false);
            onClose?.();
        }, durationMs);

        return () => window.clearTimeout(timer);
    }, [open, message, durationMs, onClose]);

    if (!open || !message) {
        return null;
    }

    const isSuccess = tone === 'success';
    const Icon = isSuccess ? CheckCircle2 : AlertCircle;

    return (
        <div className="pointer-events-none fixed top-4 right-4 z-50 flex w-[calc(100vw-2rem)] max-w-md flex-col gap-2">
            <div
                role={isSuccess ? 'status' : 'alert'}
                aria-live={isSuccess ? 'polite' : 'assertive'}
                className={cn(
                    'pointer-events-auto overflow-hidden rounded-2xl border bg-white shadow-[0_20px_45px_-20px_rgba(10,37,64,0.45)] animate-in fade-in slide-in-from-top-2 duration-200',
                    isSuccess ? 'border-emerald-200' : 'border-red-200',
                )}
            >
                <div className="flex items-start gap-3 p-4">
                    <span
                        className={cn(
                            'mt-0.5 inline-flex size-8 shrink-0 items-center justify-center rounded-full',
                            isSuccess ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700',
                        )}
                    >
                        <Icon className="size-4" aria-hidden="true" />
                    </span>
                    <p className={cn('min-w-0 flex-1 break-words pt-1 text-sm font-semibold [overflow-wrap:anywhere]', isSuccess ? 'text-emerald-950' : 'text-red-950')}>
                        {message}
                    </p>
                    <button
                        type="button"
                        onClick={() => {
                            setOpen(false);
                            onClose?.();
                        }}
                        className="rounded-md p-1 text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-800"
                        aria-label="Cerrar notificación"
                    >
                        <X className="size-4" />
                    </button>
                </div>
                <div className={cn('h-1 w-full', isSuccess ? 'bg-emerald-500/20' : 'bg-red-500/20')}>
                    <div className={cn('h-full', isSuccess ? 'bg-emerald-500' : 'bg-red-500')} />
                </div>
            </div>
        </div>
    );
}
