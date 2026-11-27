import { useState } from 'react';
import {
    ChevronLeft,
    ChevronRight,
    ExternalLink,
    Images,
    Maximize2,
    Minimize2,
} from 'lucide-react';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { cn } from '@/lib/utils';

type GalleryImage = {
    id: number;
    url: string;
    name: string;
};

/**
 * Galería de imágenes de una noticia con vista previa ampliada (lightbox).
 */
export function NewsGallery({ images }: { images: GalleryImage[] }) {
    const [index, setIndex] = useState(0);
    const [originalSize, setOriginalSize] = useState(false);

    if (images.length === 0) {
        return null;
    }

    const current = images[index] ?? images[0];
    const move = (step: number) => {
        setIndex(
            (previous) => (previous + step + images.length) % images.length,
        );
    };

    return (
        <section
            aria-label="Galería de imágenes"
            className="border-t border-upel-mist bg-upel-cloud/50 py-12"
        >
            <div className="mx-auto w-full max-w-[1280px] px-4 sm:px-6 lg:px-8">
                <p className="text-[0.68rem] font-bold tracking-[0.18em] text-upel-blue uppercase">
                    Actualidad UPEL
                </p>
                <h2 className="mt-1 flex items-center gap-2 font-display text-2xl font-bold text-upel-navy">
                    <Images
                        className="size-5 text-upel-blue"
                        aria-hidden="true"
                    />
                    Galería de imágenes
                </h2>

                <div className="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    {images.map((image, position) => (
                        <Dialog
                            key={image.id}
                            onOpenChange={(open) => {
                                if (open) {
                                    setIndex(position);
                                    setOriginalSize(false);
                                }
                            }}
                        >
                            <DialogTrigger asChild>
                                <button
                                    type="button"
                                    className="group relative h-52 overflow-hidden rounded-2xl border border-upel-mist bg-white shadow-sm transition-all hover:-translate-y-1 hover:shadow-lg"
                                >
                                    <img
                                        src={image.url}
                                        alt={image.name}
                                        loading="lazy"
                                        className="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
                                    />
                                    <span className="absolute inset-0 bg-upel-navy/0 transition-colors group-hover:bg-upel-navy/15" />
                                </button>
                            </DialogTrigger>

                            <DialogContent
                                className="w-[96vw] max-w-[96vw] bg-upel-navy p-3 text-white sm:w-[96vw] sm:max-w-[96vw] sm:p-5"
                                onKeyDown={(event) => {
                                    if (event.key === 'ArrowRight') {
                                        move(1);
                                    }

                                    if (event.key === 'ArrowLeft') {
                                        move(-1);
                                    }
                                }}
                            >
                                <div className="flex items-start justify-between gap-3 pr-8">
                                    <DialogTitle className="text-sm font-bold sm:text-base">
                                        {current.name}
                                    </DialogTitle>
                                    <div className="flex shrink-0 items-center gap-2">
                                        <button
                                            type="button"
                                            aria-label={
                                                originalSize
                                                    ? 'Ajustar imagen'
                                                    : 'Ver tamaño original'
                                            }
                                            onClick={() =>
                                                setOriginalSize(
                                                    (value) => !value,
                                                )
                                            }
                                            className="inline-flex items-center gap-1.5 rounded-lg border border-white/25 px-2 py-1.5 text-[0.65rem] font-bold text-white transition-colors hover:bg-white/10"
                                        >
                                            {originalSize ? (
                                                <Minimize2
                                                    className="size-3.5"
                                                    aria-hidden="true"
                                                />
                                            ) : (
                                                <Maximize2
                                                    className="size-3.5"
                                                    aria-hidden="true"
                                                />
                                            )}
                                            {originalSize
                                                ? 'Ajustar'
                                                : 'Tamaño original'}
                                        </button>
                                        <a
                                            href={current.url}
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            aria-label="Abrir imagen en pestaña nueva"
                                            className="inline-flex items-center gap-1.5 rounded-lg border border-white/25 px-2 py-1.5 text-[0.65rem] font-bold text-white transition-colors hover:bg-white/10"
                                        >
                                            <ExternalLink
                                                className="size-3.5"
                                                aria-hidden="true"
                                            />
                                            Abrir
                                        </a>
                                    </div>
                                </div>
                                <DialogDescription className="sr-only">
                                    Imagen {index + 1} de {images.length}. Usa
                                    las flechas del teclado para navegar.
                                </DialogDescription>

                                <div
                                    className={cn(
                                        'flex max-h-[80vh] justify-center overflow-auto rounded-lg bg-white',
                                        originalSize && 'items-start',
                                    )}
                                >
                                    <img
                                        src={current.url}
                                        alt={current.name}
                                        className={cn(
                                            'rounded-lg',
                                            originalSize
                                                ? 'h-auto w-auto max-w-none'
                                                : 'max-h-[80vh] w-auto max-w-full object-contain',
                                        )}
                                    />
                                </div>

                                <div className="flex items-center justify-between gap-3">
                                    <button
                                        type="button"
                                        onClick={() => move(-1)}
                                        aria-label="Imagen anterior"
                                        className="inline-flex size-9 items-center justify-center rounded-full border border-white/25 text-white transition-colors hover:bg-white/10"
                                    >
                                        <ChevronLeft
                                            className="size-4"
                                            aria-hidden="true"
                                        />
                                    </button>
                                    <p className="text-xs font-bold text-white/75">
                                        {index + 1} / {images.length}
                                    </p>
                                    <button
                                        type="button"
                                        onClick={() => move(1)}
                                        aria-label="Imagen siguiente"
                                        className="inline-flex size-9 items-center justify-center rounded-full border border-white/25 text-white transition-colors hover:bg-white/10"
                                    >
                                        <ChevronRight
                                            className="size-4"
                                            aria-hidden="true"
                                        />
                                    </button>
                                </div>
                            </DialogContent>
                        </Dialog>
                    ))}
                </div>
            </div>
        </section>
    );
}
