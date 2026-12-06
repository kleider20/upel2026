import { Eye } from 'lucide-react';
import { NewsCard } from '@/components/landing/news';
import type { NewsItem } from '@/data/news';

/** Live preview of a news item as it will appear on the landing page. | Vista previa en vivo de una noticia tal como se verá en la landing. */
export function NewsPreview({ item }: { item: NewsItem }) {
    return (
        <div className="overflow-hidden rounded-2xl border border-border/70 bg-white shadow-sm dark:bg-card">
            <div className="flex items-center justify-between gap-2 border-b border-border bg-upel-cloud/60 px-4 py-2.5 dark:bg-muted/40">
                <p className="flex items-center gap-2 text-[0.66rem] font-extrabold tracking-[0.14em] text-upel-blue uppercase">
                    <Eye className="size-3.5" aria-hidden="true" />
                    Vista previa
                </p>
                <p className="text-[0.62rem] font-semibold text-muted-foreground">
                    Así se verá en la landing
                </p>
            </div>

            <div className="bg-white p-4 dark:bg-card">
                <div className="mx-auto max-w-sm">
                    <NewsCard item={item} preview />
                </div>
            </div>

            <p className="border-t border-border px-4 py-3 text-[0.65rem] leading-relaxed text-muted-foreground">
                El enlace «Leer más» abre la página de detalle de la noticia
                desde la landing. El contenido ampliado se muestra allí.
            </p>
        </div>
    );
}
