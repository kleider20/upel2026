import { Head, Link, router } from '@inertiajs/react';
import {
    ArrowRight,
    Building2,
    Clock3,
    Mail,
    MapPin,
    Phone,
} from 'lucide-react';
import { Footer } from '@/components/landing/footer';
import { Navbar } from '@/components/landing/navbar';
import { Reveal } from '@/components/landing/reveal';
import { SectionHeading } from '@/components/landing/ui/section-heading';
import type {
    CampusContact,
    CampusOption,
    MasterCampus,
} from '@/data/campuses';
import { useSelectedCampus } from '@/hooks/use-selected-campus';
import type { PreEnrollmentStatus } from '@/lib/pre-enrollment';
import { landing } from '@/routes';
import { show as campusShow } from '@/routes/campuses';

type CampusesIndexProps = {
    canRegister: boolean;
    preEnrollmentOpensAt: string;
    preEnrollmentClosesAt: string;
    preEnrollmentStatus: PreEnrollmentStatus;
    masterCampus: MasterCampus | null;
    campuses: CampusOption[];
    initialCampusId?: number | null;
};

/**
 * Directorio público de sedes. Usa el mismo encabezado y pie que la landing
 * para que el menú «Sedes ▼» y el contacto dinámico funcionen igual.
 * Public campus directory using the same navbar and footer as the landing.
 */
