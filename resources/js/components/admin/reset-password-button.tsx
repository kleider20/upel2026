import { useState } from 'react';
import { router } from '@inertiajs/react';
import { KeyRound } from 'lucide-react';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { cn } from '@/lib/utils';

type Props = {
    url: string;
    name: string;
    className?: string;
    iconOnly?: boolean;
};

/** Asks for in-app confirmation before generating a temporary password. | Pide confirmación dentro de la aplicación antes de generar una contraseña temporal. */
export function ResetPasswordButton({ url, name, className, iconOnly = false }: Props) {
    const [open, setOpen] = useState(false);

    const reset = () => {
        setOpen(false);
        router.post(url, {}, { preserveScroll: true });
    };

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <button
                    type="button"
                    title={`Restablecer contraseña de ${name}`}
                    aria-label={`Restablecer contraseña de ${name}`}
                    className={cn(
                        'inline-flex items-center gap-2 rounded-xl border border-border px-3 py-2 text-xs font-bold text-upel-navy transition-colors hover:bg-upel-cloud dark:text-foreground dark:hover:bg-muted',
                        className,
                    )}
                >
                    <KeyRound className="size-3.5" />
                    {!iconOnly && 'Restablecer contraseña'}
                </button>
            </DialogTrigger>
            <DialogContent>
                <DialogTitle>Restablecer contraseña</DialogTitle>
                <DialogDescription>
                    ¿Restablecer la contraseña de {name}? Se enviará una contraseña
                    temporal por correo y la persona deberá cambiarla al ingresar.
                </DialogDescription>
                <DialogFooter className="gap-2">
                    <DialogClose asChild>
                        <button
                            type="button"
                            className="rounded-xl border border-border px-4 py-2.5 text-xs font-bold text-upel-navy hover:bg-upel-cloud dark:text-foreground dark:hover:bg-muted"
                        >
                            Cancelar
                        </button>
                    </DialogClose>
                    <button
                        type="button"
                        onClick={reset}
                        className="rounded-xl bg-upel-navy px-4 py-2.5 text-xs font-bold text-white hover:bg-upel-navy/90"
                    >
                        Restablecer
                    </button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
