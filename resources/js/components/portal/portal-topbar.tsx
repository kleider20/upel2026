import { Link, usePage } from '@inertiajs/react';
import { Menu } from 'lucide-react';
import { ThemeToggle } from '@/components/theme-toggle';
import { useInitials } from '@/hooks/use-initials';
import type { Auth } from '@/types';

type PortalTopbarProps = {
    /** EN: Small uppercase portal label. | ES: Etiqueta pequeña del portal en mayúsculas. */
    portalLabel: string;
    title: string;
    onOpenMobile: () => void;
    /**
     * EN: Extra controls rendered between the theme toggle and the user block
     * (notification bells, review requests, etc.).
     * ES: Controles extra entre el conmutador de tema y el bloque de usuario
     * (campanas de notificaciones, solicitudes de revisión, etc.).
     */
    children?: React.ReactNode;
    /**
     * EN: Line under the user name; defaults to the shared portal role label.
     * ES: Línea bajo el nombre del usuario; por defecto usa la etiqueta
     * compartida del rol del portal.
     */
    subtitle?: React.ReactNode;
    photoUrl?: string | null;
    /**
     * EN: When set, the user block becomes a linkable pill (student portal).
     * ES: Cuando se define, el bloque de usuario se convierte en una píldora
     * con enlace (portal estudiantil).
     */
    avatarHref?: string;
};

/**
 * EN: Shared sticky header of every portal: mobile menu button, title, theme
 * toggle, optional extra controls and the user block. Each layout only decides
 * the label, the title and the extras; the markup stays in one place.
 * ES: Encabezado fijo compartido por todos los portales: botón de menú móvil,
 * título, conmutador de tema, controles extra opcionales y bloque de usuario.
 * Cada layout solo decide etiqueta, título y extras; el marcado vive en un
 * único lugar.
 */
export function PortalTopbar({
    portalLabel,
    title,
    onOpenMobile,
    children,
    subtitle,
    photoUrl,
    avatarHref,
}: PortalTopbarProps) {
    const { auth } = usePage<{ auth: Auth }>().props;
    const getInitials = useInitials();
    const user = auth.user;
    const name = user?.name ?? 'UPEL';
    const roleLine =
        subtitle ?? (
            <p className="text-[0.65rem] font-semibold text-muted-foreground">
                {user?.portal_role_label}
            </p>
        );

    const avatar = photoUrl ? (
        <img
            src={photoUrl}
            alt={`Fotografía de ${name}`}
            className="h-10 w-10 rounded-xl object-cover shadow-sm ring-1 ring-border"
        />
    ) : (
        <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-upel-navy text-xs font-extrabold text-upel-gold shadow-sm">
            {getInitials(name)}
        </span>
    );

    return (
        <header className="sticky top-0 z-30 flex h-[74px] items-center justify-between gap-4 border-b border-border/80 bg-white/90 px-4 backdrop-blur-xl sm:px-6 lg:px-8 dark:bg-card/90 print:hidden">
            <div className="flex items-center gap-3">
                <button
                    type="button"
                    onClick={onOpenMobile}
                    className="flex h-10 w-10 items-center justify-center rounded-xl border border-border text-upel-navy hover:bg-upel-cloud lg:hidden dark:text-foreground dark:hover:bg-muted"
                    aria-label="Abrir menú"
                >
                    <Menu className="h-5 w-5" />
                </button>
                <div>
                    <span className="text-[0.62rem] font-bold tracking-[0.14em] text-upel-blue uppercase">
                        {portalLabel}
                    </span>
                    <h2 className="font-display text-lg font-bold text-upel-navy sm:text-xl dark:text-foreground">
                        {title}
                    </h2>
                </div>
            </div>

            <div className="flex items-center gap-3">
                <ThemeToggle />
                {children}

                {avatarHref ? (
                    <Link
                        href={avatarHref}
                        className="group flex items-center gap-2.5 rounded-2xl border border-border bg-upel-cloud/50 p-1.5 pr-3 transition-colors hover:bg-upel-cloud dark:bg-muted/50 dark:hover:bg-muted"
                    >
                        {avatar}
                        <div className="hidden text-left sm:block">
                            <p className="text-xs font-bold text-upel-navy dark:text-foreground">
                                {name}
                            </p>
                            {roleLine}
                        </div>
                    </Link>
                ) : (
                    <>
                        <div className="hidden text-right sm:block">
                            <p className="text-sm font-bold text-upel-navy dark:text-foreground">
                                {name}
                            </p>
                            {roleLine}
                        </div>
                        {avatar}
                    </>
                )}
            </div>
        </header>
    );
}