export default function CampusesIndex({
    canRegister,
    preEnrollmentOpensAt,
    preEnrollmentClosesAt,
    preEnrollmentStatus,
    masterCampus,
    campuses,
    initialCampusId = null,
}: CampusesIndexProps) {
    const { selectedCampusId, selectedCampus, selectCampus } =
        useSelectedCampus(campuses, initialCampusId);

    const contactCampus: CampusContact | undefined =
        selectedCampus ?? masterCampus ?? undefined;

    /**
     * EN: Persist the choice and open the landing so the sections filter instantly.
     * ES: Guarda la elección y abre la landing para que las secciones se filtren al instante.
     */
    const chooseCampus = (campus: CampusOption | null) => {
        selectCampus(campus);
        router.visit(landing.url());
    };

    return (
        <>
            <Head title="Sedes UPEL">
                <meta
                    name="description"
                    content="Directorio de núcleos y extensiones de la Universidad Pedagógica Experimental Libertador (UPEL) en Venezuela."
                />
            </Head>

            <div className="landing-page min-h-screen">
                <a href="#contenido" className="skip-link">
                    Saltar al contenido principal
                </a>

                <Navbar
                    onLoginClick={() => router.visit('/login')}
                    canRegister={canRegister}
                    registrationOpensAt={preEnrollmentOpensAt}
                    registrationClosesAt={preEnrollmentClosesAt}
                    registrationStatus={preEnrollmentStatus}
                    campuses={campuses}
                    selectedCampusId={selectedCampusId}
                    onSelectCampus={chooseCampus}
                />

                <main id="contenido">
                    <section className="relative isolate overflow-hidden bg-[linear-gradient(125deg,#071b30_0%,#0a2540_42%,#113a63_100%)] pt-[74px]">
                        <div
                            className="upel-grid absolute inset-0 -z-10 opacity-70"
                            aria-hidden="true"
                        />
                        <div
                            className="absolute -top-24 -right-32 -z-10 size-[30rem] rounded-full bg-upel-blue/25 blur-[120px]"
                            aria-hidden="true"
                        />
                        <div
                            className="absolute bottom-0 left-1/3 -z-10 h-64 w-64 rounded-full bg-upel-gold/10 blur-[100px]"
                            aria-hidden="true"
                        />

                        <div className="mx-auto w-full max-w-[1280px] px-4 py-16 sm:px-6 sm:py-20 lg:px-8 lg:py-24">
                            <span className="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/8 px-4 py-2 text-[0.7rem] font-extrabold tracking-[0.12em] text-upel-gold-light uppercase backdrop-blur-md">
                                <Building2
                                    className="size-3.5"
                                    aria-hidden="true"
                                />
                                Directorio institucional
                            </span>

                            <h1 className="mt-6 max-w-3xl font-display text-[2.35rem] leading-[1.05] font-bold text-balance text-white sm:text-5xl lg:text-[3.65rem]">
                                Núcleos y{' '}
                                <span className="text-upel-gold-light">
                                    extensiones
                                </span>{' '}
                                de la UPEL
                            </h1>

                            <p className="mt-6 max-w-[640px] text-base leading-relaxed text-pretty text-white/72 sm:text-lg">
                                Elige una sede para conocer su ubicación,
                                contacto y oferta académica. Tu selección se
                                conserva para tu próxima visita.
                            </p>
                        </div>
                    </section>

                    <section className="bg-upel-cloud py-16 sm:py-20 lg:py-24">
                        <div className="mx-auto w-full max-w-[1280px] px-4 sm:px-6 lg:px-8">
                            <Reveal>
                                <SectionHeading
                                    eyebrow="Sedes activas"
                                    title="Encuentra tu núcleo más cercano"
                                    description="Cada sede conserva su identidad regional y comparte el sello académico de la universidad. Elige una para ver su landing y filtrar la oferta."
                                />
                            </Reveal>

                            <div className="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                                {campuses.map((campus, index) => (
                                    <Reveal
                                        key={campus.id}
                                        delay={index * 60}
                                    >
                                        <Link
                                            href={campusShow.url({
                                                slug: campus.slug,
                                            })}
                                            className="group flex h-full flex-col rounded-2xl border border-upel-navy/10 bg-white p-6 shadow-sm transition-all duration-300 hover:-translate-y-0.5 hover:border-upel-blue/30 hover:shadow-lg"
                                        >
                                            <div className="flex items-center justify-between gap-3">
                                                <span className="rounded-lg bg-upel-blue/10 px-2.5 py-1 text-[0.65rem] font-extrabold tracking-wide text-upel-blue uppercase">
                                                    {campus.code}
                                                </span>
                                                <Building2
                                                    className="size-5 text-upel-gold"
                                                    aria-hidden="true"
                                                />
                                            </div>

                                            <h2 className="mt-4 font-display text-xl font-bold text-upel-navy group-hover:text-upel-blue">
                                                {campus.name}
                                            </h2>

                                            <p className="mt-1 text-xs font-semibold text-upel-slate">
                                                {campus.full_name}
                                            </p>

                                            {campus.state ? (
                                                <p className="mt-3 text-[0.7rem] font-extrabold tracking-wide text-upel-blue uppercase">
                                                    {campus.state}
                                                    {campus.municipality
                                                        ? ` · ${campus.municipality}`
                                                        : ''}
                                                </p>
                                            ) : null}

                                            {campus.address ? (
                                                <p className="mt-3 flex items-start gap-2 text-xs leading-relaxed text-upel-slate">
                                                    <MapPin
                                                        className="mt-0.5 size-3.5 shrink-0 text-upel-blue"
                                                        aria-hidden="true"
                                                    />
                                                    {campus.address}
                                                </p>
                                            ) : null}

                                            <span className="mt-auto inline-flex items-center gap-1.5 pt-5 text-xs font-extrabold text-upel-navy transition-colors group-hover:text-upel-blue">
                                                Ver sede
                                                <ArrowRight
                                                    className="size-3.5 transition-transform duration-300 group-hover:translate-x-0.5"
                                                    aria-hidden="true"
                                                />
                                            </span>
                                        </Link>
                                    </Reveal>
                                ))}
                            </div>

                            {masterCampus ? (
                                <Reveal delay={80}>
                                    <div className="mt-10 overflow-hidden rounded-[24px] border border-upel-gold/30 bg-upel-navy text-white shadow-[0_30px_80px_-40px_rgba(10,37,64,0.8)]">
                                        <div className="grid gap-8 p-6 sm:p-8 lg:grid-cols-[1.05fr_0.95fr] lg:p-10">
                                            <div>
                                                <span className="inline-flex items-center gap-2 rounded-full bg-upel-gold/15 px-3 py-1 text-[0.65rem] font-extrabold tracking-[0.14em] text-upel-gold-light uppercase ring-1 ring-upel-gold/30">
                                                    Sede maestra
                                                </span>

                                                <h2 className="mt-4 font-display text-2xl font-bold sm:text-3xl">
                                                    {masterCampus.name}
                                                </h2>

                                                <p className="mt-2 text-sm font-semibold text-white/65">
                                                    {masterCampus.full_name}
                                                </p>

                                                {masterCampus.address ? (
                                                    <p className="mt-5 flex items-start gap-2.5 text-sm leading-relaxed text-white/72">
                                                        <MapPin
                                                            className="mt-0.5 size-4 shrink-0 text-upel-gold"
                                                            aria-hidden="true"
                                                        />
                                                        {
                                                            masterCampus.address
                                                        }
                                                    </p>
                                                ) : null}
                                            </div>

                                            <ul className="space-y-3.5 self-center text-sm font-semibold text-white/72">
                                                {masterCampus.phone ? (
                                                    <li className="flex items-center gap-2.5">
                                                        <Phone
                                                            className="size-4 shrink-0 text-upel-gold"
                                                            aria-hidden="true"
                                                        />
                                                        <a
                                                            href={`tel:${masterCampus.phone.replace(/[^\d+]/g, '')}`}
                                                            className="transition-colors hover:text-white"
                                                        >
                                                            {
                                                                masterCampus.phone
                                                            }
                                                        </a>
                                                    </li>
                                                ) : null}

                                                {masterCampus.contact_email ? (
                                                    <li className="flex items-center gap-2.5">
                                                        <Mail
                                                            className="size-4 shrink-0 text-upel-gold"
                                                            aria-hidden="true"
                                                        />
                                                        <a
                                                            href={`mailto:${masterCampus.contact_email}`}
                                                            className="transition-colors hover:text-white"
                                                        >
                                                            {
                                                                masterCampus.contact_email
                                                            }
                                                        </a>
                                                    </li>
                                                ) : null}

                                                {masterCampus.schedule ? (
                                                    <li className="flex items-start gap-2.5">
                                                        <Clock3
                                                            className="mt-0.5 size-4 shrink-0 text-upel-gold"
                                                            aria-hidden="true"
                                                        />
                                                        <span>
                                                            {
                                                                masterCampus.schedule
                                                            }
                                                        </span>
                                                    </li>
                                                ) : null}
                                            </ul>
                                        </div>
                                    </div>
                                </Reveal>
                            ) : null}
                        </div>
                    </section>
                </main>

                <Footer
                    onLoginClick={() => router.visit('/login')}
                    contact={contactCampus}
                />
            </div>
        </>
    );
}

/**
 * EN: The public directory ignores the dashboard shell and renders the landing chrome.
 * ES: El directorio público ignora el layout del portal y usa el marco de la landing.
 */
CampusesIndex.layout = null;
