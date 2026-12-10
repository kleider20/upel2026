import { useEffect, useRef, useState } from 'react';
import { usePage } from '@inertiajs/react';
import { ToastBanner, type ToastBannerTone } from '@/components/ui/toast-banner';
import type { Flash } from '@/types';

type FlashWithStatus = Flash & { status?: string | null; nonce?: string | null };

/**
 * Global flash toast renderer using the unified ToastBanner.
 * Renderizador global de toasts flash usando el ToastBanner unificado.
 */
export function FlashMessages() {
    const { flash } = usePage<{ flash?: FlashWithStatus }>().props;
    const [toast, setToast] = useState<{ key: string; message: string; tone: ToastBannerTone } | null>(null);
    const lastKeyRef = useRef<string>('');

    useEffect(() => {
        const success = flash?.success ?? flash?.status ?? null;
        const error = flash?.error ?? null;
        const message = success ?? error;
        const tone: ToastBannerTone = success ? 'success' : 'error';
        const nonce = flash?.nonce ?? '';
        const key = message ? `${nonce}:${tone}:${message}` : '';

        if (!message) {
            lastKeyRef.current = '';
            return;
        }

        // EN: Same nonce means same response; avoid duplicates across renders.
        // ES: El mismo nonce indica la misma respuesta; evita duplicados en renders.
        if (key === lastKeyRef.current) {
            return;
        }

        lastKeyRef.current = key;
        setToast({ key, message, tone });
    }, [flash?.error, flash?.nonce, flash?.status, flash?.success]);

    return (
        <ToastBanner
            key={toast?.key ?? 'no-toast'}
            message={toast?.message ?? null}
            tone={toast?.tone}
            onClose={() => setToast(null)}
        />
    );
}
