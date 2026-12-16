import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

declare global {
    interface Window {
        Echo?: Echo<'reverb'>;
        Pusher?: typeof Pusher;
    }
}

/**
 * EN: Boot Laravel Echo only when Reverb credentials are present. When the
 * Reverb server is not running locally, the connection fails gracefully and the
 * realtime hook falls back to polling.
 * ES: Inicializa Laravel Echo solo cuando existen credenciales de Reverb.
 * Cuando el servidor Reverb no está levantado en local, la conexión falla con
 * gracia y el hook de tiempo real usa el sondeo como respaldo.
 */
export function bootEcho(): void {
    const key = import.meta.env.VITE_REVERB_APP_KEY;

    if (typeof window === 'undefined' || !key) {
        return;
    }

    window.Pusher = Pusher;

    window.Echo = new Echo({
        broadcaster: 'reverb',
        key,
        wsHost: import.meta.env.VITE_REVERB_HOST ?? window.location.hostname,
        wsPort: Number(import.meta.env.VITE_REVERB_PORT ?? 80),
        wssPort: Number(import.meta.env.VITE_REVERB_PORT ?? 443),
        forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'https') === 'https',
        enabledTransports: ['ws', 'wss'],
    });
}
