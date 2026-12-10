import { useEffect, useRef, useState } from 'react';
import { usePage } from '@inertiajs/react';
import { ToastBanner, type ToastBannerTone } from '@/components/ui/toast-banner';
import type { Flash } from '@/types';

type FlashWithStatus = Flash & { status?: string | null };

/**
 * Global flash toast renderer using the unified ToastBanner.
 * Renderizador global de toasts flash usando el ToastBanner unificado.
 */
export function FlashMessages() {
    const { flash } = usePage<{ flash?: FlashWithStatus }>().props;
    const [toast, setToast] = useState<{ message: string; tone: ToastBannerTone } | null>(null);
    const lastKeyRef = useRef<string>('');

    useEffect(() => {
        const success = flash?.success ?? flash?.status ?? null;
        const error = flash?.error ?? null;
        const message = success ?? error;
        const tone: ToastBannerTone = success ? 'success' : 'error';
        const key = message ? `${tone}:${message}` : '';

        if (!message) {
            lastKeyRef.current = '';
            return;
        }

        // Avoid repeating the same toast across Inertia navigations/renders.
        // Evita repetir el mismo toast en navegaciones/renders de Inertia.
        if (key === lastKeyRef.current) {
            return;
        }

        lastKeyRef.current = key;
        setToast({ message, tone });
    }, [flash?.error, flash?.status, flash?.success]);

    return (
        <ToastBanner
            message={toast?.message ?? null}
            tone={toast?.tone}
            onClose={() => setToast(null)}
        />
    );
}
