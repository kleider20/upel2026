import { Head, Link } from '@inertiajs/react';
import { Building2, MapPin } from 'lucide-react';

type Campus = {
    id: number;
    code: string;
    name: string;
    full_name: string;
    slug: string;
    address: string | null;
    url: string;
};

export default function CampusesIndex({ campuses }: { campuses: Campus[] }) {
    return (
        <>
            <Head title="Sedes UPEL" />
            <div className="mx-auto max-w-6xl px-4 py-14 sm:px-6">
                <p className="text-[0.68rem] font-extrabold tracking-[0.18em] text-upel-blue uppercase">Sedes</p>
                <h1 className="mt-2 font-display text-4xl font-bold text-upel-navy">Núcleos y extensiones</h1>
                <p className="mt-3 max-w-2xl text-sm text-upel-slate">Elige una sede para ver su información, ubicación y oferta académica.</p>

                <div className="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    {campuses.map((campus) => (
                        <Link
                            key={campus.id}
                            href={campus.url}
                            className="group rounded-2xl border border-upel-navy/10 bg-white p-6 shadow-sm transition-all hover:-translate-y-0.5 hover:shadow-lg"
                        >
                            <div className="flex items-center justify-between gap-3">
                                <span className="rounded-lg bg-upel-blue/10 px-2.5 py-1 text-[0.65rem] font-extrabold tracking-wide text-upel-blue uppercase">
                                    {campus.code}
                                </span>
                                <Building2 className="size-5 text-upel-gold" aria-hidden="true" />
                            </div>
                            <h2 className="mt-4 font-display text-xl font-bold text-upel-navy group-hover:text-upel-blue">
                                {campus.name}
                            </h2>
                            <p className="mt-1 text-xs font-semibold text-upel-slate">{campus.full_name}</p>
                            {campus.address && (
                                <p className="mt-4 flex items-start gap-2 text-xs text-upel-slate">
                                    <MapPin className="mt-0.5 size-3.5 shrink-0 text-upel-blue" aria-hidden="true" />
                                    {campus.address}
                                </p>
                            )}
                        </Link>
                    ))}
                </div>
            </div>
        </>
    );
}