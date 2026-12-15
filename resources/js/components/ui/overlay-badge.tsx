import type { PropsWithChildren } from 'react';

/**
 * EN: Minimal overlay container for PrimeReact v10 Badge positioning.
 * ES: Contenedor mínimo para posicionar un Badge de PrimeReact v10 sobre su hijo.
 */
export function OverlayBadge({ children }: PropsWithChildren) {
    return <span className="p-overlay-badge">{children}</span>;
}
