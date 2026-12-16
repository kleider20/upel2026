import { Moon, Sun } from 'lucide-react';
import { useAppearance } from '@/hooks/use-appearance';
import { cn } from '@/lib/utils';

type ThemeToggleProps = {
    className?: string;
};

/**
 * EN: Quick switch between light and dark mode for every dashboard header. It
 * reuses `useAppearance`, so the `.dark` class, localStorage and the appearance
 * cookie stay in sync with the rest of the application.
 * ES: Cambio rápido entre modo claro y oscuro para todas las cabeceras de los
 * dashboards. Reutiliza `useAppearance`, así la clase `.dark`, el localStorage
 * y la cookie de apariencia siguen sincronizados con el resto de la aplicación.
 */
export function ThemeToggle({ className }: ThemeToggleProps) {
    const { resolvedAppearance, updateAppearance } = useAppearance();
    const isDark = resolvedAppearance === 'dark';
    const label = isDark ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro';

    return (
        <button
            type="button"
            onClick={() => updateAppearance(isDark ? 'light' : 'dark')}
            aria-label={label}
            title={label}
            aria-pressed={isDark}
            className={cn(
                'flex h-10 w-10 items-center justify-center rounded-xl border border-border bg-white text-upel-navy transition-colors hover:bg-upel-cloud dark:bg-card dark:text-foreground dark:hover:bg-muted',
                className,
            )}
        >
            {isDark ? (
                <Sun className="h-5 w-5" aria-hidden="true" />
            ) : (
                <Moon className="h-5 w-5" aria-hidden="true" />
            )}
        </button>
    );
}
