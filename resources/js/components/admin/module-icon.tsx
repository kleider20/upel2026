import type { LucideIcon } from 'lucide-react';
import {
    Award,
    BookOpen,
    CalendarDays,
    ClipboardList,
    Database,
    FolderOpen,
    Settings,
    GraduationCap,
    Images,
    Inbox,
    Layers,
    Newspaper,
    LayoutGrid,
    Library,
    PlusCircle,
    ShieldAlert,
    ShieldCheck,
    UserCog,
    Users,
    Wallet,
} from 'lucide-react';

const icons: Record<string, LucideIcon> = {
    users: Users,
    'graduation-cap': GraduationCap,
    library: Library,
    'book-open': BookOpen,
    'calendar-days': CalendarDays,
    'plus-circle': PlusCircle,
    'clipboard-list': ClipboardList,
    wallet: Wallet,
    award: Award,
    'user-cog': UserCog,
    'shield-check': ShieldCheck,
    'shield-alert': ShieldAlert,
    dashboard: LayoutGrid,
    inbox: Inbox,
    layers: Layers,
    images: Images,
    newspaper: Newspaper,
    database: Database,
    'folder-open': FolderOpen,
    settings: Settings,
};

/**
 * Resuelve el icono de un módulo administrativo a partir de su clave.
 */
export function ModuleIcon({
    name,
    className,
}: {
    name?: string | null;
    className?: string;
}) {
    const Icon = icons[name ?? 'dashboard'] ?? LayoutGrid;

    return <Icon className={className} aria-hidden="true" />;
}
