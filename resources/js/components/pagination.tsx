import { Link } from '@inertiajs/react';
import { cn } from '@/lib/utils';

export type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

/**
 * Traduce las etiquetas del paginador de Laravel al español.
 */
function labelText(label: string): string {
    return label
        .replace('&laquo;', '«')
        .replace('&raquo;', '»')
        .replace('Previous', 'Anterior')
        .replace('Next', 'Siguiente');
}

/**
 * Paginación reutilizable para listados del portal y de la web pública.
 */
export function Pagination({
    links,
    ariaLabel,
    className,
}: {
    links: PaginationLink[];
    ariaLabel: string;
    className?: string;
}) {
    if (links.length <= 3) {
        return null;
    }

    return (
        <nav
            aria-label={ariaLabel}
            className={cn(
                'flex flex-wrap items-center justify-center gap-1.5',
                className,
            )}
        >
            {links.map((link, index) =>
                link.url === null ? (
                    <span
                        key={`${link.label}-${index}`}
                        className="inline-flex h-8 min-w-8 items-center justify-center rounded-lg px-2 text-[0.68rem] font-bold text-muted-foreground/40"
                    >
                        {labelText(link.label)}
                    </span>
                ) : (
                    <Link
                        key={`${link.label}-${index}`}
                        href={link.url}
                        preserveScroll
                        className={cn(
                            'inline-flex h-8 min-w-8 items-center justify-center rounded-lg px-2 text-[0.68rem] font-bold transition-colors',
                            link.active
                                ? 'bg-upel-navy text-white'
                                : 'border border-border text-upel-navy hover:bg-upel-cloud dark:text-foreground dark:hover:bg-muted',
                        )}
                    >
                        {labelText(link.label)}
                    </Link>
                ),
            )}
        </nav>
    );
}
