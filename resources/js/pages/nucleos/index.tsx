import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, MapPin } from 'lucide-react';
import { UpelLogo } from '@/components/landing/brand';

type Nucleo = {
    id: number;
    codigo: string;
    nombre: string;
    nombre_completo: string;
    slug: string;
    direccion: string | null;
    url: string;
};

/** Directorio público de núcleos por ciudad/estado. */
export default function NucleosIndex({ nucleos }: { nucleos: Nucleo[] }) {
    return (
        <>
            <Head title="Núcleos de la UPEL" />
            <div className="min-h-screen bg-upel-cloud">
                <header className="border-b border-border bg-white">
                    <div className="mx-auto flex max-w-6xl items-center justify-between px-4 py-4 sm:px-6">
                        <Link href="/">
                            <UpelLogo className="h-9" />
                        </Link>
                        <Link
                            href="/"
                            className="inline-flex items-center gap-2 text-xs font-bold text-upel-blue hover:text-upel-navy"
                        >
                            <ArrowLeft className="h-4 w-4" />
                            Volver al inicio
                        </Link>
                    </div>
                </header>

                <main className="mx-auto max-w-6xl px-4 py-12 sm:px-6">
                    <p className="text-[0.68rem] font-extrabold tracking-[0.18em] text-upel-blue uppercase">
                        Red nacional
                    </p>
                    <h1 className="mt-2 font-display text-3xl font-bold text-upel-navy">
                        Nuestros núcleos
                    </h1>
                    <p className="mt-2 max-w-2xl text-sm text-muted-foreground">
                        Selecciona la ciudad o estado para ver la oferta académica,
                        el claustro y las noticias de ese núcleo.
                    </p>

                    <div className="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        {nucleos.map((nucleo) => (
                            <Link
                                key={nucleo.id}
                                href={nucleo.url}
                                className="group rounded-2xl border border-border/70 bg-white p-6 shadow-sm transition-all hover:-translate-y-1 hover:shadow-lg"
                            >
                                <span className="inline-flex rounded-full bg-upel-navy/5 px-3 py-1 text-[0.62rem] font-extrabold tracking-widest text-upel-navy uppercase">
                                    {nucleo.codigo}
                                </span>
                                <h2 className="mt-4 font-display text-xl font-bold text-upel-navy">
                                    {nucleo.nombre}
                                </h2>
                                <p className="mt-1 text-xs font-semibold text-upel-blue">
                                    {nucleo.nombre_completo}
                                </p>
                                {nucleo.direccion && (
                                    <p className="mt-3 flex items-start gap-2 text-xs text-muted-foreground">
                                        <MapPin className="mt-0.5 h-3.5 w-3.5 shrink-0" />
                                        {nucleo.direccion}
                                    </p>
                                )}
                                <p className="mt-4 text-xs font-bold text-upel-blue group-hover:underline">
                                    Ver núcleo →
                                </p>
                            </Link>
                        ))}
                    </div>
                </main>
            </div>
        </>
    );
}
