import type { PrimeReactPTOptions } from 'primereact/api';
import { badgeRootClassName } from '@/components/ui/count-badge';

/**
 * EN: Shared UPEL PrimeReact PassThrough theme (unstyled mode + Tailwind v4).
 * ES: Tema PassThrough compartido de PrimeReact para UPEL (modo unstyled + Tailwind v4).
 *
 * EN: Centralizes institutional colors (UPEL blue #0B2C5F, gold #F59E0B) and
 * consistent component sizing so admin screens look the same in light/dark mode.
 * ES: Centraliza colores institucionales (azul UPEL #0B2C5F, dorado #F59E0B) y
 * tamaños consistentes para que las pantallas admin se vean iguales en claro/oscuro.
 */
export const upelPrimeTheme: PrimeReactPTOptions = {
    badge: {
        root: (options: any) => {
            const severity = options?.props?.severity ?? 'danger';
            const tones: Record<string, string> = {
                danger: 'bg-red-600 text-white',
                success: 'bg-emerald-600 text-white',
                warning: 'bg-amber-500 text-white',
                info: 'bg-upel-blue text-white',
                secondary: 'bg-muted text-foreground ring-1 ring-inset ring-border',
            };

            return {
                className: [
                    badgeRootClassName,
                    tones[severity] ?? tones.danger,
                ].join(' '),
            };
        },
    },
    button: {
        root: (options: any) => {
            const props = options?.props ?? {};
            const severity = props.severity ?? 'primary';
            const isText = Boolean(props.text);
            const isOutlined = Boolean(props.outlined);

            const base =
                'inline-flex h-10 items-center justify-center gap-2 rounded-xl px-4 text-sm font-medium transition-colors duration-150 select-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-upel-blue/35 focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50';

            const variants: Record<string, string> = {
                primary: 'bg-[#0B2C5F] text-white shadow-sm hover:bg-[#09224B]',
                secondary:
                    'border border-border bg-card text-foreground shadow-sm hover:bg-muted',
                danger: 'bg-red-600 text-white shadow-sm hover:bg-red-700',
                success: 'bg-emerald-600 text-white shadow-sm hover:bg-emerald-700',
                warning: 'bg-amber-500 text-white shadow-sm hover:bg-amber-600',
                info: 'bg-upel-blue text-white shadow-sm hover:bg-upel-blue-dark',
                help: 'bg-violet-600 text-white shadow-sm hover:bg-violet-700',
            };

            const variant = isText
                ? 'bg-transparent text-foreground shadow-none hover:bg-muted'
                : isOutlined
                  ? 'border border-border bg-transparent text-foreground shadow-none hover:bg-muted'
                  : (variants[severity] ?? variants.primary);

            return {
                className: [base, variant].join(' '),
            };
        },
        label: {
            className: 'font-medium',
        },
        icon: {
            className: 'size-4',
        },
    },
    inputtext: {
        root: {
            className:
                'flex h-10 w-full rounded-xl border border-border bg-card px-3 py-2 text-sm text-foreground shadow-sm transition-colors placeholder:text-muted-foreground focus-visible:border-upel-blue focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-upel-blue/25 disabled:cursor-not-allowed disabled:opacity-50 dark:bg-background',
        },
    },
    dropdown: {
        root: (options: any) => {
            // EN: Keep rows-per-page paginator dropdown compact (no full width). / ES: Mantiene compacto el selector de filas por página del paginador (sin ancho completo).
            const optionValues = Array.isArray(options?.props?.options) ? options.props.options : [];
            const isRowsPerPageDropdown = optionValues.length > 0 && optionValues.length <= 8 && optionValues.every((option: any) => {
                const value = typeof option === 'object' && option !== null ? option.value : option;
                return typeof value === 'number' && value > 0 && value <= 500;
            });

            return {
                className: [
                    'inline-flex items-center rounded-xl border border-border bg-card text-sm text-foreground shadow-sm transition-colors focus-within:border-upel-blue focus-within:ring-2 focus-within:ring-upel-blue/25 dark:bg-background',
                    isRowsPerPageDropdown ? 'h-8 w-auto min-w-[4.5rem]' : 'h-10 w-full',
                ].join(' '),
            };
        },
        input: {
            className:
                'h-full w-full bg-transparent px-3 py-2 text-sm text-foreground placeholder:text-muted-foreground outline-none',
        },
        trigger: {
            className:
                'flex w-10 shrink-0 items-center justify-center rounded-r-xl text-muted-foreground',
        },
        panel: {
            className:
                'mt-1 overflow-hidden rounded-xl border border-border bg-card text-foreground shadow-lg',
        },
        wrapper: {
            className: 'max-h-64 overflow-auto',
        },
        list: {
            className: 'p-1',
        },
        item: (options: any) => ({
            className: [
                'cursor-pointer rounded-lg px-3 py-2 text-sm transition-colors',
                options?.context?.selected
                    ? 'bg-upel-blue/10 font-semibold text-upel-blue dark:text-upel-gold-300'
                    : 'text-foreground hover:bg-muted',
                options?.context?.focused && !options?.context?.selected ? 'bg-muted' : '',
            ].join(' '),
        }),
        itemGroup: {
            className:
                'px-3 py-2 text-[11px] font-bold tracking-wider text-muted-foreground uppercase',
        },
        filterContainer: {
            className: 'border-b border-border p-2',
        },
        filterInput: {
            className:
                'h-9 w-full rounded-lg border border-border bg-background px-3 text-sm outline-none focus:border-upel-blue focus:ring-2 focus:ring-upel-blue/20',
        },
        emptyMessage: {
            className: 'px-3 py-2 text-sm text-muted-foreground',
        },
    },
    datatable: {
        root: {
            className:
                'overflow-hidden rounded-2xl border border-border bg-card text-sm text-foreground shadow-sm',
        },
        wrapper: {
            className: 'w-full overflow-x-auto',
        },
        table: {
            className: 'w-full border-collapse text-left',
        },
        thead: {
            className: 'bg-muted/40',
        },
        headerRow: {
            className: 'border-b border-border',
        },
        tbody: {
            className: 'divide-y divide-border bg-card',
        },
        bodyRow: (options: any) => ({
            className: [
                'transition-colors hover:bg-muted/50',
                options?.context?.selected ? 'bg-upel-blue/5' : '',
            ].join(' '),
        }),
        footer: {
            className:
                'border-t border-border bg-muted/20 px-5 py-3 text-sm text-muted-foreground',
        },
    },
    column: {
        // EN: Compact uppercase headers matching the admin table standard. / ES: Encabezados compactos en mayúsculas que siguen el estándar admin.
        headerCell: (options: any) => ({
            className: [
                'px-3 py-3 text-[11px] font-bold tracking-wider whitespace-nowrap text-muted-foreground uppercase',
                options?.context?.sortable ? 'cursor-pointer select-none transition-colors hover:bg-muted/70 hover:text-foreground' : '',
                options?.context?.sorted ? 'bg-muted/60 text-foreground' : '',
            ].join(' '),
        }),
        headerContent: { className: 'inline-flex items-center gap-2' },
        headerTitle: { className: 'inline-flex items-center' },
        sortIcon: { className: 'size-3.5 text-muted-foreground' },
        sortBadge: { className: 'hidden' },
        bodyCell: {
            className: 'px-3 py-3 align-middle text-sm text-foreground',
        },
    },
    paginator: {
        root: {
            className:
                'flex flex-wrap items-center justify-center gap-1.5 border-t border-border bg-card px-4 py-3 text-sm text-muted-foreground',
        },
        pages: { className: 'inline-flex items-center gap-1' },
        firstPageButton: (options: any) => ({
            className: [
                'inline-flex h-8 w-8 items-center justify-center rounded-lg text-muted-foreground transition hover:bg-muted hover:text-foreground disabled:pointer-events-none disabled:opacity-40',
                options?.context?.disabled ? '' : 'border border-border',
            ].join(' '),
        }),
        prevPageButton: (options: any) => ({
            className: [
                'inline-flex h-8 w-8 items-center justify-center rounded-lg text-muted-foreground transition hover:bg-muted hover:text-foreground disabled:pointer-events-none disabled:opacity-40',
                options?.context?.disabled ? '' : 'border border-border',
            ].join(' '),
        }),
        nextPageButton: (options: any) => ({
            className: [
                'inline-flex h-8 w-8 items-center justify-center rounded-lg text-muted-foreground transition hover:bg-muted hover:text-foreground disabled:pointer-events-none disabled:opacity-40',
                options?.context?.disabled ? '' : 'border border-border',
            ].join(' '),
        }),
        lastPageButton: (options: any) => ({
            className: [
                'inline-flex h-8 w-8 items-center justify-center rounded-lg text-muted-foreground transition hover:bg-muted hover:text-foreground disabled:pointer-events-none disabled:opacity-40',
                options?.context?.disabled ? '' : 'border border-border',
            ].join(' '),
        }),
        pageButton: (options: any) => ({
            className: [
                'inline-flex h-8 min-w-[2rem] items-center justify-center rounded-lg px-2 text-xs font-medium transition-colors',
                options?.context?.active
                    ? 'bg-[#0B2C5F] text-white'
                    : 'border border-border text-foreground hover:bg-muted',
            ].join(' '),
        }),
        current: {
            className: 'mx-2 text-xs text-muted-foreground',
        },
        // EN: PrimeReact v10 paginator PT key is rowsPerPageDropdown (camelCase). / ES: La clave PT del paginador en PrimeReact v10 es rowsPerPageDropdown (camelCase).
        ...({
            rowsPerPageDropdown: {
                root: { className: 'inline-flex h-8 w-auto min-w-[4.5rem] cursor-pointer items-center justify-between gap-2 rounded-lg border border-border bg-background px-2.5 text-xs text-foreground' },
                input: { className: 'text-xs font-medium text-foreground' },
                trigger: { className: 'inline-flex items-center text-muted-foreground' },
                panel: { className: 'z-50 rounded-xl border border-border bg-popover py-1 shadow-lg' },
                item: { className: 'cursor-pointer px-3 py-1.5 text-xs text-foreground hover:bg-muted' },
                list: { className: 'py-0' },
            },
        } as any),
    },
    dialog: {
        mask: {
            className:
                'bg-upel-navy/40 backdrop-blur-[2px]',
        },
        root: {
            className:
                'mx-4 w-full max-w-lg overflow-hidden rounded-2xl border border-border bg-card text-foreground shadow-2xl',
        },
        header: {
            className:
                'flex items-center justify-between gap-4 border-b border-border px-6 py-4',
        },
        headerTitle: {
            className: 'font-display text-lg font-bold text-foreground',
        },
        headerIcons: {
            className: 'flex items-center gap-2',
        },
        closeButton: {
            className:
                'inline-flex size-9 items-center justify-center rounded-lg text-muted-foreground transition-colors hover:bg-muted hover:text-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-upel-blue/30',
        },
        content: {
            className: 'px-6 py-5 text-sm text-foreground',
        },
        footer: {
            className:
                'flex items-center justify-end gap-2 border-t border-border px-6 py-4',
        },
    },
    tag: {
        root: (options: any) => {
            const severity = options?.props?.severity ?? 'secondary';
            const tones: Record<string, string> = {
                success:
                    'bg-emerald-50 text-emerald-700 ring-emerald-200 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20',
                danger: 'bg-red-50 text-red-700 ring-red-200 dark:bg-red-500/10 dark:text-red-300 dark:ring-red-500/20',
                warning:
                    'bg-amber-50 text-amber-800 ring-amber-200 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-500/20',
                info: 'bg-blue-50 text-upel-blue ring-blue-200 dark:bg-blue-500/10 dark:text-blue-300 dark:ring-blue-500/20',
                secondary:
                    'bg-muted text-muted-foreground ring-border',
            };

            return {
                className: [
                    'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[0.68rem] font-bold ring-1 ring-inset',
                    tones[severity] ?? tones.secondary,
                ].join(' '),
            };
        },
        value: {
            className: 'leading-none',
        },
        icon: {
            className: 'size-3',
        },
    },
    toast: {
        root: {
            className: 'z-[1100] w-full max-w-sm',
        },
        message: (options: any) => {
            const severity = options?.props?.message?.severity ?? options?.state?.messages?.[0]?.severity ?? 'info';
            const tones: Record<string, string> = {
                success: 'border-emerald-200 bg-white dark:border-emerald-500/20 dark:bg-card',
                info: 'border-blue-200 bg-white dark:border-blue-500/20 dark:bg-card',
                warn: 'border-amber-200 bg-white dark:border-amber-500/20 dark:bg-card',
                error: 'border-red-200 bg-white dark:border-red-500/20 dark:bg-card',
            };

            return {
                className: [
                    'my-2 overflow-hidden rounded-xl border shadow-lg',
                    tones[severity] ?? tones.info,
                ].join(' '),
            };
        },
        content: {
            className: 'flex items-start gap-3 p-4',
        },
        icon: {
            className: 'mt-0.5 size-5 shrink-0',
        },
        text: {
            className: 'flex-1 text-sm',
        },
        summary: {
            className: 'block font-semibold text-foreground',
        },
        detail: {
            className: 'mt-1 block text-muted-foreground',
        },
        closeButton: {
            className:
                'inline-flex size-8 items-center justify-center rounded-lg text-muted-foreground transition-colors hover:bg-muted hover:text-foreground',
        },
    },
    // EN: PrimeReact Editor (Quill) PT. / ES: PT del editor PrimeReact (Quill).
    editor: {
        root: { className: 'upel-email-editor w-full' },
        toolbar: { className: 'rounded-t-xl border border-border bg-muted' },
        content: { className: 'rounded-b-xl border border-t-0 border-border bg-card text-foreground' },
    },
    // EN: PrimeReact ColorPicker PT (unstyled). / ES: PT del selector de color PrimeReact (sin estilos).
    colorpicker: {
        root: { className: 'relative inline-flex items-center' },
        input: { className: 'h-7 w-7 cursor-pointer rounded-md border border-border shadow-xs' },
        panel: { className: 'z-50 rounded-xl border border-border bg-popover p-3 shadow-xl' },
        content: { className: 'relative h-[166px] w-[193px]' },
        selector: { className: 'absolute top-0 left-0 h-[140px] w-[140px] cursor-crosshair overflow-hidden rounded' },
        color: { className: 'p-colorpicker-color h-full w-full' },
        colorHandle: { className: 'pointer-events-none absolute h-3 w-3 -translate-x-1.5 -translate-y-1.5 rounded-full border-2 border-white shadow' },
        hue: { className: 'p-colorpicker-hue absolute top-0 right-0 h-[140px] w-[20px] cursor-pointer rounded' },
        hueHandle: { className: 'pointer-events-none absolute left-0 h-1.5 w-full -translate-y-0.5 border border-white bg-black/40' },
    },
    // EN: PrimeReact Chip PT (category pill over news cover). / ES: PT de Chip (píldora de categoría sobre portada de noticia).
    chip: {
        root: {
            className:
                'inline-flex items-center gap-2 rounded-full bg-white/95 px-3 py-1 text-[0.6rem] font-extrabold tracking-wide text-upel-navy uppercase shadow-sm ring-1 ring-black/5 dark:bg-card/95 dark:text-foreground dark:ring-white/10',
        },
        label: { className: 'leading-none' },
        icon: { className: 'size-3' },
        removeIcon: { className: 'size-3 cursor-pointer text-muted-foreground hover:text-foreground' },
    },
    // EN: PrimeReact AutoComplete PT (news category selector). / ES: PT de AutoComplete (selector de categoría de noticias).
    autocomplete: {
        root: { className: 'relative inline-flex w-full' },
        container: { className: 'm-0 flex list-none flex-wrap items-center gap-1 p-0' },
        input: {
            root: {
                className:
                    'h-9 w-full rounded-l-xl border border-r-0 border-border bg-white/95 px-3 py-2 text-sm font-semibold text-upel-navy shadow-sm outline-none transition-colors placeholder:text-muted-foreground focus:border-upel-blue focus:ring-2 focus:ring-upel-blue/20 dark:border-border dark:bg-card/95 dark:text-foreground',
            },
        },
        dropdownButton: {
            root: {
                className:
                    'inline-flex h-9 w-9 items-center justify-center rounded-r-xl border border-border bg-upel-navy text-white shadow-sm transition-colors hover:bg-upel-navy-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-upel-blue/30 dark:bg-upel-blue dark:hover:bg-upel-blue-dark',
            },
        },
        panel: {
            className:
                'z-50 mt-1 overflow-hidden rounded-xl border border-border bg-white text-foreground shadow-xl dark:bg-card',
        },
        list: { className: 'm-0 max-h-60 list-none overflow-auto p-1' },
        item: (options: any) => ({
            className: [
                'cursor-pointer rounded-lg px-3 py-2 text-xs font-medium transition-colors',
                options?.context?.selected
                    ? 'bg-upel-blue/10 font-semibold text-upel-blue dark:text-upel-gold-300'
                    : 'text-foreground hover:bg-muted',
            ].join(' '),
        }),
        itemGroup: { className: 'px-3 py-2 text-[11px] font-bold tracking-wider text-muted-foreground uppercase' },
        emptyMessage: { className: 'px-3 py-2 text-xs text-muted-foreground' },
    },
    // EN: PrimeReact Galleria PT (unstyled, fullscreen gallery with thumbnails). / ES: PT de Galleria de PrimeReact (sin estilos, galería a pantalla completa con miniaturas).
    galleria: {
        root: { className: 'relative flex h-full w-full flex-col overflow-hidden' },
        mask: { className: 'fixed inset-0 z-50 flex items-center justify-center bg-black/90 p-2 backdrop-blur-sm sm:p-4' },
        closeButton: {
            className:
                'absolute top-3 right-3 z-50 inline-flex items-center justify-center rounded-full bg-white/10 p-2 text-white transition hover:bg-white/20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/60 sm:top-4 sm:right-4',
        },
        closeIcon: { className: 'size-5' },
        content: { className: 'relative flex h-full w-full flex-col justify-center' },
        itemWrapper: { className: 'relative flex min-h-0 flex-1 items-center justify-center px-10 py-4 sm:px-16' },
        itemContainer: { className: 'flex h-full w-full items-center justify-center' },
        item: { className: 'flex h-full w-full items-center justify-center' },
        previousItemButton: {
            className:
                'absolute left-1 top-1/2 z-20 inline-flex size-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/10 text-white transition hover:bg-white/20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/60 sm:left-3 sm:size-11',
        },
        previousItemIcon: { className: 'size-5' },
        nextItemButton: {
            className:
                'absolute right-1 top-1/2 z-20 inline-flex size-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/10 text-white transition hover:bg-white/20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/60 sm:right-3 sm:size-11',
        },
        nextItemIcon: { className: 'size-5' },
        caption: { className: 'bg-black/50 px-4 py-3 text-sm text-white' },
        thumbnailWrapper: { className: 'mt-3 w-full shrink-0 bg-black/40 px-3 py-3 backdrop-blur-sm sm:px-4' },
        thumbnailContainer: { className: 'mx-auto flex w-full max-w-5xl items-center gap-2' },
        previousThumbnailButton: {
            className:
                'inline-flex size-9 shrink-0 items-center justify-center rounded-full bg-white/10 text-white transition hover:bg-white/20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/60 disabled:opacity-40',
        },
        previousThumbnailIcon: { className: 'size-4' },
        thumbnailItemsContainer: { className: 'flex-1 overflow-hidden' },
        thumbnailItems: { className: 'flex items-center gap-2' },
        thumbnailItem: { className: 'shrink-0 cursor-pointer overflow-hidden rounded-lg opacity-60 transition hover:opacity-100 [&[data-p-galleria-thumbnail-item-active="true"]]:opacity-100 [&[data-p-galleria-thumbnail-item-active="true"]]:ring-2 [&[data-p-galleria-thumbnail-item-active="true"]]:ring-upel-gold' },
        thumbnailItemContent: { className: 'flex items-center justify-center' },
        nextThumbnailButton: {
            className:
                'inline-flex size-9 shrink-0 items-center justify-center rounded-full bg-white/10 text-white transition hover:bg-white/20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/60 disabled:opacity-40',
        },
        nextThumbnailIcon: { className: 'size-4' },
        indicators: { className: 'mt-2 flex items-center justify-center gap-2 p-2' },
        indicator: { className: '' },
    },
};