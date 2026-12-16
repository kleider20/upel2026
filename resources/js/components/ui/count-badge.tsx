import { Badge } from 'primereact/badge';
import { cn } from '@/lib/utils';

/**
 * EN: Base circular style for PrimeReact v10 badges. Unstyled mode drops every
 * theme class, so the full class list travels with the component itself.
 * ES: Estilo circular base de las insignias de PrimeReact v10. El modo sin
 * estilos descarta las clases del tema, así que la lista completa de clases
 * viaja con el componente.
 */
export const badgeRootClassName =
    'p-badge p-badge-danger inline-flex min-h-5 min-w-[20px] items-center justify-center rounded-full bg-red-600 px-1.5 text-[11px] font-bold leading-none text-white shadow-sm';

/**
 * EN: Compact variant used on top of the notification bell.
 * ES: Variante compacta usada sobre la campana de notificaciones.
 */
export const compactBadgeRootClassName =
    'p-badge p-badge-danger inline-flex h-4 min-w-[16px] items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-bold leading-none text-white shadow-sm';

type CountBadgeProps = {
    count: number;
    className?: string;
    compact?: boolean;
};

/**
 * EN: Solid red counter shared by every portal so Badge always looks the same.
 * ES: Contador rojo sólido compartido por todos los portales para que la
 * insignia se vea siempre igual.
 */
export function CountBadge({ count, className, compact = false }: CountBadgeProps) {
    if (count <= 0) {
        return null;
    }

    return (
        <Badge
            value={count > 99 ? '99+' : String(count)}
            severity="danger"
            pt={{
                root: {
                    className: cn(
                        compact ? compactBadgeRootClassName : badgeRootClassName,
                        className,
                    ),
                },
            }}
        />
    );
}
