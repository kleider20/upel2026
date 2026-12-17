import { useEffect, useRef, useState } from 'react';
import { Images } from 'lucide-react';
import { Galleria } from 'primereact/galleria';
import type { Galleria as GalleriaType } from 'primereact/galleria';

type GalleryImage = {
    id: number;
    url: string;
    name: string;
};

/**
 * EN: Public news image gallery with a clean thumbnail grid and PrimeReact fullscreen viewer.
 * ES: Galería pública de noticias con una cuadrícula limpia y visor PrimeReact a pantalla completa.
 */
export function NewsGallery({ images }: { images: GalleryImage[] }) {
    const galleria = useRef<GalleriaType>(null);
    const [activeIndex, setActiveIndex] = useState(0);
    const [isGalleryOpen, setIsGalleryOpen] = useState(false);

    if (images.length === 0) {
        return null;
    }

    const openGallery = (index: number) => {
        setActiveIndex(index);
        setIsGalleryOpen(true);
    };

    // EN: Mount closed by default; show only after explicit user click. / ES: Monta cerrada por defecto; se muestra solo tras clic explícito.
    useEffect(() => {
        if (isGalleryOpen) {
            galleria.current?.show();
        }
    }, [isGalleryOpen]);

    const itemTemplate = (image: GalleryImage) => (
        <img
            src={image.url}
            alt={image.name}
            className="max-h-[75vh] w-auto rounded-lg object-contain"
        />
    );

    const thumbnailTemplate = (image: GalleryImage) => (
        <img
            src={image.url}
            alt={image.name}
            className={[
                'h-16 w-24 rounded object-cover',
                images[activeIndex]?.id === image.id
                    ? 'ring-2 ring-upel-gold ring-offset-2 ring-offset-black'
                    : 'ring-1 ring-white/15',
            ].join(' ')}
        />
    );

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
                    {images.map((image, index) => (
                        <button
                            key={image.id}
                            type="button"
                            onClick={() => openGallery(index)}
                            className="group relative h-52 overflow-hidden rounded-2xl border border-upel-mist bg-white shadow-sm transition-all hover:-translate-y-1 hover:shadow-lg"
                            aria-label={`Ver imagen: ${image.name}`}
                        >
                            <img
                                src={image.url}
                                alt={image.name}
                                loading="lazy"
                                className="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
                            />
                            <span className="absolute inset-0 bg-upel-navy/0 transition-colors group-hover:bg-upel-navy/15" />
                        </button>
                    ))}
                </div>
            </div>

            {isGalleryOpen && (
                <Galleria
                    ref={galleria}
                    value={images}
                    activeIndex={activeIndex}
                    onItemChange={(e) => setActiveIndex(e.index)}
                    fullScreen
                    circular
                    showItemNavigators
                    showThumbnails
                    numVisible={7}
                    item={itemTemplate}
                    thumbnail={thumbnailTemplate}
                    onHide={() => setIsGalleryOpen(false)}
                    pt={{
                        caption: { className: 'hidden' },
                    }}
                />
            )}
        </section>
    );
}
