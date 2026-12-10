import { AlertTriangle, CheckCircle2, Loader2, Trash2 } from 'lucide-react';
import type { ReactNode } from 'react';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
} from '@/components/ui/dialog';
import { cn } from '@/lib/utils';

export type ConfirmDialogVariant = 'default' | 'primary' | 'destructive';

type ConfirmDialogProps = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: string;
    description: ReactNode;
    confirmLabel: string;
    cancelLabel?: string;
    variant?: ConfirmDialogVariant;
    processing?: boolean;
    onConfirm: () => void;
};

/**
 * Institutional confirmation modal replacing native browser confirmation.
 * Modal institucional de confirmación que reemplaza la confirmación nativa del navegador.
 */
export function ConfirmDialog({
    open,
    onOpenChange,
    title,
    description,
    confirmLabel,
    cancelLabel = 'Cancelar',
    variant = 'default',
    processing = false,
    onConfirm,
}: ConfirmDialogProps) {
    const isDestructive = variant === 'destructive';

    return (
        <Dialog open={open} onOpenChange={(next) => { if (!processing) onOpenChange(next); }}>
            <DialogContent className="sm:max-w-md">
                <div className="flex items-start gap-4">
                    <span
                        className={cn(
                            'mt-0.5 inline-flex size-11 shrink-0 items-center justify-center rounded-2xl ring-1',
                            isDestructive
                                ? 'bg-red-100 text-red-600 ring-red-200'
                                : 'bg-emerald-100 text-emerald-700 ring-emerald-200',
                        )}
                    >
                        {isDestructive ? (
                            <AlertTriangle className="size-5" aria-hidden="true" />
                        ) : (
                            <CheckCircle2 className="size-5" aria-hidden="true" />
                        )}
                    </span>
                    <div className="space-y-2">
                        <DialogTitle className="text-base font-extrabold text-upel-navy">
                            {title}
                        </DialogTitle>
                        <DialogDescription className="text-sm leading-relaxed text-slate-600">
                            {description}
                        </DialogDescription>
                    </div>
                </div>
                <DialogFooter className="mt-2 gap-2 sm:gap-2">
                    <button
                        type="button"
                        onClick={() => onOpenChange(false)}
                        disabled={processing}
                        className="inline-flex items-center justify-center rounded-xl border border-upel-navy/15 px-4 py-2.5 text-sm font-bold text-upel-navy transition-colors hover:bg-slate-50 disabled:opacity-60"
                    >
                        {cancelLabel}
                    </button>
                    <button
                        type="button"
                        onClick={onConfirm}
                        disabled={processing}
                        className={cn(
                            'inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-bold text-white transition-colors disabled:opacity-70',
                            isDestructive
                                ? 'bg-red-600 hover:bg-red-700'
                                : 'bg-emerald-600 hover:bg-emerald-700',
                        )}
                    >
                        {processing ? (
                            <Loader2 className="size-4 animate-spin" aria-hidden="true" />
                        ) : isDestructive ? (
                            <Trash2 className="size-4" aria-hidden="true" />
                        ) : (
                            <CheckCircle2 className="size-4" aria-hidden="true" />
                        )}
                        {confirmLabel}
                    </button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
