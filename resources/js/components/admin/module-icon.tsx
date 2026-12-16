import type { LucideIcon } from 'lucide-react';
import {
    Award,
    BookOpen,
    Building2,
    CalendarDays,
    ClipboardList,
    Database,
    FolderArchive,
    FolderOpen,
    HardDrive,
    Settings,
    GraduationCap,
    Images,
    Inbox,
    Layers,
    Newspaper,
    LayoutGrid,
    Library,
    Mail,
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
    'building-2': Building2,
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
    'hard-drive': HardDrive,
    'folder-archive': FolderArchive,
    'folder-open': FolderOpen,
    mail: Mail,
    settings: Settings,
};

/** Resolves the icon of an administrative module from its key. | Resuelve el icono de un módulo administrativo a partir de su clave. */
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
