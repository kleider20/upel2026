import { useEffect } from 'react';
import { usePage } from '@inertiajs/react';
import { toast } from 'sonner';
import type { Flash } from '@/types';

const PAGES_WITH_OWN_FLASH_UI = new Set(['admissions/status']);

/** Shows backend flash messages with the notification system. | Muestra los mensajes flash del backend con el sistema de notificaciones. */
export function FlashMessages() {
    const page = usePage<{ flash?: Flash }>();
    const { flash } = page.props;

    useEffect(() => {
        if (PAGES_WITH_OWN_FLASH_UI.has(page.component)) {
            return;
        }

        if (flash?.success) {
            toast.success(flash.success);
        }

        if (flash?.error) {
            toast.error(flash.error);
        }
    }, [flash?.error, flash?.success, page.component]);

    return null;
}
