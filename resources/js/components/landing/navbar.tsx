import { useEffect, useRef, useState } from 'react';
import { usePage, router } from '@inertiajs/react';
import { Check, ChevronDown, LayoutDashboard, LogIn, Menu, X } from 'lucide-react';
import { cn } from '@/lib/utils';
import {
    preEnrollmentHint,
    preEnrollmentTooltip,
    type PreEnrollmentStatus,
} from '@/lib/pre-enrollment';
import { UpelLogo } from '@/components/landing/brand';
import type { CampusOption } from '@/data/campuses';
import { create as admissionCreate } from '@/routes/admissions';

const navLinks = [
    { label: 'Inicio', href: '/#inicio' },
    { label: 'Sedes', href: '/sedes' },
    { label: 'Nosotros', href: '/#nosotros' },
    { label: 'Carreras', href: '/#carreras' },
    { label: 'Online', href: '/#online' },
    { label: 'Cursos', href: '/#cursos' },
    { label: 'Profesores', href: '/#profesores' },
    { label: 'Noticias', href: '/#noticias' },
    { label: 'Graduaciones', href: '/#graduaciones' },
];

export function Navbar({
    onLoginClick,
    canRegister,
    registrationOpensAt,
    registrationClosesAt,
    registrationStatus,
    campuses = [],
    selectedCampusId = null,
    onSelectCampus,
}: {
    onLoginClick: () => void;
    canRegister: boolean;
    registrationOpensAt: string;
    registrationClosesAt: string;
    registrationStatus: PreEnrollmentStatus;
    campuses?: CampusOption[];
    selectedCampusId?: number | null;
    onSelectCampus?: (campus: CampusOption | null) => void;
}) {
    const { auth } = usePage<{ auth: { user: any } }>().props;
    const user = auth?.user;
    const [scrolled, setScrolled] = useState(false);
    const [mobileOpen, setMobileOpen] = useState(false);
    const [campusOpen, setCampusOpen] = useState(false);
    const campusRef = useRef<HTMLDivElement>(null);
    const hasCampusMenu = campuses.length > 0 && onSelectCampus !== undefined;

    useEffect(() => {
        const handleScroll = () => setScrolled(window.scrollY > 24);

        handleScroll();
        window.addEventListener('scroll', handleScroll, { passive: true });

        return () => window.removeEventListener('scroll', handleScroll);
    }, []);

    useEffect(() => {
        document.body.style.overflow = mobileOpen ? 'hidden' : '';

        return () => {
            document.body.style.overflow = '';
        };
    }, [mobileOpen]);

    useEffect(() => {
        if (!campusOpen) {
            return;
        }

        const closeOnOutsideClick = (event: MouseEvent) => {
            if (
                campusRef.current &&
                !campusRef.current.contains(event.target as Node)
            ) {
                setCampusOpen(false);
            }
        };

        document.addEventListener('mousedown', closeOnOutsideClick);

        return () =>
            document.removeEventListener('mousedown', closeOnOutsideClick);
    }, [campusOpen]);

    const solid = scrolled || mobileOpen;

    const chooseCampus = (campus: CampusOption | null) => {
        onSelectCampus?.(campus);
        setCampusOpen(false);
    };

    return (
        <header
            className={cn(
                'fixed inset-x-0 top-0 z-40 transition-all duration-300',
                solid
                    ? 'border-b border-upel-navy/8 bg-white/92 text-upel-navy shadow-[0_10px_40px_-24px_rgba(10,37,64,0.45)] backdrop-blur-xl'
                    : 'bg-transparent text-white',
            )}
        >
            <nav
                className="mx-auto flex h-[74px] w-full max-w-[1280px] items-center justify-between gap-4 px-4 sm:px-6 lg:px-8"
                aria-label="Navegación principal"
            >
                <a
                    href="/#inicio"
                    className="flex shrink-0 items-center rounded-lg"
                    aria-label="UPEL, ir al inicio"
                >
                    <UpelLogo
                        variant={solid ? 'dark' : 'light'}
                        className="h-10 sm:h-11"
                    />
                </a>

                <ul className="hidden items-center gap-1 lg:flex">
                    {navLinks.map((link) => {
                        const isCampusMenu =
                            link.label === 'Sedes' && hasCampusMenu;

                        return (
                            <li
                                key={link.href}
                                className={isCampusMenu ? 'relative' : undefined}
                            >
                                {isCampusMenu ? (
                                    <div ref={campusRef}>
                                        <button
                                            type="button"
                                            onClick={() =>
                                                setCampusOpen((open) => !open)
                                            }
                                            aria-expanded={campusOpen}
                                            aria-haspopup="true"
                                            className={cn(
                                                'inline-flex items-center gap-1 rounded-full px-3 py-2 text-[0.83rem] font-bold transition-colors duration-300',
                                                solid
                                                    ? 'text-upel-navy/78 hover:bg-upel-navy/5 hover:text-upel-navy'
                                                    : 'text-white/82 hover:bg-white/10 hover:text-white',
                                            )}
                                        >
                                            Sedes
                                            <ChevronDown
                                                className={cn(
                                                    'size-3.5 transition-transform duration-200',
                                                    campusOpen && 'rotate-180',
                                                )}
                                                aria-hidden="true"
                                            />
                                        </button>

                                        {campusOpen && (
                                            <div className="absolute top-full left-0 z-50 mt-2 w-80 overflow-hidden rounded-2xl border border-upel-navy/10 bg-white text-upel-navy shadow-2xl">
                                                <div className="max-h-[70vh] overflow-y-auto p-2">
                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            chooseCampus(null)
                                                        }
                                                        className={cn(
                                                            'flex w-full items-center justify-between gap-3 rounded-xl px-3 py-2.5 text-left text-sm font-semibold transition-colors',
                                                            selectedCampusId ===
                                                                null
                                                                ? 'bg-upel-cloud font-extrabold text-upel-navy'
                                                                : 'text-upel-slate hover:bg-upel-cloud hover:text-upel-navy',
                                                        )}
                                                    >
                                                        <span>
                                                            Todas las sedes
                                                            (Vista general)
                                                        </span>
                                                        {selectedCampusId ===
                                                            null && (
                                                            <Check
                                                                className="size-4 shrink-0 text-upel-blue"
                                                                aria-hidden="true"
                                                            />
                                                        )}
                                                    </button>

                                                    {campuses.map((campus) => (
                                                        <button
                                                            key={campus.id}
                                                            type="button"
                                                            onClick={() =>
                                                                chooseCampus(
                                                                    campus,
                                                                )
                                                            }
                                                            className={cn(
                                                                'flex w-full items-center justify-between gap-3 rounded-xl px-3 py-2.5 text-left text-sm font-semibold transition-colors',
                                                                selectedCampusId ===
                                                                    campus.id
                                                                    ? 'bg-upel-cloud font-extrabold text-upel-navy'
                                                                    : 'text-upel-slate hover:bg-upel-cloud hover:text-upel-navy',
                                                            )}
                                                        >
                                                            <span className="truncate">
                                                                {
                                                                    campus.display_label
                                                                }
                                                            </span>
                                                            {selectedCampusId ===
                                                                campus.id && (
                                                                <Check
                                                                    className="size-4 shrink-0 text-upel-blue"
                                                                    aria-hidden="true"
                                                                />
                                                            )}
                                                        </button>
                                                    ))}
                                                </div>

                                                <a
                                                    href="/sedes"
                                                    onClick={() =>
                                                        setCampusOpen(false)
                                                    }
                                                    className="block border-t border-upel-navy/8 bg-upel-cloud/60 px-5 py-3 text-sm font-extrabold text-upel-blue transition-colors hover:bg-upel-cloud"
                                                >
                                                    Ver directorio de sedes
                                                </a>
                                            </div>
                                        )}
                                    </div>
                                ) : (
                                    <a
                                        href={link.href}
                                        className={cn(
                                            'rounded-full px-3 py-2 text-[0.83rem] font-bold transition-colors duration-300',
                                            solid
                                                ? 'text-upel-navy/78 hover:bg-upel-navy/5 hover:text-upel-navy'
                                                : 'text-white/82 hover:bg-white/10 hover:text-white',
                                        )}
                                    >
                                        {link.label}
                                    </a>
                                )}
                            </li>
                        );
                    })}
                </ul>

                <div className="hidden shrink-0 items-center gap-2.5 lg:flex">
                    <button
                        type="button"
                        onClick={() => {
                            if (user) {
                                router.visit('/dashboard');
                            } else {
                                onLoginClick();
                            }
                        }}
                        className={cn(
                            'inline-flex items-center gap-2 rounded-[13px] border px-4 py-2.5 text-sm font-bold transition-all duration-300',
                            solid
                                ? 'border-upel-navy/15 text-upel-navy hover:border-upel-navy/30 hover:bg-upel-navy/5'
                                : 'border-white/25 text-white hover:border-white/45 hover:bg-white/10',
                        )}
                    >
                        {user ? (
                            <LayoutDashboard
                                className="size-4"
                                aria-hidden="true"
                            />
                        ) : (
                            <LogIn className="size-4" aria-hidden="true" />
                        )}
                        {user ? 'Dashboard' : 'Iniciar sesión'}
                    </button>

                    {!user && (
                        <div className="group relative">
                            <a
                                href={
                                    canRegister
                                        ? admissionCreate.url()
                                        : '/#carreras'
                                }
                                aria-disabled={!canRegister}
                                onClick={(event) => {
                                    if (!canRegister) {
                                        event.preventDefault();
                                    }
                                }}
                                className={cn(
                                    'inline-flex items-center gap-2 rounded-[13px] px-5 py-2.5 text-sm font-extrabold shadow-[0_10px_24px_-12px_rgba(201,162,39,0.8)] transition-all duration-300',
                                    canRegister
                                        ? 'bg-upel-gold text-upel-navy hover:-translate-y-0.5 hover:bg-upel-gold-light'
                                        : 'cursor-not-allowed bg-upel-gold/45 text-upel-navy/60',
                                )}
                            >
                                Inscríbete
                                <span aria-hidden="true">→</span>
                            </a>

                            <div
                                role="tooltip"
                                className="pointer-events-none absolute top-full right-0 z-50 mt-3 w-72 translate-y-1 rounded-xl bg-upel-navy px-4 py-3 text-left text-xs leading-relaxed text-white opacity-0 shadow-2xl transition-all duration-200 group-focus-within:translate-y-0 group-focus-within:opacity-100 group-hover:translate-y-0 group-hover:opacity-100"
                            >
                                <span className="mb-1 flex items-center gap-2 font-extrabold text-upel-gold-light">
                                    {canRegister
                                        ? 'Inscripciones abiertas'
                                        : 'Preinscripciones cerradas'}
                                </span>
                                {preEnrollmentTooltip(
                                    registrationStatus,
                                    registrationOpensAt,
                                    registrationClosesAt,
                                )}
                            </div>
                        </div>
                    )}
                </div>

                <button
                    type="button"
                    className={cn(
                        'inline-flex size-11 items-center justify-center rounded-xl border transition-colors lg:hidden',
                        solid
                            ? 'border-upel-navy/12 text-upel-navy hover:bg-upel-navy/5'
                            : 'border-white/25 text-white hover:bg-white/10',
                    )}
                    aria-expanded={mobileOpen}
                    aria-controls="mobile-menu"
                    aria-label={mobileOpen ? 'Cerrar menú' : 'Abrir menú'}
                    onClick={() => setMobileOpen((open) => !open)}
                >
                    {mobileOpen ? (
                        <X className="size-5" aria-hidden="true" />
                    ) : (
                        <Menu className="size-5" aria-hidden="true" />
                    )}
                </button>
            </nav>

            {/* Menú móvil */}
            <div
                id="mobile-menu"
                className={cn(
                    'overflow-hidden border-t border-upel-navy/8 bg-white transition-[max-height,opacity] duration-300 lg:hidden',
                    mobileOpen
                        ? 'max-h-[calc(100dvh-74px)] opacity-100'
                        : 'max-h-0 opacity-0',
                )}
            >
                <div className="mx-auto flex max-h-[calc(100dvh-74px)] w-full max-w-[1280px] flex-col gap-1 overflow-y-auto px-4 py-4 sm:px-6">
                    {navLinks.map((link) =>
                        link.label === 'Sedes' && hasCampusMenu ? (
                            <div
                                key={link.href}
                                className="rounded-xl px-4 py-3"
                            >
                                <p className="flex items-center gap-1 text-sm font-bold text-upel-navy">
                                    Sedes
                                    <ChevronDown
                                        className="size-3.5"
                                        aria-hidden="true"
                                    />
                                </p>
                                <div className="mt-2 grid gap-1">
                                    <button
                                        type="button"
                                        onClick={() => {
                                            chooseCampus(null);
                                            setMobileOpen(false);
                                        }}
                                        className={cn(
                                            'flex items-center justify-between gap-3 rounded-lg px-3 py-2 text-left text-sm font-semibold transition-colors',
                                            selectedCampusId === null
                                                ? 'bg-upel-cloud font-extrabold text-upel-navy'
                                                : 'text-upel-slate hover:bg-upel-cloud hover:text-upel-navy',
                                        )}
                                    >
                                        <span>
                                            Todas las sedes (Vista general)
                                        </span>
                                        {selectedCampusId === null && (
                                            <Check
                                                className="size-4 shrink-0 text-upel-blue"
                                                aria-hidden="true"
                                            />
                                        )}
                                    </button>

                                    {campuses.map((campus) => (
                                        <button
                                            key={campus.id}
                                            type="button"
                                            onClick={() => {
                                                chooseCampus(campus);
                                                setMobileOpen(false);
                                            }}
                                            className={cn(
                                                'flex items-center justify-between gap-3 rounded-lg px-3 py-2 text-left text-sm font-semibold transition-colors',
                                                selectedCampusId === campus.id
                                                    ? 'bg-upel-cloud font-extrabold text-upel-navy'
                                                    : 'text-upel-slate hover:bg-upel-cloud hover:text-upel-navy',
                                            )}
                                        >
                                            <span className="truncate">
                                                {campus.display_label}
                                            </span>
                                            {selectedCampusId ===
                                                campus.id && (
                                                <Check
                                                    className="size-4 shrink-0 text-upel-blue"
                                                    aria-hidden="true"
                                                />
                                            )}
                                        </button>
                                    ))}
                                </div>
                                <a
                                    href="/sedes"
                                    onClick={() => setMobileOpen(false)}
                                    className="mt-2 inline-flex text-xs font-extrabold text-upel-blue"
                                >
                                    Ver directorio de sedes
                                </a>
                            </div>
                        ) : (
                            <a
                                key={link.href}
                                href={link.href}
                                onClick={() => setMobileOpen(false)}
                                className="rounded-xl px-4 py-3 text-sm font-bold text-upel-navy transition-colors hover:bg-upel-cloud"
                            >
                                {link.label}
                            </a>
                        ),
                    )}

                    <div className="mt-3 grid gap-2 border-t border-upel-navy/8 pt-4">
                        <button
                            type="button"
                            onClick={() => {
                                setMobileOpen(false);
                                if (user) {
                                    router.visit('/dashboard');
                                } else {
                                    onLoginClick();
                                }
                            }}
                            className="inline-flex items-center justify-center gap-2 rounded-[13px] border border-upel-navy/15 px-4 py-3 text-sm font-bold text-upel-navy transition-colors hover:bg-upel-cloud"
                        >
                            {user ? (
                                <LayoutDashboard
                                    className="size-4"
                                    aria-hidden="true"
                                />
                            ) : (
                                <LogIn className="size-4" aria-hidden="true" />
                            )}
                            {user ? 'Dashboard' : 'Iniciar sesión'}
                        </button>

                        {!user && (
                            <a
                                href={
                                    canRegister
                                        ? admissionCreate.url()
                                        : '/#carreras'
                                }
                                aria-disabled={!canRegister}
                                onClick={(event) => {
                                    if (!canRegister) {
                                        event.preventDefault();

                                        return;
                                    }

                                    setMobileOpen(false);
                                }}
                                className={cn(
                                    'inline-flex items-center justify-center gap-2 rounded-[13px] px-4 py-3 text-sm font-extrabold',
                                    canRegister
                                        ? 'bg-upel-gold text-upel-navy'
                                        : 'cursor-not-allowed bg-upel-gold/45 text-upel-navy/60',
                                )}
                            >
                                Inscríbete
                            </a>
                        )}

                        <p className="px-2 pt-1 text-center text-[0.7rem] leading-relaxed text-upel-slate">
                            {user
                                ? 'Sesión activa en el campus virtual.'
                                : preEnrollmentHint(
                                      registrationStatus,
                                      registrationOpensAt,
                                      registrationClosesAt,
                                  )}
                        </p>
                    </div>
                </div>
            </div>
        </header>
    );
}
