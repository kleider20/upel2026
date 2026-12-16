/**
 * EN: Spanish relative time for timeline entries. Anything under a minute
 * reads "Ahora mismo"; older events reuse Intl.RelativeTimeFormat.
 * ES: Tiempo relativo en español para la línea de tiempo. Lo más reciente que
 * un minuto muestra «Ahora mismo»; los eventos anteriores usan
 * Intl.RelativeTimeFormat.
 */
export function formatRelativeTime(isoDate: string | null | undefined, now = Date.now()): string | null {
    if (!isoDate) {
        return null;
    }

    const timestamp = new Date(isoDate).getTime();

    if (Number.isNaN(timestamp)) {
        return null;
    }

    const elapsedSeconds = Math.max(0, Math.floor((now - timestamp) / 1000));

    if (elapsedSeconds < 60) {
        return 'Ahora mismo';
    }

    const formatter = new Intl.RelativeTimeFormat('es', { numeric: 'always' });

    const units: { limit: number; divisor: number; unit: Intl.RelativeTimeFormatUnit }[] = [
        { limit: 60 * 60, divisor: 60, unit: 'minute' },
        { limit: 60 * 60 * 24, divisor: 60 * 60, unit: 'hour' },
        { limit: 60 * 60 * 24 * 7, divisor: 60 * 60 * 24, unit: 'day' },
        { limit: 60 * 60 * 24 * 30, divisor: 60 * 60 * 24 * 7, unit: 'week' },
        { limit: 60 * 60 * 24 * 365, divisor: 60 * 60 * 24 * 30, unit: 'month' },
        { limit: Number.POSITIVE_INFINITY, divisor: 60 * 60 * 24 * 365, unit: 'year' },
    ];

    const match = units.find((candidate) => elapsedSeconds < candidate.limit) ?? units[units.length - 1];

    return formatter.format(-Math.floor(elapsedSeconds / match.divisor), match.unit);
}
